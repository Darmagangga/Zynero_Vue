<?php
// api-php/report.php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

require_once 'config.php';
require_once 'report_functions.php';
require_once '../vendor/autoload.php';

class FinanceReportPdf extends TCPDF
{
    public string $footerLabel = '';

    public function Footer()
    {
        $this->SetY(-11);
        $this->SetFont('helvetica', '', 8);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(0, 0, '', 'T', 1, 'C');
        $this->Ln(1.5);
        $footerText = trim($this->footerLabel) !== '' ? $this->footerLabel . ' | ' : '';
        $footerText .= 'Halaman ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages();
        $this->Cell(0, 4, $footerText, 0, 0, 'R');
    }
}

// 1. SETTINGS & PARAMS
$type       = $_GET['type']  ?? 'pl';
$startDate  = $_GET['start'] ?? date('Y-01-01');
$endDate    = $_GET['end']   ?? date('Y-m-d');

$stmt = $conn->prepare("SELECT * FROM sys_settings WHERE setting_id = 1");
$stmt->execute();
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

$companyName = strtoupper($settings['company_name'] ?? 'BUMDESA PERTIWI JAGADHITA');
$village     = $settings['village']  ?? '-';
$district    = $settings['district'] ?? '-';
$regency     = $settings['regency']  ?? '-';
$logoFile    = $settings['company_logo'] ?? '';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($value)
{
    return number_format((float) $value, 0, ',', '.');
}

function docNameByType($type)
{
    if ($type === 'pl') return 'Laba Rugi';
    if ($type === 'bs') return 'Neraca';
    if ($type === 'cf') return 'Arus Kas';
    return 'Laporan Keuangan';
}

function renderGridTable($title, $rows, $totalLabel = '', $totalValue = null)
{
    $html = '
    <table class="report-table" cellpadding="0" cellspacing="0">
        <tr>
            <td class="section-row" colspan="2">' . e($title) . '</td>
        </tr>
        <tr>
            <td class="column-head text-left">KETERANGAN</td>
            <td class="column-head amount">JUMLAH</td>
        </tr>';

    if (empty($rows)) {
        $html .= '
        <tr>
            <td class="empty-row" colspan="2">Tidak ada data</td>
        </tr>';
    } else {
        foreach ($rows as $row) {
            $html .= '
            <tr>
                <td class="cell text-left">' . e($row['label']) . '</td>
                <td class="cell amount">' . money($row['amount']) . '</td>
            </tr>';
        }
    }

    if ($totalLabel !== '' && $totalValue !== null) {
        $html .= '
        <tr>
            <td class="total-label">' . e($totalLabel) . '</td>
            <td class="total-value amount">' . money($totalValue) . '</td>
        </tr>';
    }

    $html .= '</table>';

    return $html;
}

function renderInfoCard($label, $value)
{
    return '
    <table class="info-card" cellpadding="0" cellspacing="0">
        <tr>
            <td class="info-label">' . e($label) . '</td>
            <td class="info-value">' . e($value) . '</td>
        </tr>
    </table>';
}

// 2. DATA PROCESSING
$data = [];
if ($type === 'pl') {
    $data = processProfitLoss($conn, $startDate, $endDate);
} elseif ($type === 'bs') {
    $data = processBalanceSheet($conn, $endDate);
} elseif ($type === 'cf') {
    $data = processCashFlow($conn, $startDate, $endDate);
}

// 3. PDF CONFIG
$pdf = new FinanceReportPdf(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Zynero');
$pdf->SetTitle('Laporan Keuangan');
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(true);
$pdf->SetMargins(12, 10, 12);
$pdf->SetAutoPageBreak(true, 12);
$pdf->AddPage();

// 5. REPORT TITLE
$reportTitle = 'LAPORAN KEUANGAN';
if ($type === 'pl') $reportTitle = 'LAPORAN LABA RUGI';
elseif ($type === 'bs') $reportTitle = 'LAPORAN NERACA (POSISI KEUANGAN)';
elseif ($type === 'cf') $reportTitle = 'LAPORAN ARUS KAS';

$periodLabel = $type === 'bs'
    ? 'Per Tanggal: ' . date('d F Y', strtotime($endDate))
    : 'Periode: ' . date('d F Y', strtotime($startDate)) . ' - ' . date('d F Y', strtotime($endDate));

$documentCode = strtoupper(str_replace(' ', '-', docNameByType($type))) . '-' . date('YmdHis');
$generatedAt = date('d M Y H:i');
$companyLine = trim(implode(', ', array_filter([$village, $district, $regency], fn($part) => $part && $part !== '-')));
$logoPath = '';

if (!empty($logoFile)) {
    // Check both local development path (public/uploads) and production path (uploads)
    $localCandidate = realpath(__DIR__ . '/../public/uploads/logo/' . $logoFile);
    $prodCandidate = realpath(__DIR__ . '/../uploads/logo/' . $logoFile);

    if ($localCandidate && is_file($localCandidate)) {
        $logoPath = $localCandidate;
    } elseif ($prodCandidate && is_file($prodCandidate)) {
        $logoPath = $prodCandidate;
    }
}

$pdf->footerLabel = 'Dicetak ' . $generatedAt;

if ($logoPath !== '') {
    $pdf->Image($logoPath, 12, 10, 18, 18, '', '', '', false, 300, '', false, false, 0, false, false, false);
}

$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 6, $companyName, 0, 1, 'C');
$pdf->SetFont('helvetica', '', 9);
if ($companyLine !== '') {
    $pdf->Cell(0, 4.5, $companyLine, 0, 1, 'C');
}
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 6, $reportTitle, 0, 1, 'C');
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(0, 4.5, $periodLabel, 0, 1, 'C');
$pdf->Ln(1);
$pdf->SetDrawColor(148, 163, 184);
$pdf->Line(12, $pdf->GetY(), 198, $pdf->GetY());
$pdf->Ln(3.5);

// 6. CONTENT HTML
$style = '
<style>
    body { font-family: helvetica; font-size: 9pt; color: #111827; }
    table { width: 100%; border-collapse: collapse; }
    .header-meta { margin-bottom: 12px; }
    .header-meta td { vertical-align: top; }
    .brand-box {
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        padding: 14px 16px;
    }
    .doc-box {
        border: 1px solid #cbd5e1;
        padding: 0;
    }
    .doc-box td {
        border: 1px solid #cbd5e1;
        padding: 7px 10px;
        font-size: 8.5pt;
    }
    .doc-label {
        width: 28%;
        background-color: #f8fafc;
        color: #475569;
        font-weight: bold;
    }
    .doc-value {
        width: 72%;
        color: #0f172a;
    }
    .info-card {
        margin-bottom: 10px;
    }
    .info-label, .info-value {
        border: 1px solid #94a3b8;
        padding: 8px 10px;
        font-size: 8.5pt;
    }
    .info-label {
        width: 65%;
        background-color: #f8fafc;
        font-weight: bold;
    }
    .info-value {
        width: 35%;
        text-align: right;
        font-weight: bold;
        background-color: #eff6ff;
    }
    .report-table { margin-bottom: 18px; }
    .section-row {
        background-color: #e2e8f0;
        border: 1px solid #64748b;
        font-weight: bold;
        padding: 8px 10px;
        text-transform: uppercase;
    }
    .column-head {
        background-color: #e2e8f0;
        border: 1px solid #94a3b8;
        font-weight: bold;
        padding: 7px 10px;
        font-size: 8.5pt;
    }
    .cell {
        border: 1px solid #cbd5e1;
        padding: 7px 10px;
        font-size: 8.5pt;
    }
    .text-left { text-align: left; }
    .amount { text-align: right; }
    .empty-row {
        border: 1px solid #cbd5e1;
        color: #64748b;
        font-style: italic;
        padding: 8px 10px;
        text-align: center;
    }
    .total-label, .total-value {
        border: 1px solid #64748b;
        background-color: #f8fafc;
        font-weight: bold;
        padding: 8px 10px;
    }
    .grand-total-label, .grand-total-value {
        border: 1px solid #0f172a;
        background-color: #dbe4f0;
        font-weight: bold;
        padding: 10px 12px;
        font-size: 9.5pt;
    }
    .muted { color: #64748b; }
</style>
';

$html = $style . '
<table class="header-meta" cellpadding="0" cellspacing="0">
    <tr>
        <td width="56%">
            <table class="brand-box" cellpadding="0" cellspacing="0">
                <tr><td><b>' . e($companyName) . '</b></td></tr>
                <tr><td class="muted">' . e($companyLine !== '' ? $companyLine : '-') . '</td></tr>
                <tr><td class="muted">' . e($periodLabel) . '</td></tr>
            </table>
        </td>
        <td width="6%"></td>
        <td width="40%">
            <table class="doc-box" cellpadding="0" cellspacing="0">
                <tr><td class="doc-label">Dokumen</td><td class="doc-value">' . e(docNameByType($type)) . '</td></tr>
                <tr><td class="doc-label">No. Cetak</td><td class="doc-value">' . e($documentCode) . '</td></tr>
                <tr><td class="doc-label">Dicetak</td><td class="doc-value">' . e($generatedAt) . '</td></tr>
            </table>
        </td>
    </tr>
</table>';

if ($type === 'pl') {
    $revenueRows = array_map(fn($row) => [
        'label' => trim(($row['coa_code'] ?? '') . ' - ' . ($row['coa_name'] ?? '')),
        'amount' => $row['amount'] ?? 0
    ], $data['revenue'] ?? []);
    $expenseRows = array_map(fn($row) => [
        'label' => trim(($row['coa_code'] ?? '') . ' - ' . ($row['coa_name'] ?? '')),
        'amount' => $row['amount'] ?? 0
    ], $data['expense'] ?? []);

    $html .= renderGridTable('Pendapatan', $revenueRows, 'TOTAL PENDAPATAN', $data['total_revenue'] ?? 0);
    $html .= renderGridTable('Beban / Biaya', $expenseRows, 'TOTAL BEBAN', $data['total_expense'] ?? 0);
    $html .= '
    <table class="report-table" cellpadding="0" cellspacing="0">
        <tr>
            <td class="grand-total-label">LABA / (RUGI) BERSIH</td>
            <td class="grand-total-value amount">' . money($data['net_profit'] ?? 0) . '</td>
        </tr>
    </table>';
} elseif ($type === 'bs') {
    $assetRows = array_map(fn($row) => [
        'label' => trim(($row['coa_code'] ?? '') . ' - ' . ($row['coa_name'] ?? '')),
        'amount' => $row['amount'] ?? 0
    ], $data['assets'] ?? []);
    $liabilityRows = array_map(fn($row) => [
        'label' => trim(($row['coa_code'] ?? '') . ' - ' . ($row['coa_name'] ?? '')),
        'amount' => $row['amount'] ?? 0
    ], $data['liabilities'] ?? []);
    $equityRows = array_map(fn($row) => [
        'label' => trim((($row['coa_code'] ?? '') ? $row['coa_code'] . ' - ' : '') . ($row['coa_name'] ?? '')),
        'amount' => $row['amount'] ?? 0
    ], $data['equity'] ?? []);

    $html .= renderGridTable('Aset', $assetRows, 'TOTAL ASET', $data['total_assets'] ?? 0);
    $html .= renderGridTable('Kewajiban', $liabilityRows, 'TOTAL KEWAJIBAN', $data['total_liabilities'] ?? 0);
    $html .= renderGridTable('Ekuitas', $equityRows, 'TOTAL EKUITAS', $data['total_equity'] ?? 0);
    $html .= '
    <table class="report-table" cellpadding="0" cellspacing="0">
        <tr>
            <td class="grand-total-label">TOTAL KEWAJIBAN + EKUITAS</td>
            <td class="grand-total-value amount">' . money(($data['total_liabilities'] ?? 0) + ($data['total_equity'] ?? 0)) . '</td>
        </tr>
    </table>';
} elseif ($type === 'cf') {
    $inflowRows = [];
    foreach (($data['inflow'] ?? []) as $label => $val) {
        $inflowRows[] = [
            'label' => $label,
            'amount' => $val
        ];
    }

    $outflowRows = [];
    foreach (($data['outflow'] ?? []) as $label => $val) {
        if ($label === 'Operasional BUMDesa' && is_array($val)) {
            $outflowRows[] = [
                'label' => 'Operasional BUMDesa',
                'amount' => array_sum($val)
            ];
            foreach ($val as $subLabel => $subValue) {
                $outflowRows[] = [
                    'label' => '   - ' . $subLabel,
                    'amount' => $subValue
                ];
            }
            continue;
        }

        $outflowRows[] = [
            'label' => $label,
            'amount' => $val
        ];
    }

    $html .= '
    <table class="report-table" cellpadding="0" cellspacing="0">
        <tr>
            <td class="grand-total-label">SALDO KAS AWAL</td>
            <td class="grand-total-value amount">' . money($data['opening_balance'] ?? 0) . '</td>
        </tr>
    </table>';
    $html .= renderGridTable('Penerimaan Kas', $inflowRows, 'TOTAL PENERIMAAN', $data['total_in'] ?? 0);
    $html .= renderGridTable('Pengeluaran Kas', $outflowRows, 'TOTAL PENGELUARAN', $data['total_out'] ?? 0);
    $html .= '
    <table class="report-table" cellpadding="0" cellspacing="0">
        <tr>
            <td class="grand-total-label">SALDO KAS AKHIR</td>
            <td class="grand-total-value amount">' . money($data['ending_balance'] ?? 0) . '</td>
        </tr>
    </table>';
}

$pdf->writeHTML($html, true, false, true, false, '');

$filename = preg_replace('/[^A-Za-z0-9_\-]/', '_', docNameByType($type)) . '_' . date('Ymd_His') . '.pdf';
$pdf->Output($filename, 'I');
