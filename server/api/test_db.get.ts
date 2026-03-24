export default defineEventHandler(async (event) => {
  const db = useDb();
  try {
    const [rows] = await db.query('SELECT 1 as test');
    return { success: true, rows };
  } catch (error) {
    return { success: false, error: (error as any).message };
  }
});
