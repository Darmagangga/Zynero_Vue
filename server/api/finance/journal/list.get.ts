import { RowDataPacket } from 'mysql2';

export default defineEventHandler(async (event) => {
  const db = useDb();
  const query = getQuery(event);
  
  const page = Number(query.page) || 1;
  const limit = Number(query.limit) || 10;
  const offset = (page - 1) * limit;
  const search = query.search ? `%${query.search}%` : null;

  try {
    let sql = `
      SELECT j.*, b.branch_name,
        (SELECT COUNT(*) FROM journal_entry_lines WHERE journal_id = j.journal_id) as line_count
      FROM journal_entries j
      LEFT JOIN branches b ON j.branch_id = b.branch_id
    `;
    let countSql = 'SELECT COUNT(*) as total FROM journal_entries j';
    const params: any[] = [];
    const countParams: any[] = [];
    const whereConditions: string[] = [];

    if (search) {
      whereConditions.push('(j.journal_number LIKE ? OR j.description LIKE ?)');
      params.push(search, search);
      countParams.push(search, search);
    }

    if (query.startDate) {
      whereConditions.push('j.journal_date >= ?');
      params.push(query.startDate);
      countParams.push(query.startDate);
    }

    if (query.endDate) {
      whereConditions.push('j.journal_date <= ?');
      params.push(query.endDate);
      countParams.push(query.endDate);
    }

    if (query.branch_id && !['0', 'all', 'null', 'undefined', ''].includes(String(query.branch_id))) {
      whereConditions.push('j.branch_id = ?');
      params.push(query.branch_id);
      countParams.push(query.branch_id);
    }

    if (whereConditions.length > 0) {
      const whereClause = ' WHERE ' + whereConditions.join(' AND ');
      sql += whereClause;
      countSql += whereClause;
    }

    // Sorting
    const sortKey = (query.sortKey as string) || 'journal_date';
    const sortOrder = query.sortOrder === 'asc' ? 'ASC' : 'DESC';
    const allowedSorts = ['journal_number', 'journal_date', 'description', 'total_debit', 'total_credit', 'status'];
    const orderBy = allowedSorts.includes(sortKey) ? `j.${sortKey}` : 'j.journal_date';

    sql += ` ORDER BY ${orderBy} ${sortOrder}, j.journal_id DESC`;
    sql += ' LIMIT ? OFFSET ?';
    params.push(limit, offset);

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
    console.error('List Journal Error:', error);
    throw createError({
      statusCode: 500,
      statusMessage: (error as Error).message || 'Database Error'
    });
  }
});
