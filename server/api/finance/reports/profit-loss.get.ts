
import { RowDataPacket } from 'mysql2'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const query = getQuery(event)
  
  const startDate = query.start_date || new Date().getFullYear() + '-01-01'
  const endDate = query.end_date || new Date().toISOString().split('T')[0]

  try {
    // 1. Get Accounts (Revenue & Expense)
    // We fetch ALL accounts first to structure the report
    const [accounts] = await db.query<RowDataPacket[]>(
      `SELECT coa_id, coa_code, coa_name, account_class, normal_balance 
       FROM coa_accounts 
       WHERE account_class IN ('REVENUE', 'EXPENSE')
       ORDER BY coa_code ASC`
    )

    if (accounts.length === 0) return { revenue: [], expense: [], net_profit: 0 }

    // 2. Fetch Balances for these accounts using UNION Logic (Journal + Cash)
    // Positive Amount means CREDIT balance for REVENUE, DEBIT balance for EXPENSE (based on Normal Balance)
    // Actually, let's just sum Net Activity (Credit - Debit) for Revenue, and (Debit - Credit) for Expense.
    
    // Helper for Union Query (Similar to Ledger but Grouped by COA)
    const sql = `
      SELECT 
        coa_id, 
        SUM(credit) - SUM(debit) as net_activity
      FROM (
        -- A. Journal Lines
        SELECT l.coa_id, l.debit, l.credit
        FROM journal_entry_lines l
        JOIN journal_entries j ON l.journal_id = j.journal_id
        WHERE j.journal_date BETWEEN ? AND ? AND j.status = 'posted'

        UNION ALL

        -- B. Cash Transactions - Header Side (Cash Account)
        -- Revenue/Expense usually NOT Cash Account header, but just in case
        SELECT c.cash_account_id as coa_id, 
          IF(c.transaction_type = 'in', c.total_amount, 0) as debit, 
          IF(c.transaction_type = 'out', c.total_amount, 0) as credit
        FROM cash_transactions c
        WHERE c.transaction_date BETWEEN ? AND ? AND c.status = 'posted'

        UNION ALL

        -- C. Cash Transactions - Detail Side (Counter Account)
        -- Cash In -> Credit (Income), Cash Out -> Debit (Expense)
        SELECT d.coa_id,
          IF(c.transaction_type = 'out', d.amount, 0) as debit,
          IF(c.transaction_type = 'in', d.amount, 0) as credit
        FROM cash_transaction_details d
        JOIN cash_transactions c ON d.cash_id = c.cash_id
        WHERE c.transaction_date BETWEEN ? AND ? AND c.status = 'posted'

        UNION ALL

        -- D. POS Transactions - Revenue Side (Only items, tax is liability)
        SELECT i.coa_id,
          0 as debit,
          i.subtotal as credit
        FROM pos_order_items i
        JOIN pos_orders o ON i.order_id = o.id
        WHERE o.created_at BETWEEN ? AND ?

      ) as unified_mutations
      WHERE coa_id IN (?)
      GROUP BY coa_id
    `

    const params = [
      startDate, endDate, 
      startDate, endDate, 
      startDate, endDate, 
      startDate, endDate, 
      accounts.map(a => a.coa_id)
    ]

    const [balances] = await db.query<RowDataPacket[]>(sql, params)
    
    // Map Balances to Accounts
    const balanceMap = new Map()
    balances.forEach((b: any) => balanceMap.set(b.coa_id, Number(b.net_activity)))

    // 3. Structure Report
    const revenue = []
    const expense = []
    let totalRevenue = 0
    let totalExpense = 0

    for (const acc of accounts) {
      let amount = balanceMap.get(acc.coa_id) || 0
      
      // Adjust sign based on Account Class
      // Revenue: Credit is positive (Net Activity = Credit - Debit) -> ALREADY CORRECT
      // Expense: Debit is positive (Net Activity = Credit - Debit) -> WE NEED TO NEGATE IT
      if (acc.account_class === 'EXPENSE') {
        amount = -amount
      }

      if (amount !== 0) {
        const item = { ...acc, amount }
        if (acc.account_class === 'REVENUE') {
          revenue.push(item)
          totalRevenue += amount
        } else {
          expense.push(item)
          totalExpense += amount
        }
      }
    }

    return {
      period: { start: startDate, end: endDate },
      revenue,
      expense,
      total_revenue: totalRevenue,
      total_expense: totalExpense,
      net_profit: totalRevenue - totalExpense
    }

  } catch (error: any) {
    console.error('Profit Loss API Error:', error)
    throw createError({ statusCode: 500, statusMessage: error.message })
  }
})
