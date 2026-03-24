import { RowDataPacket, ResultSetHeader } from 'mysql2';

export default defineEventHandler(async (event) => {
  const db = useDb();
  const body = await readBody(event);

  const tenantId = 1;
  const createdBy = 1;

  // Validate
  if (!body.journal_date) {
    throw createError({ statusCode: 400, statusMessage: 'Journal date is required' });
  }
  if (!body.lines || !Array.isArray(body.lines) || body.lines.length < 2) {
    throw createError({ statusCode: 400, statusMessage: 'At least 2 journal lines are required' });
  }

  // Check period lock
  await checkPeriodLock(db, body.journal_date)

  // Validate debit = credit
  const totalDebit = body.lines.reduce((sum: number, l: any) => sum + (Number(l.debit) || 0), 0);
  const totalCredit = body.lines.reduce((sum: number, l: any) => sum + (Number(l.credit) || 0), 0);
  
  if (Math.abs(totalDebit - totalCredit) > 0.01) {
    throw createError({ statusCode: 400, statusMessage: `Debit (${totalDebit}) and Credit (${totalCredit}) must be equal` });
  }

  const connection = await db.getConnection();
  
  try {
    await connection.beginTransaction();

    // Generate journal number
    const [lastJournal] = await connection.query<RowDataPacket[]>(
      "SELECT journal_number FROM journal_entries WHERE tenant_id = ? ORDER BY journal_id DESC LIMIT 1",
      [tenantId]
    );
    
    let nextNumber = 1;
    if (lastJournal.length > 0) {
      const lastNum = lastJournal[0].journal_number.replace('JE-', '');
      nextNumber = parseInt(lastNum) + 1;
    }
    const journalNumber = `JE-${String(nextNumber).padStart(5, '0')}`;

    // Insert header
    const [headerResult] = await connection.query<ResultSetHeader>(
      `INSERT INTO journal_entries (tenant_id, branch_id, journal_number, journal_date, description, total_debit, total_credit, status, created_by) 
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)`,
      [tenantId, body.branch_id || 1, journalNumber, body.journal_date, body.description || '', totalDebit, totalCredit, body.status || 'draft', createdBy]
    );

    const journalId = headerResult.insertId;

    // Insert lines
    for (let i = 0; i < body.lines.length; i++) {
      const line = body.lines[i];
      if (!line.coa_id) continue;
      
      await connection.query<ResultSetHeader>(
        `INSERT INTO journal_entry_lines (journal_id, coa_id, description, debit, credit, line_order) 
         VALUES (?, ?, ?, ?, ?, ?)`,
        [journalId, line.coa_id, line.description || '', Number(line.debit) || 0, Number(line.credit) || 0, i + 1]
      );
    }

    await connection.commit();

    return {
      success: true,
      message: 'Journal entry created successfully',
      id: journalId,
      journal_number: journalNumber
    };

  } catch (error) {
    await connection.rollback();
    console.error('Create Journal Error:', error);
    throw createError({
      statusCode: 500,
      statusMessage: (error as Error).message || 'Database Error'
    });
  } finally {
    connection.release();
  }
});
