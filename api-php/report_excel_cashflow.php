<?php
// api-php/report_excel_cashflow.php
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=CashFlow_" . date('Ymd') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

require_once 'config.php';
require_once 'report_functions.php';

$startDate = $_GET['start']      ?? date('Y-m-01');
$endDate   = $_GET['end']        ?? date('Y-m-d');

// GET SETTINGS
$stmt = $conn->prepare("SELECT * FROM sys_settings WHERE setting_id = 1");
$stmt->execute();
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

$companyName = strtoupper($settings['company_name'] ?? 'BUMDESA PERTIWI JAGADHITA');
$village     = $settings['village'] ?? 'BABAHAN';
$district    = $settings['district'] ?? 'PENEBEL';
$regency     = $settings['regency'] ?? 'TABANAN';

// Logic to get Detailed Cash Flow
function getDetailedCashFlow($conn, $start, $end)
{
    // 1. Opening Balance (Saldo Awal)
    // Sum of all cash transactions before start date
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
        SELECT 
            d.amount, 
            c.transaction_type,
            a.coa_name,
            a.coa_code,
            a.account_subclass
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
        'Utang'            => 0,
        'Penjualan Tunai'  => 0,
        'Piutang'          => 0,
        'Tiket Masuk'      => 0,
        'Parkir'           => 0,
        'Sewa'             => 0,
        'Iuran Sampah'     => 0,
        'Jasa Pembayaran'  => 0,
        'Lain-Lain'        => 0
    ];

    $outflow = [
        'Pembelian Barang' => 0,
        'Pembelian Ternak' => 0,
        'Operasional BUMDesa' => [
            'Honor Direktur' => 0,
            'Honor Penasehat' => 0,
            'Honor Pengawas' => 0,
            'Honor Pegawai' => 0,
            'Transport' => 0,
            'Perbaikan' => 0,
            'Pemeliharaan' => 0,
            'Lainnya' => 0
        ],
        'Non Operasional' => 0,
        'Investasi' => 0,
        'Pembayaran Utang' => 0,
        'Hasil Usaha' => 0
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
        'opening_balance' => $openingBalance,
        'inflow'          => $inflow,
        'outflow'         => $outflow,
        'total_in'        => $totalIn,
        'total_out'       => $totalOut,
        'ending_balance'  => $openingBalance + $totalIn - $totalOut
    ];
}

$data = getDetailedCashFlow($conn, $startDate, $endDate);

function tgl_indo($date)
{
    if (!$date) return '-';
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $d = date('d', strtotime($date));
    $m = (int)date('m', strtotime($date));
    $y = date('Y', strtotime($date));
    return $d . ' ' . $bulan[$m] . ' ' . $y;
}

function formatIDR($val)
{
    if ($val == 0) return '0';
    return number_format((float)$val, 0, ',', '.');
}
?>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<style>
    body {
        font-family: Calibri, 'Segoe UI', sans-serif;
    }

    .header {
        text-align: center;
        font-weight: bold;
    }

    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
    }

    .font-bold {
        font-weight: bold;
    }

    .underline {
        text-decoration: underline;
    }

    .table-frame {
        border-collapse: collapse;
        border: 3px solid #000;
        width: 100%;
    }

    .table-frame th {
        border: 1px solid #000;
        border-bottom: 3px solid #000;
        height: 35px;
        background-color: #ffffff;
    }

    .table-frame td {
        border: 1px solid #000;
        vertical-align: top;
    }

    .data-table {
        border-collapse: collapse;
        width: 100%;
        border: none;
    }

    .data-table td {
        border: none !important;
        font-size: 10pt;
        padding: 4px;
    }

    .border-total {
        border: 1px solid #000 !important;
    }

    .pad-cell {
        border: none !important;
        width: 15px;
    }

    .col-margin {
        border: none !important;
        width: 40px;
    }
</style>

<table border="0">
    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="6" class="header" style="font-size: 14pt;"><?= $companyName ?></td>
    </tr>
    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="6" class="header" style="font-size: 12pt;">LAPORAN ARUS DANA (CASH FLOW)</td>
    </tr>
    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="6" class="header" style="font-size: 11pt;"><?= tgl_indo($startDate) ?> s/d <?= tgl_indo($endDate) ?></td>
    </tr>
    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="6">&nbsp;</td>
    </tr>

    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="6">
            <table class="table-frame">
                <thead>
                    <tr>
                        <th colspan="6">RINCIAN ARUS DANA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="6" style="padding:0;">
                            <table class="data-table">
                                <tr>
                                    <td colspan="6" style="border:none;">&nbsp;</td>
                                </tr>

                                <!-- A. SALDO AWAL -->
                                <tr>
                                    <td class="pad-cell">&nbsp;</td>
                                    <td width="30" class="text-center font-bold">A.</td>
                                    <td colspan="2" class="font-bold">SALDO KAS AWAL</td>
                                    <td width="150" class="text-right font-bold"><?= formatIDR($data['opening_balance']) ?></td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td colspan="6">&nbsp;</td>
                                </tr>

                                <!-- B. PENERIMAAN -->
                                <tr>
                                    <td class="pad-cell">&nbsp;</td>
                                    <td class="text-center font-bold">B.</td>
                                    <td colspan="2" class="font-bold">PENERIMAAN</td>
                                    <td>&nbsp;</td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <?php $i = 1;
                                foreach ($data['inflow'] as $label => $val): ?>
                                    <tr>
                                        <td class="pad-cell">&nbsp;</td>
                                        <td style="border-right:1px solid #000;">&nbsp;</td>
                                        <td colspan="2" style="border-right:1px solid #000;"><?= $i++ ?>. <?= $label ?></td>
                                        <td class="text-right" style="border-right:1px solid #000;"><?= formatIDR($val) ?></td>
                                        <td>&nbsp;</td>
                                        <td class="pad-cell">&nbsp;</td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="font-bold">
                                    <td class="pad-cell">&nbsp;</td>
                                    <td class="border-total">&nbsp;</td>
                                    <td class="text-center border-total">TOTAL PENERIMAAN</td>
                                    <td class="border-total">&nbsp;</td>
                                    <td class="text-right border-total"><?= formatIDR($data['total_in']) ?></td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td colspan="6">&nbsp;</td>
                                </tr>

                                <!-- C. PENGELUARAN -->
                                <tr>
                                    <td class="pad-cell">&nbsp;</td>
                                    <td class="text-center font-bold">C.</td>
                                    <td colspan="2" class="font-bold">PENGELUARAN</td>
                                    <td>&nbsp;</td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td class="pad-cell">&nbsp;</td>
                                    <td style="border-right:1px solid #000;">&nbsp;</td>
                                    <td colspan="2" style="border-right:1px solid #000;">1. Pembelian Barang Dagangan</td>
                                    <td class="text-right" style="border-right:1px solid #000;"><?= formatIDR($data['outflow']['Pembelian Barang']) ?></td>
                                    <td>&nbsp;</td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td class="pad-cell">&nbsp;</td>
                                    <td style="border-right:1px solid #000;">&nbsp;</td>
                                    <td colspan="2" style="border-right:1px solid #000;">2. Pembelian Ternak</td>
                                    <td class="text-right" style="border-right:1px solid #000;"><?= formatIDR($data['outflow']['Pembelian Ternak']) ?></td>
                                    <td>&nbsp;</td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td class="pad-cell">&nbsp;</td>
                                    <td style="border-right:1px solid #000;">&nbsp;</td>
                                    <td colspan="2" class="font-bold underline" style="border-right:1px solid #000;">3. Biaya Operasional BUMDesa</td>
                                    <td style="border-right:1px solid #000;">&nbsp;</td>
                                    <td>&nbsp;</td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <?php $sub = 'a';
                                foreach ($data['outflow']['Operasional BUMDesa'] as $label => $val): ?>
                                    <tr>
                                        <td class="pad-cell">&nbsp;</td>
                                        <td style="border-right:1px solid #000;">&nbsp;</td>
                                        <td colspan="2" style="padding-left: 20px; border-right:1px solid #000;"><?= $sub++ ?>. <?= $label ?></td>
                                        <td class="text-right" style="border-right:1px solid #000;"><?= formatIDR($val) ?></td>
                                        <td>&nbsp;</td>
                                        <td class="pad-cell">&nbsp;</td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr>
                                    <td class="pad-cell">&nbsp;</td>
                                    <td style="border-right:1px solid #000;">&nbsp;</td>
                                    <td colspan="2" style="border-right:1px solid #000;">4. Biaya Non Operasional</td>
                                    <td class="text-right" style="border-right:1px solid #000;"><?= formatIDR($data['outflow']['Non Operasional']) ?></td>
                                    <td>&nbsp;</td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td class="pad-cell">&nbsp;</td>
                                    <td style="border-right:1px solid #000;">&nbsp;</td>
                                    <td colspan="2" style="border-right:1px solid #000;">6. Pengeluaran Investasi</td>
                                    <td class="text-right" style="border-right:1px solid #000;"><?= formatIDR($data['outflow']['Investasi']) ?></td>
                                    <td>&nbsp;</td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td class="pad-cell">&nbsp;</td>
                                    <td style="border-right:1px solid #000;">&nbsp;</td>
                                    <td colspan="2" style="border-right:1px solid #000;">7. Pembayaran Utang</td>
                                    <td class="text-right" style="border-right:1px solid #000;"><?= formatIDR($data['outflow']['Pembayaran Utang']) ?></td>
                                    <td>&nbsp;</td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <tr class="font-bold">
                                    <td class="pad-cell">&nbsp;</td>
                                    <td class="border-total">&nbsp;</td>
                                    <td class="text-center border-total">TOTAL PENGELUARAN</td>
                                    <td class="border-total">&nbsp;</td>
                                    <td class="text-right border-total"><?= formatIDR($data['total_out']) ?></td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr style="background-color: #eeeeee; font-weight: bold;">
                        <td colspan="6" style="border-top:3px solid #000;">
                            <table width="100%" border="0" style="border-collapse: collapse;">
                                <tr>
                                    <td width="15" style="border:none;">&nbsp;</td>
                                    <td class="text-center" height="35" style="border:none;">SALDO KAS AKHIR</td>
                                    <td class="text-right" style="border:none; font-size: 14pt;"><?= formatIDR($data['ending_balance']) ?></td>
                                    <td width="15" style="border:none;">&nbsp;</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
        </td>
    </tr>

    <tr>
        <td colspan="9">&nbsp;</td>
    </tr>
    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="3" class="text-center">
            <br>Disetujui Oleh,<br><br><br><br><br>
            <u><b>I Nyoman Wiryadana</b></u><br>
            Direktur Bumdesa
        </td>
        <td colspan="4" class="text-center">
            <br><?= $village ?>, <?= tgl_indo($endDate) ?><br>
            Dibuat Oleh,<br><br><br><br><br>
            <u><b>I Nyoman Darmayasa</b></u><br>
            Bendahara Bumdesa
        </td>
    </tr>
    <tr>
        <td colspan="9">&nbsp;</td>
    </tr>
    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="3" class="text-center">
            Diketahui Oleh,<br><br><br><br><br>
            <u><b>I Made Sukapariana, SE</b></u><br>
            Penasehat Bumdesa
        </td>
        <td colspan="4" class="text-center">
            Diperiksa Oleh,<br><br><br><br><br>
            <u><b>I Ketut Budayasa</b></u><br>
            Pengawas Bumdesa
        </td>
    </tr>
</table>
