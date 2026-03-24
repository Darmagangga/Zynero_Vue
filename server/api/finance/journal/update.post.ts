
export default defineEventHandler(async (event) => {
  const db = useDb()
  const body = await readBody(event)

  if (!body.journal_id) {
    throw createError({ statusCode: 400, statusMessage: 'Journal ID is required' })
  }

  const connection = await db.getConnection()
  await connection.beginTransaction()

  try {
    // Check period lock for New Date
    await checkPeriodLock(db, body.journal_date)

    // Check period lock for Old Date (must query first)
    const [oldTxn] = await connection.query<RowDataPacket[]>('SELECT journal_date FROM journal_entries WHERE journal_id = ?', [body.journal_id])
    if (oldTxn[0]) {
        await checkPeriodLock(db, oldTxn[0].journal_date.toISOString().split('T')[0])
    }
    // 1. Update Header
    await connection.query(
      `UPDATE journal_entries 
       SET journal_date = ?, 
           description = ?, 
           status = ?, 
           updated_at = NOW() 
       WHERE journal_id = ?`,
      [
        body.journal_date,
        body.description,
        body.status,
        body.journal_id
      ]
    )

    // 2. Delete Old Lines (Replace strategy)
    await connection.query('DELETE FROM journal_entry_lines WHERE journal_id = ?', [body.journal_id])

    // 3. Insert New Lines
    const lineValues = body.lines.map((line: any, index: number) => [
      body.journal_id,
      line.coa_id,
      line.description || '',
      line.debit || 0,
      line.credit || 0,
      index + 1 // line_order
    ])

    if (lineValues.length > 0) {
      const sqlLines = `INSERT INTO journal_entry_lines (journal_id, coa_id, description, debit, credit, line_order) VALUES ?`
      await connection.query(sqlLines, [lineValues])
    }
    
    // 4. Update Totals in Header (Optional but good practice)
    const totalDebit = body.lines.reduce((sum: number, l: any) => sum + Number(l.debit), 0)
    const totalCredit = body.lines.reduce((sum: number, l: any) => sum + Number(l.credit), 0)
    
    await connection.query(
      'UPDATE journal_entries SET total_debit = ?, total_credit = ? WHERE journal_id = ?',
      [totalDebit, totalCredit, body.journal_id]
    )

    await connection.commit()

    return { success: true, message: 'Journal updated successfully' }

  } catch (error: any) {
    await connection.rollback()
    console.error('Update Journal Error:', error)
    throw createError({
      statusCode: 500,
      statusMessage: error.message || 'Failed to update journal'
    })
  } finally {
    connection.release()
  }
})
