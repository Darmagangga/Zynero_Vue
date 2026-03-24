import { createError } from 'h3'
import { RowDataPacket } from 'mysql2'

export const checkPeriodLock = async (db: any, date: string) => {
    // 1. Get Global Lock Date
    const [settings] = await db.query('SELECT lock_date FROM sys_settings WHERE setting_id = 1') as [RowDataPacket[], any]
    
    // Safety check if row exists
    if (!settings || settings.length === 0 || !settings[0]) return

    const lockDateVal = settings[0].lock_date

    // 2. Validate
    if (lockDateVal) {
        const txnDate = new Date(date)
        const locked = new Date(lockDateVal)
        
        // Normalize time component to avoid timezone issues (compare dates only)
        txnDate.setHours(0,0,0,0)
        locked.setHours(0,0,0,0)

        // If txnDate is ON or BEFORE lockDate, Block it.
        // E.g. Lock=31 Jan. Txn=20 Jan -> Blocked. Txn=1 Feb -> Allowed.
        if (txnDate <= locked) {
            throw createError({
                statusCode: 403,
                statusMessage: `Accounting period is closed. Date ${date} is on or before lock date ${locked.toISOString().split('T')[0]}.`
            })
        }
    }
}
