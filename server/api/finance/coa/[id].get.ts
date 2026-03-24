import { RowDataPacket } from 'mysql2';

export default defineEventHandler(async (event) => {
  const db = useDb();
  const id = getRouterParam(event, 'id');

  try {
    const [rows] = await db.query<RowDataPacket[]>(
      'SELECT * FROM coa_accounts WHERE coa_id = ?',
      [id]
    );

    if (!rows.length) {
      throw createError({
        statusCode: 404,
        statusMessage: 'Account not found'
      });
    }

    return rows[0];
  } catch (error) {
    if ((error as any).statusCode === 404) throw error;
    console.error('Get COA Error:', error);
    throw createError({
      statusCode: 500,
      statusMessage: 'Database Error: ' + (error as Error).message
    });
  }
});
