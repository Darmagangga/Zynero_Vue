import { RowDataPacket, ResultSetHeader } from 'mysql2';

export default defineEventHandler(async (event) => {
  const db = useDb();
  const body = await readBody(event);

  // Hardcode values for now (assuming session or fixed tenant)
  const tenantId = 1;
  const createdBy = 1;

  try {
    let coaLevel = 1;
    let normalBalance = body.normal_balance;

    // Logic: Calculate Level from Parent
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

    // Logic: Auto Normal Balance if not provided explicitly (though frontend should send it)
    if (!normalBalance) {
      if (['ASSET', 'EXPENSE'].includes(body.account_class)) {
        normalBalance = 'D';
      } else {
        normalBalance = 'K';
      }
    }

    const sql = `
      INSERT INTO coa_accounts (
        tenant_id, 
        coa_code, 
        coa_name, 
        parent_coa_id, 
        coa_level, 
        account_class, 
        account_subclass, 
        normal_balance, 
        is_postable, 
        is_active, 
        cashflow_category, 
        coa_note, 
        created_by
      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    `;

    const values = [
      tenantId,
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
      createdBy
    ];

    const [result] = await db.query<ResultSetHeader>(sql, values);

    return { 
      success: true, 
      message: 'Chart of Account created successfully', 
      id: result.insertId 
    };

  } catch (error) {
    console.error('Create COA Error:', error);
    throw createError({
      statusCode: 500,
      statusMessage: error.message || 'Database Insert Failed',
    });
  }
});
