

import { RowDataPacket } from 'mysql2'
import { checkPeriodLock } from '~/server/utils/periodLock'

export default defineEventHandler(async (event) => {
  const db = useDb()
  const body = await readBody(event)

  // Validation
  if (!body.cash_coa_id || !body.lines || body.lines.length === 0) {
    throw createError({ statusCode: 400, statusMessage: 'Invalid input' })
  }

  // Check period lock
  await checkPeriodLock(db, body.date)

  const connection = await db.getConnection()
  await connection.beginTransaction()

  try {
    const isUpdate = !!body.cash_id
    let cashId = body.cash_id
    let transactionNumber = ''

    if (isUpdate) {
        // Double check old date if updating
        const [oldTxn] = await connection.query<RowDataPacket[]>('SELECT transaction_number, transaction_date FROM cash_transactions WHERE cash_id = ?', [cashId])
        if (oldTxn[0]) {
             await checkPeriodLock(db, oldTxn[0].transaction_date.toISOString().split('T')[0])
             transactionNumber = oldTxn[0].transaction_number
        }
    }
    const totalAmount = body.lines.reduce((sum: number, l: any) => sum + Number(l.amount), 0)

    if (isUpdate) {
      // === UPDATE MODE ===
      // 1. Update Header
      await connection.query(
        `UPDATE cash_transactions SET 
          transaction_date = ?, cash_account_id = ?, transaction_type = ?, 
          description = ?, total_amount = ?, status = ?
         WHERE cash_id = ?`,
        [ body.date, body.cash_coa_id, body.type, body.description, totalAmount, body.status || 'draft', cashId ]
      )

      // 2. Clear Old Details
      await connection.query('DELETE FROM cash_transaction_details WHERE cash_id = ?', [cashId])

    } else {
      // === CREATE MODE ===
      // 1. Generate Transaction Number
      const prefix = body.type === 'in' ? 'CI' : 'CO'
      const dateStr = body.date.replace(/-/g, '')
      const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0')
      transactionNumber = `${prefix}/${dateStr}/${random}`

      // 2. Insert Header
      const [headerResult] = await connection.query(
        `INSERT INTO cash_transactions (
          branch_id, transaction_number, transaction_date, cash_account_id, transaction_type, 
          description, total_amount, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)`,
        [
          body.branch_id || 1,
          transactionNumber,
          body.date,
          body.cash_coa_id,
          body.type,
          body.description,
          totalAmount,
          body.status || 'draft'
        ]
      )
      
      // @ts-ignore
      cashId = headerResult.insertId
    }

    // === COMMON: INSERT DETAILS ===
    // 3. Insert Details (For both Create & Update)
    const detailValues = body.lines.map((l: any) => [
      cashId,
      l.coa_id,
      l.description || '',
      l.amount
    ])

    if (detailValues.length > 0) {
      await connection.query(
        `INSERT INTO cash_transaction_details (cash_id, coa_id, description, amount) VALUES ?`,
        [detailValues]
      )
    }

    // === AUTOMATIC ACCOUNTING JOURNAL ===
    // 4. Auto Journaling logic if status is 'posted'
    
    // Always delete old journal entry first (in case it was posted and now updated/reverted)
    await connection.query('DELETE FROM journal_entries WHERE journal_number = ?', [transactionNumber])

    if (body.status === 'posted') {
      const isCashIn = body.type === 'in'
      
      const [jHeaderResult] = await connection.query(
        `INSERT INTO journal_entries (
          tenant_id, branch_id, source_module, journal_number, journal_date, 
          description, total_debit, total_credit, status, created_by
        ) VALUES (1, ?, 'CASH', ?, ?, ?, ?, ?, 'posted', 1)`,
        [
          body.branch_id || 1,
          transactionNumber,
          body.date,
          body.description || (isCashIn ? 'Penerimaan Kas/Bank' : 'Pengeluaran Kas/Bank'),
          totalAmount,
          totalAmount
        ]
      )
      
      // @ts-ignore
      const journalId = jHeaderResult.insertId
      let lineOrder = 1
      const jLines = []

      // Kas account (cash_coa_id)
      jLines.push([
        journalId,
        body.cash_coa_id,
        body.description || (isCashIn ? 'Penerimaan Kas/Bank' : 'Pengeluaran Kas/Bank'),
        isCashIn ? totalAmount : 0, // Cash IN -> Debit Kas, Cash OUT -> Kredit Kas
        isCashIn ? 0 : totalAmount,
        lineOrder++
      ])

      // Detail accounts (lawan)
      for (const line of body.lines) {
        jLines.push([
          journalId,
          line.coa_id,
          line.description || '',
          isCashIn ? 0 : Number(line.amount), // Cash IN -> Kredit Lawan (ex: Pendapatan), Cash OUT -> Debit Lawan (ex: Biaya)
          isCashIn ? Number(line.amount) : 0,
          lineOrder++
        ])
      }

      await connection.query(
        `INSERT INTO journal_entry_lines (journal_id, coa_id, description, debit, credit, line_order) VALUES ?`,
        [jLines]
      )
    }

    await connection.commit()
    return { 
      success: true, 
      message: isUpdate ? 'Cash transaction updated' : 'Cash transaction saved', 
      id: cashId 
    }

  } catch (error: any) {
    await connection.rollback()
    console.error('Save Cash Transaction Error:', error)
    throw createError({
      statusCode: 500,
      statusMessage: error.message || 'Failed to save transaction'
    })
  } finally {
    connection.release()
  }
})
