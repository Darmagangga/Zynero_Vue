
import { RowDataPacket } from 'mysql2'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const query = getQuery(event)
  
  try {
    const page = Number(query.page) || 1
    const limit = Number(query.limit) || 10
    const offset = (page - 1) * limit
    const search = query.search ? `%${query.search}%` : null
    const type = query.type // 'in' or 'out' or null

    let sql = `
      SELECT 
        c.*, 
        a.coa_name as cash_account_name, 
        a.coa_code as cash_account_code,
        b.branch_name
      FROM cash_transactions c
      LEFT JOIN coa_accounts a ON c.cash_account_id = a.coa_id
      LEFT JOIN branches b ON c.branch_id = b.branch_id
    `
    
    let countSql = `SELECT COUNT(*) as total FROM cash_transactions c`
    
    const params: any[] = []
    const countParams: any[] = []
    const conditions: string[] = []

    // Search
    if (search) {
      conditions.push(`(c.transaction_number LIKE ? OR c.description LIKE ?)`)
      params.push(search, search)
      countParams.push(search, search)
    }

    // Filter Type
    if (type) {
      conditions.push(`c.transaction_type = ?`)
      params.push(type)
      countParams.push(type)
    }

    if (query.startDate) {
      conditions.push('c.transaction_date >= ?');
      params.push(query.startDate);
      countParams.push(query.startDate);
    }

    if (query.endDate) {
      conditions.push('c.transaction_date <= ?');
      params.push(query.endDate);
      countParams.push(query.endDate);
    }

    if (query.branch_id && !['0', 'all', 'null', 'undefined', ''].includes(String(query.branch_id))) {
      conditions.push('c.branch_id = ?');
      params.push(query.branch_id);
      countParams.push(query.branch_id);
    }

    if (conditions.length > 0) {
      const whereClause = ' WHERE ' + conditions.join(' AND ')
      sql += whereClause
      countSql += whereClause
    }

    // Order & Limit
    sql += ` ORDER BY c.transaction_date DESC, c.created_at DESC LIMIT ? OFFSET ?`
    params.push(limit, offset)

    const [rows] = await db.query<RowDataPacket[]>(sql, params)
    const [countResult] = await db.query<RowDataPacket[]>(countSql, countParams)
    const total = countResult[0]?.total || 0

    return {
      data: rows,
      total,
      page,
      limit,
      totalPages: Math.ceil(total / limit)
    }

  } catch (error: any) {
    console.error('Fetch Cash Transactions Error:', error)
    throw createError({
      statusCode: 500,
      statusMessage: error.message
    })
  }
})
