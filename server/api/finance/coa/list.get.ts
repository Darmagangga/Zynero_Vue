import { RowDataPacket } from 'mysql2';

export default defineEventHandler(async (event) => {
  const db = useDb();
  
  try {
    // Select all necessary columns for the list view
    const query = getQuery(event);
    const page = Number(query.page) || 1;
    const limit = Number(query.limit) || 10;
    const offset = (page - 1) * limit;
    const search = query.search ? `%${query.search}%` : null;

    let sql = 'SELECT coa_id, coa_code, coa_name, coa_level, account_class, normal_balance, is_active,is_postable FROM coa_accounts';
    let countSql = 'SELECT COUNT(*) as total FROM coa_accounts';
    const params: any[] = [];
    const countParams: any[] = [];

    // Add Search Condition
    if (search) {
      const whereClause = ' WHERE coa_code LIKE ? OR coa_name LIKE ?';
      sql += whereClause;
      countSql += whereClause;
      params.push(search, search);
      countParams.push(search, search);
    }

    // Add Sorting
    sql += ' ORDER BY coa_code ASC';

    // Add Pagination
    sql += ' LIMIT ? OFFSET ?';
    params.push(limit, offset);

    // Execute Queries
    const [rows] = await db.query<RowDataPacket[]>(sql, params);
    const [countResult] = await db.query<RowDataPacket[]>(countSql, countParams);
    
    const total = countResult[0]?.total || 0;

    return {
      data: rows,
      total,
      page,
      limit,
      totalPages: Math.ceil(total / limit)
    };
  } catch (error) {
    console.error('Fetch COA Error:', error);
    // Throw error to frontend instead of hiding it with empty array, so we see the red error box
    throw createError({
      statusCode: 500,
      statusMessage: 'Database Error: ' + (error as Error).message
    });
  }
});
