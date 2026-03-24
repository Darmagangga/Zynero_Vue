/**
 * Date Helper Utilities
 * Provides timezone-safe date formatting functions
 */

/**
 * Converts a Date object to YYYY-MM-DD format using local timezone
 * Prevents timezone offset issues that occur with toISOString()
 * 
 * @param date - Date object to format
 * @returns String in YYYY-MM-DD format (e.g., "2026-02-15")
 */
export const toLocalDateString = (date: Date): string => {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

/**
 * Converts a Date object to YYYY-MM-DD HH:mm:ss format using local timezone
 * 
 * @param date - Date object to format
 * @returns String in YYYY-MM-DD HH:mm:ss format
 */
export const toLocalDateTimeString = (date: Date): string => {
  const dateStr = toLocalDateString(date)
  const hours = String(date.getHours()).padStart(2, '0')
  const minutes = String(date.getMinutes()).padStart(2, '0')
  const seconds = String(date.getSeconds()).padStart(2, '0')
  return `${dateStr} ${hours}:${minutes}:${seconds}`
}

/**
 * Gets today's date in YYYY-MM-DD format
 * 
 * @returns Today's date string
 */
export const getTodayString = (): string => {
  return toLocalDateString(new Date())
}

/**
 * Gets the first day of current month in YYYY-MM-DD format
 * 
 * @returns First day of month string
 */
export const getFirstDayOfMonth = (): string => {
  const now = new Date()
  const firstDay = new Date(now.getFullYear(), now.getMonth(), 1)
  return toLocalDateString(firstDay)
}

/**
 * Gets the last day of current month in YYYY-MM-DD format
 * 
 * @returns Last day of month string
 */
export const getLastDayOfMonth = (): string => {
  const now = new Date()
  const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0)
  return toLocalDateString(lastDay)
}

/**
 * Formats a date string for display (e.g., "15 Feb 2026")
 * 
 * @param dateStr - Date string in YYYY-MM-DD format
 * @param locale - Locale for formatting (default: 'id-ID')
 * @returns Formatted date string
 */
export const formatDateDisplay = (dateStr: string, locale: string = 'id-ID'): string => {
  if (!dateStr) return '-'
  const date = new Date(dateStr + 'T00:00:00') // Add time to prevent timezone shift
  return date.toLocaleDateString(locale, { day: 'numeric', month: 'short', year: 'numeric' })
}

/**
 * Formats currency value
 * 
 * @param value - Numeric value
 * @param currency - Currency code (default: 'IDR')
 * @returns Formatted currency string
 */
export const formatCurrency = (value: number, currency: string = 'IDR'): string => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: currency,
    minimumFractionDigits: 0,
    maximumFractionDigits: 0
  }).format(value)
}
