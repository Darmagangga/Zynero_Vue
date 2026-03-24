
import { RowDataPacket } from 'mysql2'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const query = getQuery(event)
  
  const coaId = query.coa_id
  const startDate = query.start_date || new Date().getFullYear() + '-01-01'
  const endDate = query.end_date || new Date().toISOString().split('T')[0]

  if (!coaId) {
    return { opening_balance: 0, transactions: [], ending_balance: 0 }
  }

  try {
    // 1. Get Account Info (Normal Balance)
    const [accountRows] = await db.query<RowDataPacket[]>(
      'SELECT normal_balance, coa_name, coa_code FROM coa_accounts WHERE coa_id = ?', 
      [coaId]
    )
    const account = accountRows[0]
    if (!account) throw new Error('Account not found')
    
    // 2. Helper to construct UNION query for a specific condition (Opening or Range)
    const getUnionQuery = (dateCondition: string, dateParams: any[]) => {
      // A. Journal Lines
      let sql = `
        SELECT 
          j.journal_date as date, 
          j.journal_number as ref_number, 
          COALESCE(l.description, j.description) as description,
          j.description as header_desc,
          l.debit, 
          l.credit,
          j.created_at
        FROM journal_entry_lines l
        JOIN journal_entries j ON l.journal_id = j.journal_id
        WHERE l.coa_id = ? AND ${dateCondition} AND j.status = 'posted'
      `
      const params = [coaId, ...dateParams]

      // B. Cash Transactions - Header Side (If this COA is the Cash Account)
      // Cash In -> Debit, Cash Out -> Credit
      sql += ` UNION ALL
        SELECT 
          c.transaction_date as date,
          c.transaction_number as ref_number,
          c.description,
          c.description as header_desc,
          IF(c.transaction_type = 'in', c.total_amount, 0) as debit,
          IF(c.transaction_type = 'out', c.total_amount, 0) as credit,
          c.created_at
        FROM cash_transactions c
        WHERE c.cash_account_id = ? AND ${dateCondition.replace(/j\.journal_date/g, 'c.transaction_date')} AND c.status = 'posted'
      `
      params.push(coaId, ...dateParams)

      // C. Cash Transactions - Detail Side (If this COA is the Counter Account)
      // Cash In -> Credit (Income), Cash Out -> Debit (Expense)
      sql += ` UNION ALL
        SELECT 
          c.transaction_date as date,
          c.transaction_number as ref_number,
          COALESCE(d.description, c.description) as description,
          c.description as header_desc,
          IF(c.transaction_type = 'out', d.amount, 0) as debit,
          IF(c.transaction_type = 'in', d.amount, 0) as credit,
          c.created_at
        FROM cash_transaction_details d
        JOIN cash_transactions c ON d.cash_id = c.cash_id
        WHERE d.coa_id = ? AND ${dateCondition.replace(/j\.journal_date/g, 'c.transaction_date')} AND c.status = 'posted'
      `
      params.push(coaId, ...dateParams)

      return { sql, params }
    }

    // 3. Opening Balance Logic
    // date < startDate
    const op = getUnionQuery('j.journal_date < ?', [startDate])
    // Sum logic is easiest by wrapping the UNION in a subquery
    const [opRows] = await db.query<RowDataPacket[]>(
      `SELECT SUM(u.debit) as total_debit, SUM(u.credit) as total_credit FROM (${op.sql}) as u`,
      op.params
    )
    let openingBal = (Number(opRows[0]?.total_debit) || 0) - (Number(opRows[0]?.total_credit) || 0)

    // 4. Transactions List
    // date BETWEEN start AND end
    const tx = getUnionQuery('j.journal_date BETWEEN ? AND ?', [startDate, endDate])
    
    // Final Select with Sort
    const [transactions] = await db.query<RowDataPacket[]>(
      `SELECT * FROM (${tx.sql}) as u ORDER BY u.date ASC, u.created_at ASC`,
      tx.params
    )
    
    // Map to simple structure for UI
    const mappedTransactions = transactions.map((t: any) => ({
      journal_date: t.date,
      journal_number: t.ref_number,
      description: t.description,
      header_desc: t.header_desc,
      debit: Number(t.debit),
      credit: Number(t.credit)
    }))

    return {
      account,
      opening_balance: openingBal,
      transactions: mappedTransactions
    }

  } catch (error: any) {
    console.error('Ledger API Error:', error)
    throw createError({
      statusCode: 500,
      statusMessage: error.message
    })
  }
})
