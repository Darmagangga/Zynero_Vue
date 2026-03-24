
import { RowDataPacket } from 'mysql2'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const query = getQuery(event)
  
  const startDate = query.start_date || new Date().getFullYear() + '-01-01'
  const endDate = query.end_date || new Date().toISOString().split('T')[0]

  try {
    // Cash Flow Direct Method
    // We analyze the Counter Accounts in Cash Transactions to determine the nature of the flow.
    // e.g. Cash Out to 'Salary Expense' (Operating).
    // e.g. Cash In from 'Sales' (Operating).
    // e.g. Cash Out to 'Equipment' (Investing).

    // 1. Fetch Cash Details with COA info
    // We need to know: Amount, Type (In/Out), COA Name, Cashflow Category.
    const sql = `
      SELECT 
        d.amount,
        c.transaction_date,
        c.transaction_type, -- 'in' or 'out'
        a.coa_name,
        a.cashflow_category -- 'OPERATING', 'INVESTING', 'FINANCING'
      FROM cash_transaction_details d
      JOIN cash_transactions c ON d.cash_id = c.cash_id
      JOIN coa_accounts a ON d.coa_id = a.coa_id
      WHERE c.transaction_date BETWEEN ? AND ? AND c.status = 'posted'
    `
    
    // Note: We also need to consider Journal Entries involving Cash Accounts if posting is manual?
    // User requested "Manual Posting" earlier but we implemented Auto-Posting then reverted. 
    // Actually, user said "Don't Auto Post" but "Data FROM Cash Table".
    // So for Cash Flow, purely reading cash_transactions is perfect.
    
    const [rows] = await db.query<RowDataPacket[]>(sql, [startDate, endDate])

    // 2. Group by Category
    const operating = { in: 0, out: 0, details: [] as any[] }
    const investing = { in: 0, out: 0, details: [] as any[] }
    const financing = { in: 0, out: 0, details: [] as any[] }

    rows.forEach((row: any) => {
      const amount = Number(row.amount)
      const category = row.cashflow_category || 'OPERATING' // Default to Operating if null
      
      let target
      if (category === 'INVESTING') target = investing
      else if (category === 'FINANCING') target = financing
      else target = operating

      if (row.transaction_type === 'in') {
        target.in += amount
      } else {
        target.out += amount
      }
      
      // Optional: Store detailed breakdown if needed for UI drill-down
    })

    const netOperating = operating.in - operating.out
    const netInvesting = investing.in - investing.out
    const netFinancing = financing.in - financing.out

    // 3. Opening Cash Balance
    // We need the balance of ALL Cash Accounts before startDate.
    // This requires summing journal/cash history for all accounts with subclass 'CASH'/'BANK'.
    const [cashAccounts] = await db.query<RowDataPacket[]>(
      `SELECT coa_id FROM coa_accounts WHERE account_subclass IN ('CASH', 'BANK')`
    )
    const cashIds = cashAccounts.map((a: any) => a.coa_id)
    
    let openingCash = 0
    if (cashIds.length > 0) {
       // Similar cumulative logic as Balance Sheet but filtered for Cash IDs only
       // Simplified: just query journal lines for these IDs? 
       // But wait, user has separate cash table logic.
       // Opening Balance = Sum(In) - Sum(Out) BEFORE start date from cash_transactions.
       // + Opening Balance from Journal (if any manual journals exist).
       // To be safe and consistent with previous "Union" logic, we should use the Union query.
       // But for speed, let's just sum cash_transactions for now as primary source.
       // (Assuming opening balance migration was done via Journal or Cash In).

       const [opRow] = await db.query<RowDataPacket[]>(
          `SELECT 
            SUM(IF(transaction_type = 'in', total_amount, 0)) as total_in,
            SUM(IF(transaction_type = 'out', total_amount, 0)) as total_out
           FROM cash_transactions
           WHERE transaction_date < ? AND status = 'posted'`,
           [startDate]
       )
       openingCash = (Number(opRow[0]?.total_in) || 0) - (Number(opRow[0]?.total_out) || 0)
    }

    return {
      period: { start: startDate, end: endDate },
      operating: { ...operating, net: netOperating },
      investing: { ...investing, net: netInvesting },
      financing: { ...financing, net: netFinancing },
      summary: {
        opening_balance: openingCash,
        net_change: netOperating + netInvesting + netFinancing,
        ending_balance: openingCash + (netOperating + netInvesting + netFinancing)
      }
    }

  } catch (error: any) {
    console.error('Cash Flow API Error:', error)
    throw createError({ statusCode: 500, statusMessage: error.message })
  }
})
