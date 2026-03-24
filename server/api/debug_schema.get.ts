
export default defineEventHandler(async (event) => {
  const db = useDb()
  try {
    const [rows] = await db.query('DESCRIBE coa_accounts')
    return rows
  } catch (e: any) {
    return { error: e.message }
  }
})
