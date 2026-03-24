
import { defineEventHandler, getRouterParam } from 'h3'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const id = getRouterParam(event, 'id')
  
  if (!id) {
    throw createError({
      statusCode: 400,
      statusMessage: 'Journal ID is required'
    })
  }

  try {
    // 1. Get Journal Header using correct PK 'journal_id'
    const [rows] = await db.query(
      `SELECT *, DATE_FORMAT(journal_date, '%Y-%m-%d') as formatted_date FROM journal_entries WHERE journal_id = ?`,
      [id]
    )
    const journal: any = Array.isArray(rows) ? rows[0] : null

    if (journal && journal.formatted_date) {
      journal.journal_date = journal.formatted_date
    }

    if (!journal) {
      throw createError({
        statusCode: 404,
        statusMessage: 'Journal entry not found'
      })
    }

    // 2. Get Journal Lines from specific table 'journal_entry_lines'
    // Correct FK is 'journal_id'
    const [lines] = await db.query(
      `SELECT jl.*, ca.coa_code, ca.coa_name 
       FROM journal_entry_lines jl
       LEFT JOIN coa_accounts ca ON jl.coa_id = ca.coa_id
       WHERE jl.journal_id = ?
       ORDER BY jl.line_order ASC, jl.line_id ASC`,
      [id]
    )

    return {
      status: 'success',
      data: {
        ...journal,
        lines: lines || []
      }
    }

  } catch (error: any) {
    console.error('Fetch Journal Error:', error)
    throw createError({
      statusCode: 500,
      statusMessage: error.message || 'Internal Server Error'
    })
  }
})
