import { RowDataPacket, ResultSetHeader } from 'mysql2';

export default defineEventHandler(async (event) => {
  const db = useDb();
  const id = getRouterParam(event, 'id');
  const body = await readBody(event);

  try {
    // Check if account exists
    const [existing] = await db.query<RowDataPacket[]>(
      'SELECT coa_id FROM coa_accounts WHERE coa_id = ?',
      [id]
    );

    if (!existing.length) {
      throw createError({
        statusCode: 404,
        statusMessage: 'Account not found'
      });
    }

    // Calculate level from parent
    let coaLevel = 1;
    if (body.parent_coa_id) {
      const [parent] = await db.query<RowDataPacket[]>(
        'SELECT coa_level FROM coa_accounts WHERE coa_id = ?',
        [body.parent_coa_id]
      );
      const parentRow = parent[0];
      if (parentRow) {
        coaLevel = parentRow.coa_level + 1;
      }
    }

    // Auto Normal Balance
    let normalBalance = body.normal_balance;
    if (!normalBalance) {
      normalBalance = ['ASSET', 'EXPENSE'].includes(body.account_class) ? 'D' : 'K';
    }

    const sql = `
      UPDATE coa_accounts SET
        coa_code = ?,
        coa_name = ?,
        parent_coa_id = ?,
        coa_level = ?,
        account_class = ?,
        account_subclass = ?,
        normal_balance = ?,
        is_postable = ?,
        is_active = ?,
        cashflow_category = ?,
        coa_note = ?,
        updated_at = NOW()
      WHERE coa_id = ?
    `;

    const values = [
      body.coa_code,
      body.coa_name,
      body.parent_coa_id || null,
      coaLevel,
      body.account_class,
      body.account_subclass,
      normalBalance,
      body.is_postable ? 1 : 0,
      body.is_active ? 1 : 0,
      body.cashflow_category || null,
      body.coa_note || null,
      id
    ];

    await db.query<ResultSetHeader>(sql, values);

    return {
      success: true,
      message: 'Chart of Account updated successfully'
    };

  } catch (error) {
    if ((error as any).statusCode === 404) throw error;
    console.error('Update COA Error:', error);
    throw createError({
      statusCode: 500,
      statusMessage: (error as Error).message || 'Database Update Failed',
    });
  }
});
