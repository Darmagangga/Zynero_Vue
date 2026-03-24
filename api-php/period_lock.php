<?php

/**
 * Checks if the accounting period for a given date is locked.
 * Returns an error string if locked, null/false if open.
 */
function checkPeriodLock($conn, $date): ?string
{
    if (!$date) return null;

    // Try by start_date / end_date range (accounting_periods table)
    $stmt = $conn->prepare("SELECT is_locked FROM accounting_periods WHERE start_date <= ? AND end_date >= ? LIMIT 1");
    $stmt->execute([$date, $date]);
    $isLocked = $stmt->fetchColumn();

    if ($isLocked == 1) {
        $period = date('M Y', strtotime($date));
        return "Transaksi ditolak. Periode akuntansi untuk bulan {$period} sudah ditutup (Locked).";
    }

    // Also check global lock_date from sys_settings
    $settingStmt = $conn->query("SELECT lock_date FROM sys_settings WHERE setting_id = 1 LIMIT 1");
    $lockDate = $settingStmt ? $settingStmt->fetchColumn() : null;

    if ($lockDate && $date <= $lockDate) {
        return "Transaksi ditolak. Tanggal {$date} berada dalam periode terkunci (sebelum {$lockDate}).";
    }

    return null;
}
