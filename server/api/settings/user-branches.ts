
import { RowDataPacket } from 'mysql2'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const method = getMethod(event)
  const query = getQuery(event)

  try {
    // GET: List assigned branches for a specific user
    if (method === 'GET') {
      const userId = Number(query.user_id)
      if (!userId) throw createError({ statusCode: 400, statusMessage: 'User ID Required' })

      const [rows] = await db.query<RowDataPacket[]>('SELECT branch_id FROM user_branch_access WHERE user_id = ?', [userId])
      return rows.map(r => r.branch_id)
    }

    // POST: Save assigned branches
    if (method === 'POST') {
      const body = await readBody(event)
      const userId = Number(body.user_id)
      const branchIds = body.branch_ids // Array of numbers

      if (!userId) throw createError({ statusCode: 400, statusMessage: 'User ID Required' })
      if (!Array.isArray(branchIds)) throw createError({ statusCode: 400, statusMessage: 'Branch IDs must be an array' })

      // Transaction recommended but simple delete-insert works for settings
      await db.query('DELETE FROM user_branch_access WHERE user_id = ?', [userId])

      if (branchIds.length > 0) {
        const values = branchIds.map(bid => [userId, bid])
        await db.query('INSERT INTO user_branch_access (user_id, branch_id) VALUES ?', [values])
      }

      return { message: 'User branch access updated successfully' }
    }

  } catch (error: any) {
    throw createError({ statusCode: 500, statusMessage: error.message })
  }
})
