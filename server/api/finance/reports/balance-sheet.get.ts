import { RowDataPacket } from 'mysql2'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const query = getQuery(event)
  
  // Neraca is cumulative (As of Date X)
  const asOfDate = query.end_date || new Date().toISOString().split('T')[0]

  try {
    // 1. Get Accounts (Asset, Liability, Equity)
    const [accounts] = await db.query<RowDataPacket[]>(
      `SELECT coa_id, coa_code, coa_name, account_class, normal_balance 
       FROM coa_accounts 
       WHERE account_class IN ('ASSET', 'LIABILITY', 'EQUITY')
       ORDER BY coa_code ASC`
    )

    if (accounts.length === 0) return { assets: [], liabilities: [], equity: [], total_assets: 0, total_liabilities: 0, total_equity: 0 }

    // 2. Fetch Cumulative Activity (Net Balance: Debit - Credit)
    // Assets: Debit is positive. Liabilities/Equity: Credit is positive.
    // We calculate Net Debit (Debit - Credit) for all.
    // Then adjust sign for Liability/Equity.

    // UNION Query for ALL history up to AsOfDate
    const sql = `
      SELECT 
        coa_id, 
        SUM(debit) - SUM(credit) as net_debit
      FROM (
        -- A. Journal Lines
        SELECT l.coa_id, l.debit, l.credit
        FROM journal_entry_lines l
        JOIN journal_entries j ON l.journal_id = j.journal_id
        WHERE j.journal_date <= ? AND j.status = 'posted'

        UNION ALL

        -- B. Cash Transactions - Header (Cash Account)
        SELECT c.cash_account_id as coa_id, 
          IF(c.transaction_type = 'in', c.total_amount, 0) as debit, 
          IF(c.transaction_type = 'out', c.total_amount, 0) as credit
        FROM cash_transactions c
        WHERE c.transaction_date <= ? AND c.status = 'posted'

        UNION ALL

        -- C. Cash Transactions - Detail (Counter Account)
        SELECT d.coa_id,
          IF(c.transaction_type = 'out', d.amount, 0) as debit, 
          IF(c.transaction_type = 'in', d.amount, 0) as credit
        FROM cash_transaction_details d
        JOIN cash_transactions c ON d.cash_id = c.cash_id
        WHERE c.transaction_date <= ? AND c.status = 'posted'

        UNION ALL

        -- D. POS Transactions - Asset Side (Cash/Bank)
        SELECT o.coa_id,
          o.total_amount as debit,
          0 as credit
        FROM pos_orders o
        WHERE o.created_at <= ?

        UNION ALL

        -- E. POS Transactions - Liability Side (Tax/Difference)
        -- We'll use a specific COA for Tax (e.g., ID 17 = Hutang Pajak)
        -- If the user has a different mapping, we should ideally fetch it from settings.
        -- For now, let's map the 'Credit' side of the tax to COA 17.
        SELECT 17 as coa_id,
          0 as debit,
          (o.total_amount - (SELECT SUM(subtotal) FROM pos_order_items WHERE order_id = o.id)) as credit
        FROM pos_orders o
        WHERE o.created_at <= ?
        HAVING credit != 0

      ) as unified_mutations
      WHERE coa_id IN (?)
      GROUP BY coa_id
    `

    const params = [
      asOfDate,
      asOfDate,
      asOfDate,
      asOfDate,
      asOfDate,
      accounts.map(a => a.coa_id)
    ]

    const [balances] = await db.query<RowDataPacket[]>(sql, params)
    const balanceMap = new Map()
    balances.forEach((b: any) => balanceMap.set(b.coa_id, Number(b.net_debit)))


    // 3. Current Year Earnings (Laba Tahun Berjalan) Calculation
    // We need to calculate Net Profit (Revenue - Expense) up to AsOfDate manually
    // because Retained Earnings account might not be explicitly updated every day.
    // Formula: Sum(Revenue - Expense) up to AsOfDate.
    // Revenue: Credit - Debit. Expense: Debit - Credit.
    // Net Income = (Revenue - Expense).
    // Let's create a separate small query for Net Income.
    // ... Actually, it's easier to just assume Retained Earnings is manual or calculated separately.
    // BUT usually Balance Sheet MUST balance. Assets = Liab + Equity.
    // If we rely on stored data only, it might not balance if Net Income is missing from Equity.
    // Let's implement dynamic Net Income calculation and add it to Equity.

    const netIncomeSql = `
      SELECT 
        SUM(CASE 
          WHEN a.account_class = 'REVENUE' THEN (val.credit - val.debit)
          WHEN a.account_class = 'EXPENSE' THEN (val.debit - val.credit) * -1 -- Expenses reduce equity
          ELSE 0 
        END) as net_income
      FROM (
        SELECT l.coa_id, SUM(l.debit) as debit, SUM(l.credit) as credit
        FROM journal_entry_lines l JOIN journal_entries j ON l.journal_id = j.journal_id 
        WHERE j.journal_date <= ? AND j.status = 'posted' GROUP BY l.coa_id
        
        UNION ALL

        SELECT c.cash_account_id as coa_id, 
          SUM(IF(c.transaction_type = 'in', c.total_amount, 0)) as debit, 
          SUM(IF(c.transaction_type = 'out', c.total_amount, 0)) as credit
        FROM cash_transactions c WHERE c.transaction_date <= ? AND c.status = 'posted' GROUP BY c.cash_account_id
        
        UNION ALL

        SELECT d.coa_id,
          SUM(IF(c.transaction_type = 'out', d.amount, 0)) as debit,
          SUM(IF(c.transaction_type = 'in', d.amount, 0)) as credit
        FROM cash_transaction_details d JOIN cash_transactions c ON d.cash_id = c.cash_id 
        WHERE c.transaction_date <= ? AND c.status = 'posted' GROUP BY d.coa_id

        UNION ALL

        -- POS Revenue (Product Subtotals)
        SELECT i.coa_id, 0 as debit, SUM(i.subtotal) as credit
        FROM pos_order_items i JOIN pos_orders o ON i.order_id = o.id
        WHERE o.created_at <= ? GROUP BY i.coa_id

        UNION ALL

        -- POS Tax/Adj (If treated as Revenue)
        -- If Tax should be Revenue, we keep it here. 
        -- If Tax should be Liability, we REMOVE it from here and add it to the Assets/Liabilities query below.
        -- Given most business treat POS tax as PPN (Liability), let's assume Liability.
        -- So we REMOVE the Tax-side from Current Earnings calculation.
        SELECT 0 as coa_id, 0 as debit, 0 as credit WHERE 1=0
      ) as val
      JOIN coa_accounts a ON val.coa_id = a.coa_id
      WHERE a.account_class IN ('REVENUE', 'EXPENSE')
    `
    const [incomeRows] = await db.query<RowDataPacket[]>(netIncomeSql, [asOfDate, asOfDate, asOfDate, asOfDate, asOfDate])
    const currentEarnings = Number(incomeRows[0]?.net_income) || 0


    // 4. Structure Report
    const assets: any[] = []
    const liabilities: any[] = []
    const equity: any[] = []
    
    let totalAssets = 0
    let totalLiabilities = 0
    let totalEquity = 0

    accounts.forEach((acc: any) => {
      let amount = balanceMap.get(acc.coa_id) || 0
      
      if (acc.account_class === 'ASSET') {
        // Debit is positive
        if (amount !== 0) {
          assets.push({ ...acc, amount })
          totalAssets += amount
        }
      } else {
        // Liability/Equity: Credit is positive.
        // Net Debit = Debit - Credit. So Credit Balance = -(Net Debit).
        amount = -amount 
        
        if (amount !== 0) {
          if (acc.account_class === 'LIABILITY') {
            liabilities.push({ ...acc, amount })
            totalLiabilities += amount
          } else {
            equity.push({ ...acc, amount })
            totalEquity += amount
          }
        }
      }
    })

    // Add Current Earnings to Equity
    if (currentEarnings !== 0) {
      equity.push({
        coa_code: '9999-System',
        coa_name: 'Current Earnings (Laba Tahun Berjalan)',
        amount: currentEarnings
      })
      totalEquity += currentEarnings
    }

    return {
      as_of: asOfDate,
      assets,
      liabilities,
      equity,
      total_assets: totalAssets,
      total_liabilities: totalLiabilities,
      total_equity: totalEquity,
      // Check Balance
      is_balanced: Math.abs(totalAssets - (totalLiabilities + totalEquity)) < 0.01
    }

  } catch (error: any) {
    console.error('Balance Sheet API Error:', error)
    throw createError({ statusCode: 500, statusMessage: error.message })
  }
})
