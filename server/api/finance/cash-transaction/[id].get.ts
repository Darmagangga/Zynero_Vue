
import { RowDataPacket } from 'mysql2'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const id = getRouterParam(event, 'id')

  if (!id) {
    throw createError({ statusCode: 400, statusMessage: 'ID is required' })
  }

  try {
    // 1. Get Header
    const [headerRows] = await db.query<RowDataPacket[]>(
      `SELECT 
        cash_id, transaction_number, transaction_date, cash_account_id, 
        transaction_type, description, total_amount, status
       FROM cash_transactions 
       WHERE cash_id = ?`,
      [id]
    )
    
    const header = headerRows[0]
    if (!header) {
      throw createError({ statusCode: 404, statusMessage: 'Transaction not found' })
    }

    // 2. Get Details (Lines)
    const [lines] = await db.query<RowDataPacket[]>(
      `SELECT 
        detail_id, coa_id, description, amount
       FROM cash_transaction_details
       WHERE cash_id = ?
       ORDER BY detail_id ASC`,
      [id]
    )

    // Format Date for Frontend Input (YYYY-MM-DD)
    // Note: mysql2 usually returns Date object.
    const dateObj = new Date(header.transaction_date)
    // Adjust for timezone offset to prevent off-by-one day issues
    const year = dateObj.getFullYear()
    const month = String(dateObj.getMonth() + 1).padStart(2, '0')
    const day = String(dateObj.getDate()).padStart(2, '0')
    const formattedDate = `${year}-${month}-${day}` // Or use date-fns/moment if available

    return {
      ...header,
      transaction_date: formattedDate, // Override with string
      lines: lines.map((l: any) => ({
        ...l,
        _id: l.detail_id // Unique key for v-for
      }))
    }

  } catch (error: any) {
    console.error('Get Cash Transaction Error:', error)
    throw createError({
      statusCode: error.statusCode || 500,
      statusMessage: error.message
    })
  }
})
