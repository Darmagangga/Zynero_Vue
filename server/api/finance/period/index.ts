import { RowDataPacket, ResultSetHeader } from 'mysql2'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const method = getMethod(event)
  const tenantId = 1

  try {
    if (method === 'GET') {
      const connection = await db.getConnection()
      try {
          await connection.beginTransaction()

          // 1. Detect Active Months from Transactions
          const [activeMonths] = await connection.query<RowDataPacket[]>(`
            SELECT DISTINCT DATE_FORMAT(date, '%Y-%m-01') as month_start
            FROM (
                SELECT journal_date as date FROM journal_entries
                UNION ALL
                SELECT transaction_date as date FROM cash_transactions
                UNION ALL
                SELECT created_at as date FROM pos_orders
            ) combined
            WHERE date IS NOT NULL
          `)

          // 2. Sync with Periods Table
          for (const m of activeMonths) {
            const startDate = m.month_start
            const d = new Date(startDate)
            const endDate = new Date(d.getFullYear(), d.getMonth() + 1, 0).toISOString().split('T')[0] // Last day of month
            const monthName = d.toLocaleString('default', { month: 'short', year: 'numeric' })
            
            // Check existence
            const [exists] = await connection.query<RowDataPacket[]>(
                `SELECT period_id FROM accounting_periods WHERE start_date = ?`, 
                [startDate]
            )

            if (exists.length === 0) {
                await connection.query(
                    `INSERT INTO accounting_periods (tenant_id, period_name, start_date, end_date, is_locked, notes) 
                     VALUES (?, ?, ?, ?, 0, 'Auto-generated')`,
                    [tenantId, monthName, startDate, endDate]
                )
            }
          }

          await connection.commit()

          // 3. Return All Periods
          const [rows] = await connection.query<RowDataPacket[]>(
            'SELECT * FROM accounting_periods WHERE tenant_id = ? ORDER BY start_date DESC',
            [tenantId]
          )
          return rows

      } catch (err) {
          await connection.rollback()
          throw err
      } finally {
          connection.release()
      }
    }

    // Toggle Lock Status
    if (method === 'PUT') {
        const body = await readBody(event)
        const connection = await db.getConnection()
        try {
            await connection.beginTransaction()
            
            // Update Period Lock
            await connection.query(
                `UPDATE accounting_periods SET is_locked = ?, locked_at = CASE WHEN ? = 1 THEN NOW() ELSE NULL END 
                 WHERE period_id = ?`,
                [body.is_locked ? 1 : 0, body.is_locked ? 1 : 0, body.id]
            )

            // Update Global System Lock Date
            // Validasi: Lock Date adalah End Date dari periode "Tertua" yang masih Open? 
            // ATAU Lock Date adalah End Date dari periode "Terbaru" yang Locked?
            // Biasanya: Kita tidak boleh mengedit data SEBELUM Lock Date.
            // Jadi Lock Date = MAX(End Date) dari semua periode yang Status=LOCKED.
            
            const [latestLock] = await connection.query<RowDataPacket[]>(
                `SELECT MAX(end_date) as max FROM accounting_periods WHERE is_locked=1`
            )
            const newLockDate = latestLock[0]?.max || null
            
            await connection.query('UPDATE sys_settings SET lock_date = ? WHERE setting_id = 1', [newLockDate])
            
            await connection.commit()
            return { message: body.is_locked ? 'Period Locked' : 'Period Unlocked' }
        } catch (err) {
            await connection.rollback()
            throw err
        } finally {
            connection.release()
        }
    }
  } catch (error: any) {
    throw createError({ statusCode: 500, statusMessage: error.message })
  }
})
