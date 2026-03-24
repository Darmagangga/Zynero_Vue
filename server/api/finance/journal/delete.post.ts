

import { RowDataPacket } from 'mysql2'
import { checkPeriodLock } from '~/server/utils/periodLock'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const body = await readBody(event)
  const id = body.journal_id

  if (!id) {
    throw createError({
      statusCode: 400,
      statusMessage: 'Journal ID is required'
    })
  }

  try {
    // Check period lock
    const [txn] = await db.query<RowDataPacket[]>('SELECT journal_date FROM journal_entries WHERE journal_id = ?', [id])
    if (txn[0]) {
        await checkPeriodLock(db, txn[0].journal_date.toISOString().split('T')[0])
    } else {
         throw createError({ statusCode: 404, statusMessage: 'Journal entry not found' })
    }

    // Delete Journal (Cascading delete should handle lines if Foreign Keys are set up correctly)
    // If not, we should delete lines first manually, but assuming FK ON DELETE CASCADE based on standard practice.
    // Checking sql: FOREIGN KEY (journal_id) REFERENCES journal_entries(journal_id) ON DELETE CASCADE
    // Yes, sql file shows ON DELETE CASCADE. So deleting parent is enough.

    const [result] = await db.query(
      'DELETE FROM journal_entries WHERE journal_id = ?',
      [id]
    )

    if ((result as any).affectedRows === 0) {
      throw createError({
        statusCode: 404,
        statusMessage: 'Journal entry not found'
      })
    }

    return {
      success: true,
      message: 'Journal entry deleted successfully'
    }

  } catch (error: any) {
    console.error('Delete Journal Error:', error)
    throw createError({
      statusCode: 500,
      statusMessage: error.message || 'Failed to delete journal'
    })
  }
})
