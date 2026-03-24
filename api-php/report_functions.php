<?php
// api-php/report_functions.php
require_once 'config.php';

function getBalanceMap($conn, $start, $end, $account_classes): array
{
    $placeholders = implode(',', array_fill(0, count($account_classes), '?'));
    $sql = "
      SELECT unified.coa_id,
             SUM(unified.credit) - SUM(unified.debit) as net_activity_credit
      FROM (
        -- A. Journal Lines (includes POS and Cash transactions)
        SELECT l.coa_id, l.debit, l.credit
        FROM journal_entry_lines l
        JOIN journal_entries j ON l.journal_id = j.journal_id
        WHERE j.journal_date BETWEEN ? AND ? AND j.status = 'posted'
      ) as unified
      JOIN coa_accounts a ON unified.coa_id = a.coa_id
      WHERE a.account_class IN ($placeholders)
      GROUP BY unified.coa_id
    ";
    $params = [$start, $end, ...$account_classes];
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAccounts($conn, array $classes): array
{
    $placeholders = implode(',', array_fill(0, count($classes), '?'));
    $stmt = $conn->prepare("SELECT coa_id, coa_code, coa_name, account_class, account_subclass FROM coa_accounts WHERE account_class IN ($placeholders) ORDER BY coa_code ASC");
    $stmt->execute($classes);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function processProfitLoss($conn, $start, $end): array
{
    $accounts = getAccounts($conn, ['REVENUE', 'EXPENSE']);
    $balances = getBalanceMap($conn, $start, $end, ['REVENUE', 'EXPENSE']);
    $map = array_column($balances, 'net_activity_credit', 'coa_id');

    $revenue = [];
    $expense = [];
    $totalRev = 0;
    $totalExp = 0;

    foreach ($accounts as $acc) {
        $amount = (float)($map[$acc['coa_id']] ?? 0);
        if ($acc['account_class'] === 'EXPENSE') $amount = -$amount;
        // Fix for negative zero (-0)
        if ($amount == 0) $amount = 0;
        // if ($amount == 0) continue; // Show even if zero as per user request


        $item = array_merge($acc, ['amount' => $amount]);
        if ($acc['account_class'] === 'REVENUE') {
            $revenue[] = $item;
            $totalRev += $amount;
        } else {
            $expense[] = $item;
            $totalExp += $amount;
        }
    }

    return [
        'period'        => ['start' => $start, 'end' => $end],
        'revenue'       => $revenue,
        'expense'       => $expense,
        'total_revenue' => $totalRev,
        'total_expense' => $totalExp,
        'net_profit'    => $totalRev - $totalExp,
    ];
}

function processBalanceSheet($conn, $endDate): array
{
    $accounts = getAccounts($conn, ['ASSET', 'LIABILITY', 'EQUITY']);
    $balances = getBalanceMap($conn, '2000-01-01', $endDate, ['ASSET', 'LIABILITY', 'EQUITY']);
    $map = array_column($balances, 'net_activity_credit', 'coa_id');

    // Current earnings = net profit all time up to endDate
    $plData = processProfitLoss($conn, '2000-01-01', $endDate);
    $currentEarnings = $plData['net_profit'];

    $assets = [];
    $liabilities = [];
    $equity = [];
    $totalAssets = 0;
    $totalLiab = 0;
    $totalEquity = 0;

    foreach ($accounts as $acc) {
        $creditBal = (float)($map[$acc['coa_id']] ?? 0);

        // Special case: If this is the specific "Laba Tahun Berjalan" account (3.2.02.01 / ID 43),
        // we'll add the calculated current earnings to whatever is already there.
        if ($acc['coa_code'] === '3.2.02.01' || $acc['coa_id'] == 43) {
            $creditBal += $currentEarnings;
            // Mark that we've already accounted for current earnings
            $currentEarnings = 0;
        }

        if ($acc['account_class'] === 'ASSET') {
            $amount = -$creditBal;
            if ($amount == 0) $amount = 0; // Fix negative zero
            // if ($amount == 0) continue;
            $assets[] = array_merge($acc, ['amount' => $amount]);
            $totalAssets += $amount;
        } else {
            $amount = $creditBal;
            if ($amount == 0) $amount = 0; // Fix negative zero
            // if ($amount == 0) continue;
            $item = array_merge($acc, ['amount' => $amount]);
            if ($acc['account_class'] === 'LIABILITY') {
                $liabilities[] = $item;
                $totalLiab += $amount;
            } else {
                $equity[]      = $item;
                $totalEquity += $amount;
            }
        }
    }

    if ($currentEarnings != 0) {
        $equity[] = [
            'coa_id' => null,
            'coa_code' => '',
            'coa_name' => 'Current Earnings (Laba Tahun Berjalan)',
            'account_class' => 'EQUITY',
            'account_subclass' => 'EQUITY',
            'amount' => $currentEarnings
        ];
        $totalEquity += $currentEarnings;
    }

    return [
        'as_of'            => $endDate,
        'assets'           => $assets,
        'liabilities'      => $liabilities,
        'equity'           => $equity,
        'total_assets'     => $totalAssets,
        'total_liabilities' => $totalLiab,
        'total_equity'     => $totalEquity,
        'is_balanced'      => abs($totalAssets - ($totalLiab + $totalEquity)) < 0.01,
    ];
}

function processCashFlow($conn, $start, $end): array
{
    // 1. Opening Balance (Saldo Awal)
    $opStmt = $conn->prepare("
        SELECT 
            SUM(CASE WHEN transaction_type = 'in' THEN total_amount ELSE 0 END) - 
            SUM(CASE WHEN transaction_type = 'out' THEN total_amount ELSE 0 END) as balance
        FROM cash_transactions 
        WHERE transaction_date < ? AND status = 'posted'
    ");
    $opStmt->execute([$start]);
    $openingBalance = (float)($opStmt->fetchColumn() ?: 0);

    // Also include POS cash movement before start date.
    $opPosStmt = $conn->prepare("
        SELECT 
            SUM(CASE WHEN transaction_type = 'in' THEN total_amount ELSE 0 END) -
            SUM(CASE WHEN transaction_type = 'out' THEN total_amount ELSE 0 END)
        FROM pos_orders 
        WHERE DATE(created_at) < ? AND status <> 'void'
    ");
    $opPosStmt->execute([$start]);
    $openingBalance += (float)($opPosStmt->fetchColumn() ?: 0);

    // 2. Fetch all cash transaction lines in period
    $stmt = $conn->prepare("
        SELECT d.amount, c.transaction_type, a.coa_name
        FROM cash_transaction_details d
        JOIN cash_transactions c ON d.cash_id = c.cash_id
        JOIN coa_accounts a ON d.coa_id = a.coa_id
        WHERE c.transaction_date BETWEEN ? AND ? AND c.status = 'posted'
    ");
    $stmt->execute([$start, $end]);
    $cashRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Fetch POS lines in period so inflow/outflow can follow actual item COA names
    $posStmt = $conn->prepare("
        SELECT oi.subtotal as amount, p.transaction_type, a.coa_name
        FROM pos_order_items oi
        JOIN pos_orders p ON oi.order_id = p.id
        LEFT JOIN coa_accounts a ON oi.coa_id = a.coa_id
        WHERE DATE(p.created_at) BETWEEN ? AND ? AND p.status <> 'void'
    ");
    $posStmt->execute([$start, $end]);
    $posRows = $posStmt->fetchAll(PDO::FETCH_ASSOC);

    // Merge and Categorize
    $allRows = array_merge($cashRows, $posRows);

    $inflow = [
        'Penyertaan Modal' => 0,
        'Utang' => 0,
        'Penjualan Tunai' => 0,
        'Piutang' => 0,
        'Tiket Masuk' => 0,
        'Parkir' => 0,
        'Sewa' => 0,
        'Iuran Sampah' => 0,
        'Jasa Pembayaran' => 0,
        'Lain-Lain' => 0
    ];

    $outflow = [
        'Pembelian Barang' => 0,
        'Pembelian Ternak' => 0,
        'Non Operasional' => 0,
        'Investasi' => 0,
        'Pembayaran Utang' => 0,
        'Hasil Usaha' => 0,
        'Operasional BUMDesa' => [
            'Honor Direktur' => 0,
            'Honor Penasehat' => 0,
            'Honor Pengawas' => 0,
            'Honor Pegawai' => 0,
            'Transport' => 0,
            'Perbaikan' => 0,
            'Pemeliharaan' => 0,
            'Lainnya' => 0
        ]
    ];

    foreach ($allRows as $r) {
        $amt = (float)$r['amount'];
        $type = $r['transaction_type'];
        $name = strtolower((string)($r['coa_name'] ?? ''));

        if ($type === 'in') {
            if (strpos($name, 'modal') !== false) $inflow['Penyertaan Modal'] += $amt;
            elseif (strpos($name, 'utang') !== false || strpos($name, 'pinjaman') !== false) $inflow['Utang'] += $amt;
            elseif (strpos($name, 'tiket') !== false) $inflow['Tiket Masuk'] += $amt;
            elseif (strpos($name, 'parkir') !== false) $inflow['Parkir'] += $amt;
            elseif (strpos($name, 'sewa') !== false) $inflow['Sewa'] += $amt;
            elseif (strpos($name, 'piutang') !== false) $inflow['Piutang'] += $amt;
            elseif (strpos($name, 'sampah') !== false) $inflow['Iuran Sampah'] += $amt;
            elseif (strpos($name, 'jasa pembayaran') !== false || strpos($name, 'payment point') !== false || strpos($name, 'ppob') !== false) $inflow['Jasa Pembayaran'] += $amt;
            elseif (strpos($name, 'penjualan') !== false) $inflow['Penjualan Tunai'] += $amt;
            else $inflow['Lain-Lain'] += $amt;
        } else {
            if (strpos($name, 'ternak') !== false) $outflow['Pembelian Ternak'] += $amt;
            elseif (strpos($name, 'barang dagang') !== false) $outflow['Pembelian Barang'] += $amt;
            elseif (strpos($name, 'investasi') !== false || strpos($name, 'inventaris') !== false) $outflow['Investasi'] += $amt;
            elseif (strpos($name, 'utang') !== false || strpos($name, 'pinjaman') !== false) $outflow['Pembayaran Utang'] += $amt;
            elseif (strpos($name, 'hasil usaha') !== false || strpos($name, 'shu') !== false) $outflow['Hasil Usaha'] += $amt;
            elseif (strpos($name, 'non operasional') !== false) $outflow['Non Operasional'] += $amt;
            elseif (strpos($name, 'direktur') !== false) $outflow['Operasional BUMDesa']['Honor Direktur'] += $amt;
            elseif (strpos($name, 'penasehat') !== false) $outflow['Operasional BUMDesa']['Honor Penasehat'] += $amt;
            elseif (strpos($name, 'pengawas') !== false) $outflow['Operasional BUMDesa']['Honor Pengawas'] += $amt;
            elseif (strpos($name, 'pegawai') !== false) $outflow['Operasional BUMDesa']['Honor Pegawai'] += $amt;
            elseif (strpos($name, 'transport') !== false) $outflow['Operasional BUMDesa']['Transport'] += $amt;
            elseif (strpos($name, 'perbaikan') !== false) $outflow['Operasional BUMDesa']['Perbaikan'] += $amt;
            elseif (strpos($name, 'pemeliharaan') !== false) $outflow['Operasional BUMDesa']['Pemeliharaan'] += $amt;
            else $outflow['Operasional BUMDesa']['Lainnya'] += $amt;
        }
    }

    $totalIn = array_sum($inflow);
    $totalOut = $outflow['Pembelian Barang'] + $outflow['Pembelian Ternak'] + array_sum($outflow['Operasional BUMDesa']) + $outflow['Non Operasional'] + $outflow['Investasi'] + $outflow['Pembayaran Utang'] + $outflow['Hasil Usaha'];

    return [
        'period'    => ['start' => $start, 'end' => $end],
        'opening_balance' => $openingBalance,
        'inflow'          => $inflow,
        'outflow'         => $outflow,
        'total_in'        => $totalIn,
        'total_out'       => $totalOut,
        'ending_balance'  => $openingBalance + $totalIn - $totalOut
    ];
}
