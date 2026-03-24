import { RowDataPacket } from 'mysql2'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const query = getQuery(event)
  const today = new Date()
  const firstDayOfMonth = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0]

  try {
    // 1. Get Total Cash/Bank Balance (All time)
    // Uses the unified ledger logic for accounts with KAS/BANK keywords
    const [cashBalanceRows] = await db.query<RowDataPacket[]>(`
      SELECT SUM(balance) as total_cash
      FROM (
        -- Journal Lines
        SELECT SUM(l.debit - l.credit) as balance
        FROM journal_entry_lines l
        JOIN coa_accounts a ON l.coa_id = a.coa_id
        WHERE a.account_subclass IN ('KAS', 'BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%'

        UNION ALL

        -- Cash Transaction Header (If matching Account)
        SELECT SUM(CASE WHEN transaction_type = 'in' THEN total_amount ELSE -total_amount END) as balance
        FROM cash_transactions c
        JOIN coa_accounts a ON c.cash_account_id = a.coa_id
        WHERE a.account_subclass IN ('KAS', 'BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%'

        UNION ALL

        -- Cash Transaction Details (If matching Account)
        SELECT SUM(CASE WHEN h.transaction_type = 'in' THEN -d.amount ELSE d.amount END) as balance
        FROM cash_transaction_details d
        JOIN cash_transactions h ON d.cash_id = h.cash_id
        JOIN coa_accounts a ON d.coa_id = a.coa_id
        WHERE a.account_subclass IN ('KAS', 'BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%'

        UNION ALL

        -- POS Transactions
        SELECT SUM(total_amount) as balance
        FROM pos_orders
      ) combined
    `)

    // 2. Get Net Profit This Month
    const [profitRows] = await db.query<RowDataPacket[]>(`
      SELECT SUM(activity) as net_profit
      FROM (
        -- Revenue (+Credit, -Debit)
        SELECT SUM(l.credit - l.debit) as activity
        FROM journal_entry_lines l
        JOIN coa_accounts a ON l.coa_id = a.coa_id
        WHERE a.account_class = 'REVENUE' AND l.journal_id IN (SELECT journal_id FROM journal_entries WHERE journal_date >= ?)

        UNION ALL

        -- Expense (-Debit, +Credit)
        SELECT SUM(l.credit - l.debit) as activity
        FROM journal_entry_lines l
        JOIN coa_accounts a ON l.coa_id = a.coa_id
        WHERE a.account_class = 'EXPENSE' AND l.journal_id IN (SELECT journal_id FROM journal_entries WHERE journal_date >= ?)

        UNION ALL

        -- Cash Trans (Revenue-like/Expense-like from details)
        SELECT SUM(CASE WHEN h.transaction_type = 'in' THEN d.amount ELSE -d.amount END) as activity
        FROM cash_transaction_details d
        JOIN cash_transactions h ON d.cash_id = h.cash_id
        JOIN coa_accounts a ON d.coa_id = a.coa_id
        WHERE h.transaction_date >= ? AND (a.account_class = 'REVENUE' OR a.account_class = 'EXPENSE')

        UNION ALL

        -- POS Items (Revenue)
        SELECT SUM(i.subtotal) as activity
        FROM pos_order_items i
        JOIN pos_orders o ON i.order_id = o.id
        WHERE o.created_at >= ?
      ) combined
    `, [firstDayOfMonth, firstDayOfMonth, firstDayOfMonth, firstDayOfMonth])

    // 3. Recent Activities (Unified)
    const [activities] = await db.query<RowDataPacket[]>(`
      (SELECT 
        'Journal' as type, 
        CAST(journal_number AS CHAR CHARACTER SET utf8mb4) as ref, 
        CAST(description AS CHAR CHARACTER SET utf8mb4) as description, 
        journal_date as date, 
        total_debit as amount,
        'journal' as link
       FROM journal_entries 
       ORDER BY journal_date DESC, created_at DESC LIMIT 5)
      UNION ALL
      (SELECT 
        CASE WHEN transaction_type = 'in' THEN 'Cash In' ELSE 'Cash Out' END as type, 
        CAST(transaction_number AS CHAR CHARACTER SET utf8mb4) as ref, 
        CAST(description AS CHAR CHARACTER SET utf8mb4) as description, 
        transaction_date as date, 
        total_amount as amount,
        'cash' as link
       FROM cash_transactions 
       ORDER BY transaction_date DESC, created_at DESC LIMIT 5)
      UNION ALL
      (SELECT 
        'POS Sale' as type, 
        CAST(invoice_no AS CHAR CHARACTER SET utf8mb4) as ref, 
        CAST(CONCAT('Sales to ', IFNULL(customer_name, 'General Customer')) AS CHAR CHARACTER SET utf8mb4) as description, 
        DATE(created_at) as date, 
        total_amount as amount,
        'pos' as link
       FROM pos_orders 
       ORDER BY created_at DESC LIMIT 5)
      ORDER BY date DESC LIMIT 8
    `)

    // 4. Trend
    const startDate = (query.start_date as string) || new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0]
    const endDate = (query.end_date as string) || new Date().toISOString().split('T')[0]

    // Get opening balance
    const [openingBalance] = await db.query<RowDataPacket[]>(`
      SELECT SUM(balance) as opening
      FROM (
        -- Journal Lines
        SELECT SUM(l.debit - l.credit) as balance
        FROM journal_entry_lines l 
        JOIN journal_entries j ON l.journal_id = j.journal_id
        JOIN coa_accounts a ON l.coa_id = a.coa_id
        WHERE j.status = 'posted' AND j.journal_date < ? 
        AND (a.account_subclass IN ('KAS', 'BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%')

        UNION ALL

        -- Cash Transactions
        SELECT SUM(CASE WHEN transaction_type = 'in' THEN total_amount ELSE -total_amount END) as balance
        FROM cash_transactions 
        WHERE status = 'posted' AND transaction_date < ?

        UNION ALL

        -- POS Transactions
        SELECT SUM(total_amount) as balance 
        FROM pos_orders 
        WHERE created_at < ?
      ) combined
    `, [(startDate as string), (startDate as string), (startDate as string)])

    // Transactions in range
    const [transactions] = await db.query<RowDataPacket[]>(`
      SELECT txn_date, txn_time, ref_number, amount
      FROM (
        SELECT transaction_date as txn_date, created_at as txn_time, CAST(transaction_number AS CHAR CHARACTER SET utf8mb4) as ref_number,
          CASE WHEN transaction_type = 'in' THEN total_amount ELSE -total_amount END as amount
        FROM cash_transactions WHERE status = 'posted' AND transaction_date BETWEEN ? AND ?
        UNION ALL
        SELECT j.journal_date as txn_date, j.created_at as txn_time, CAST(j.journal_number AS CHAR CHARACTER SET utf8mb4) as ref_number, SUM(l.debit - l.credit) as amount
        FROM journal_entry_lines l JOIN journal_entries j ON l.journal_id = j.journal_id
        JOIN coa_accounts a ON l.coa_id = a.coa_id
        WHERE j.status = 'posted' AND j.journal_date BETWEEN ? AND ? AND (a.account_subclass IN ('KAS', 'BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%')
        GROUP BY j.journal_id, j.journal_date, j.created_at, j.journal_number
        UNION ALL
        SELECT DATE(created_at) as txn_date, created_at as txn_time, CAST(invoice_no AS CHAR CHARACTER SET utf8mb4) as ref_number, total_amount as amount
        FROM pos_orders WHERE created_at BETWEEN ? AND ?
      ) combined ORDER BY txn_date ASC, txn_time ASC
    `, [startDate, endDate, startDate, endDate, startDate + ' 00:00:00', endDate + ' 23:59:59'])

    let runningBalance = Number(openingBalance[0]?.opening || 0)
    const trendData = transactions.map(txn => {
      runningBalance += Number(txn.amount || 0)
      return runningBalance
    })
    const trendLabels = transactions.map(txn => txn.ref_number || 'N/A')

    // 5. Cash Flow Movement
    const [cashFlow] = await db.query<RowDataPacket[]>(`
      SELECT SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END) as total_in, SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END) as total_out
      FROM (
        SELECT transaction_type as type, total_amount as amount FROM cash_transactions WHERE status = 'posted' AND transaction_date >= ?
        UNION ALL
        SELECT CASE WHEN l.credit > l.debit THEN 'in' ELSE 'out' END as type, ABS(l.credit - l.debit) as amount
        FROM journal_entry_lines l JOIN journal_entries j ON l.journal_id = j.journal_id
        JOIN coa_accounts a ON l.coa_id = a.coa_id
        WHERE j.status = 'posted' AND j.journal_date >= ? AND (a.account_subclass IN ('KAS', 'BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%')
        UNION ALL
        SELECT 'in' as type, total_amount as amount FROM pos_orders WHERE created_at >= ?
      ) combined
    `, [firstDayOfMonth, firstDayOfMonth, firstDayOfMonth])

    // 6. Retail Insights
    // Get today and yesterday in Asia/Makassar timezone
    const makassarOptions: Intl.DateTimeFormatOptions = { 
      timeZone: 'Asia/Makassar', 
      year: 'numeric', 
      month: '2-digit', 
      day: '2-digit' 
    }
    // 'en-CA' gives YYYY-MM-DD which matches MySQL DATE format
    const formatter = new Intl.DateTimeFormat('en-CA', makassarOptions)
    
    const nowLocalDate = new Date()
    const todayStr = formatter.format(nowLocalDate)
    
    const yesterdayLocalDate = new Date()
    yesterdayLocalDate.setDate(yesterdayLocalDate.getDate() - 1)
    const yesterdayStr = formatter.format(yesterdayLocalDate)

    const [salesTodayRows] = await db.query<RowDataPacket[]>(
      'SELECT SUM(total_amount) as total FROM pos_orders WHERE DATE(DATE_ADD(created_at, INTERVAL 8 HOUR)) = ?',
      [todayStr]
    )
    
    const [salesYesterdayRows] = await db.query<RowDataPacket[]>(
      'SELECT SUM(total_amount) as total FROM pos_orders WHERE DATE(DATE_ADD(created_at, INTERVAL 8 HOUR)) = ?',
      [yesterdayStr]
    )

    const [topProducts] = await db.query<RowDataPacket[]>(`
        SELECT product_name, SUM(quantity) as qty, SUM(subtotal) as total 
        FROM pos_order_items i 
        JOIN pos_orders o ON i.order_id = o.id 
        WHERE DATE(DATE_ADD(o.created_at, INTERVAL 8 HOUR)) BETWEEN ? AND ?
        GROUP BY product_name 
        ORDER BY qty DESC LIMIT 5
    `, [startDate, endDate])

    const [paymentMethods] = await db.query<RowDataPacket[]>(`
        SELECT pm.name, COUNT(*) as count, SUM(o.total_amount) as total 
        FROM pos_orders o 
        LEFT JOIN pos_payment_methods pm ON o.payment_method_id = pm.id 
        WHERE DATE(DATE_ADD(o.created_at, INTERVAL 8 HOUR)) BETWEEN ? AND ?
        GROUP BY pm.name
    `, [startDate, endDate])

    return {
      stats: {
        totalCash: cashBalanceRows[0]?.total_cash || 0,
        netProfit: profitRows[0]?.net_profit || 0,
        activityCount: activities.length
      },
      chartData: trendData,
      chartLabels: trendLabels,
      activities: activities,
      cashFlow: {
        cashIn: cashFlow[0]?.total_in || 0,
        cashOut: cashFlow[0]?.total_out || 0,
        netFlow: (cashFlow[0]?.total_in || 0) - (cashFlow[0]?.total_out || 0)
      },
      retail: {
        salesToday: salesTodayRows[0]?.total || 0,
        salesYesterday: salesYesterdayRows[0]?.total || 0,
        topProducts: topProducts,
        paymentMethods: paymentMethods
      }
    }
  } catch (error: any) {
    console.error('Dashboard Error:', error)
    throw createError({ statusCode: 500, statusMessage: error.message || 'Failed' })
  }
})
