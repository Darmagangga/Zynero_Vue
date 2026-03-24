

import { RowDataPacket } from 'mysql2'
import { checkPeriodLock } from '~/server/utils/periodLock'


export default defineEventHandler(async (event) => {
  const db = useDb()
  const body = await readBody(event)
  const id = body.cash_id

  if (!id) {
    throw createError({ statusCode: 400, statusMessage: 'ID is required' })
  }

  const connection = await db.getConnection()
  await connection.beginTransaction()

  try {
     // Check period lock
    const [txn] = await connection.query<RowDataPacket[]>('SELECT transaction_date FROM cash_transactions WHERE cash_id = ?', [id])
    if (txn[0]) {
        await checkPeriodLock(db, txn[0].transaction_date.toISOString().split('T')[0])
    } else {
         throw createError({ statusCode: 404, statusMessage: 'Transaction not found' })
    }

    // 1. Check if exists
    const [rows] = await connection.query<RowDataPacket[]>(
      'SELECT cash_id FROM cash_transactions WHERE cash_id = ?', 
      [id]
    )
    if (rows.length === 0) {
      throw createError({ statusCode: 404, statusMessage: 'Transaction not found' })
    }

    // 2. Delete Details (Cascading usually handles this, but safer to be explicit)
    await connection.query('DELETE FROM cash_transaction_details WHERE cash_id = ?', [id])

    // 3. Delete Header
    await connection.query('DELETE FROM cash_transactions WHERE cash_id = ?', [id])

    // No Journal Delete needed (Auto-Posting disabled).
    
    await connection.commit()
    return { success: true, message: 'Transaction deleted successfully' }

  } catch (error: any) {
    await connection.rollback()
    console.error('Delete Cash Transaction Error:', error)
    throw createError({
      statusCode: 500,
      statusMessage: error.message || 'Failed to delete transaction'
    })
  } finally {
    connection.release()
  }
})
