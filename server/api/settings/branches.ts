
import { RowDataPacket, ResultSetHeader } from 'mysql2'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const method = getMethod(event)

  try {
    // LIST BRANCHES
    if (method === 'GET') {
      const query = getQuery(event)
      const userId = Number(query.user_id)

      if (userId) {
        // 1. Get User Info (Primary Branch & Access All)
        const [users] = await db.query<RowDataPacket[]>('SELECT branch_id, access_all_branches FROM users WHERE user_id = ?', [userId])
        
        if (users.length > 0) {
            const user = users[0]
            
            // 2. If Access All, return all active
            if (user.access_all_branches) {
                const [rows] = await db.query<RowDataPacket[]>('SELECT * FROM branches WHERE is_active = 1 ORDER BY branch_name')
                return rows
            }

            // 3. If Restricted, return Primary + Assigned
            const [rows] = await db.query<RowDataPacket[]>(`
                SELECT * FROM branches 
                WHERE is_active = 1 
                AND (
                    branch_id = ? 
                    OR branch_id IN (SELECT branch_id FROM user_branch_access WHERE user_id = ?)
                )
                ORDER BY branch_name
            `, [user.branch_id, userId])
            return rows
        }
      }

      // Default (Fallback): Return all active branches (e.g., for dropdowns where auth is handled elsewhere or if no user_id passed)
      // Or we can return all if no user_id is passed, mimicking previous behavior but filtered by is_active
      const [rows] = await db.query<RowDataPacket[]>('SELECT * FROM branches WHERE is_active = 1 ORDER BY branch_name')
      return rows
    }

    // CREATE BRANCH
    if (method === 'POST') {
      const body = await readBody(event)
      if (!body.branch_code || !body.branch_name) {
        throw createError({ statusCode: 400, statusMessage: 'Missing fields' })
      }

      await db.query(
        'INSERT INTO branches (branch_code, branch_name, address, phone, is_active) VALUES (?, ?, ?, ?, ?)',
        [body.branch_code, body.branch_name, body.address, body.phone, body.is_active ? 1 : 0]
      )

      return { message: 'Branch created' }
    }

    // UPDATE BRANCH
    if (method === 'PUT') {
      const body = await readBody(event)
      if (!body.branch_id) throw createError({ statusCode: 400, statusMessage: 'ID required' })

      await db.query(
        'UPDATE branches SET branch_code=?, branch_name=?, address=?, phone=?, is_active=? WHERE branch_id=?',
        [body.branch_code, body.branch_name, body.address, body.phone, body.is_active ? 1 : 0, body.branch_id]
      )

      return { message: 'Branch updated' }
    }

    // DELETE BRANCH (Soft Delete optional, for now hard delete but check constraints)
    // Or better: Just deactivate. Let's provide DELETE endpoint but warn user.
    if (method === 'DELETE') {
        const query = getQuery(event)
        const id = Number(query.id)
        if (!id) throw createError({ statusCode: 400, statusMessage: 'ID required' })
        
        // Check usage
        const [usage] = await db.query<RowDataPacket[]>('SELECT COUNT(*) as cnt FROM users WHERE branch_id = ?', [id])
        if (usage[0].cnt > 0) throw createError({ statusCode: 400, statusMessage: 'Cannot delete: Branch is assigned to users.' })

        await db.query('DELETE FROM branches WHERE branch_id = ?', [id])
        return { message: 'Branch deleted' }
    }

  } catch (error: any) {
    if (error.code === 'ER_DUP_ENTRY') {
        throw createError({ statusCode: 400, statusMessage: 'Branch Code already exists' })
    }
    throw createError({ statusCode: 500, statusMessage: error.message })
  }
})
