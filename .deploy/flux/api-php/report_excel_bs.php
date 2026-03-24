<?php
// api-php/report_excel_bs.php
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Neraca_" . date('Ymd') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

require_once 'config.php';
require_once 'report_functions.php';

$endDate = $_GET['end'] ?? date('Y-m-d');

// GET SETTINGS
$stmt = $conn->prepare("SELECT * FROM sys_settings WHERE setting_id = 1");
$stmt->execute();
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

$companyName = strtoupper($settings['company_name'] ?? 'BUMDESA PERTIWI JAGADHITA');
$village     = $settings['village'] ?? '-';
$district    = $settings['district'] ?? '-';
$regency     = $settings['regency'] ?? '-';

$data = processBalanceSheet($conn, $endDate);

// Helper to Group
function groupAccounts($accounts)
{
    if (empty($accounts)) return [];
    $groups = [];
    foreach ($accounts as $a) {
        $r_sub = $a['account_subclass'] ?? 'LAINNYA';
        $sub = empty($r_sub) ? 'LAINNYA' : $r_sub;

        $subDisplay = str_replace('_', ' ', ucwords(strtolower($sub)));
        if (stripos($sub, 'CASH') !== false && stripos($sub, 'BANK') === false) $subDisplay = 'Kas';
        if (stripos($sub, 'BANK') !== false) $subDisplay = 'Bank';
        if (stripos($sub, 'RECEIVABLE') !== false) $subDisplay = 'Piutang';
        if (stripos($sub, 'FIXED') !== false) $subDisplay = 'Aktiva Tetap';
        if (stripos($sub, 'EQUITY') !== false) $subDisplay = 'Ekuitas';
        if (stripos($sub, 'LIABILITY') !== false && stripos($sub, 'CURRENT') !== false) $subDisplay = 'Hutang';

        if (!isset($groups[$subDisplay])) $groups[$subDisplay] = ['items' => [], 'total' => 0];
        $groups[$subDisplay]['items'][] = $a;
        $groups[$subDisplay]['total'] += $a['amount'];
    }
    return $groups;
}

$assetGroups = groupAccounts($data['assets']);
$liabGroups  = groupAccounts($data['liabilities']);
$equityGroups = groupAccounts($data['equity']);

$totalAktiva = $data['total_assets'];
$totalPasiva = $data['total_liabilities'] + $data['total_equity'];

function tgl_indo($date)
{
    if (!$date) return '-';
    $bulan = [
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    ];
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

    .thick-right {
        border-right: 3px solid #000 !important;
    }

    .thick-top {
        border-top: 3px solid #000 !important;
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
        <td colspan="12" class="header" style="font-size: 14pt;"><?= $companyName ?></td>
    </tr>
    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="12" class="header" style="font-size: 12pt;">NERACA</td>
    </tr>
    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="12" class="header" style="font-size: 11pt;">Per <?= tgl_indo($endDate) ?></td>
    </tr>
    <tr>
        <td colspan="14">&nbsp;</td>
    </tr>
    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="2">Desa</td>
        <td colspan="11">: <?= $village ?></td>
    </tr>
    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="2">Kecamatan</td>
        <td colspan="11">: <?= $district ?></td>
    </tr>
    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="2">Kabupaten</td>
        <td colspan="11">: <?= $regency ?></td>
    </tr>
    <tr>
        <td colspan="14">&nbsp;</td>
    </tr>

    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="12">
            <table class="table-frame">
                <thead>
                    <tr>
                        <th colspan="6" class="thick-right">AKTIVA</th>
                        <th colspan="6">PASIVA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <!-- SISI AKTIVA -->
                        <td colspan="6" class="thick-right" style="padding:0;">
                            <table class="data-table" border="0">
                                <tr>
                                    <td colspan="6" class="pad-cell" height="10">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td class="pad-cell">&nbsp;</td>
                                    <td width="30" class="text-center font-bold">1.</td>
                                    <td colspan="2" class="font-bold">HARTA</td>
                                    <td width="100">&nbsp;</td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <?php foreach ($assetGroups as $groupName => $gData): ?>
                                    <tr>
                                        <td class="pad-cell">&nbsp;</td>
                                        <td style="border-right:1px solid #000;">&nbsp;</td>
                                        <td colspan="2" class="font-bold underline" style="border-right:1px solid #000;"><?= $groupName ?></td>
                                        <td>&nbsp;</td>
                                        <td class="pad-cell">&nbsp;</td>
                                    </tr>
                                    <?php foreach ($gData['items'] as $item): ?>
                                        <tr>
                                            <td class="pad-cell">&nbsp;</td>
                                            <td class="text-center" style="font-size: 8pt; color: #555; border-right:1px solid #000;"><?= $item['coa_code'] ?></td>
                                            <td style="border-right:1px solid #000;"><?= $item['coa_name'] ?></td>
                                            <td width="100" class="text-right" style="border-right:1px solid #000;"><?= formatIDR($item['amount']) ?></td>
                                            <td>&nbsp;</td>
                                            <td class="pad-cell">&nbsp;</td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="font-bold">
                                        <td class="pad-cell">&nbsp;</td>
                                        <td class="border-total">&nbsp;</td>
                                        <td class="text-center border-total">Total <?= $groupName ?></td>
                                        <td class="border-total">&nbsp;</td>
                                        <td class="text-right border-total"><?= formatIDR($gData['total']) ?></td>
                                        <td class="pad-cell">&nbsp;</td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </td>

                        <!-- SISI PASIVA -->
                        <td colspan="6" style="padding:0;">
                            <table class="data-table" border="0">
                                <tr>
                                    <td colspan="6" class="pad-cell" height="10">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td class="pad-cell">&nbsp;</td>
                                    <td width="30" class="text-center font-bold">2.</td>
                                    <td colspan="2" class="font-bold">HUTANG</td>
                                    <td width="100">&nbsp;</td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <?php foreach ($liabGroups as $groupName => $gData): ?>
                                    <tr>
                                        <td class="pad-cell">&nbsp;</td>
                                        <td style="border-right:1px solid #000;">&nbsp;</td>
                                        <td colspan="2" class="font-bold underline" style="border-right:1px solid #000;"><?= $groupName ?></td>
                                        <td>&nbsp;</td>
                                        <td class="pad-cell">&nbsp;</td>
                                    </tr>
                                    <?php foreach ($gData['items'] as $item): ?>
                                        <tr>
                                            <td class="pad-cell">&nbsp;</td>
                                            <td class="text-center" style="font-size: 8pt; color: #555; border-right:1px solid #000;"><?= $item['coa_code'] ?></td>
                                            <td style="border-right:1px solid #000;"><?= $item['coa_name'] ?></td>
                                            <td width="100" class="text-right" style="border-right:1px solid #000;"><?= formatIDR($item['amount']) ?></td>
                                            <td>&nbsp;</td>
                                            <td class="pad-cell">&nbsp;</td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="font-bold">
                                        <td class="pad-cell">&nbsp;</td>
                                        <td class="border-total">&nbsp;</td>
                                        <td class="text-center border-total">Total <?= $groupName ?></td>
                                        <td class="border-total">&nbsp;</td>
                                        <td class="text-right border-total"><?= formatIDR($gData['total']) ?></td>
                                        <td class="pad-cell">&nbsp;</td>
                                    </tr>
                                <?php endforeach; ?>

                                <tr>
                                    <td class="pad-cell">&nbsp;</td>
                                    <td width="30" class="text-center font-bold">3.</td>
                                    <td colspan="2" class="font-bold">MODAL</td>
                                    <td width="100">&nbsp;</td>
                                    <td class="pad-cell">&nbsp;</td>
                                </tr>
                                <?php foreach ($equityGroups as $groupName => $gData): ?>
                                    <tr>
                                        <td class="pad-cell">&nbsp;</td>
                                        <td style="border-right:1px solid #000;">&nbsp;</td>
                                        <td colspan="2" class="font-bold underline" style="border-right:1px solid #000;"><?= $groupName ?></td>
                                        <td>&nbsp;</td>
                                        <td class="pad-cell">&nbsp;</td>
                                    </tr>
                                    <?php foreach ($gData['items'] as $item): ?>
                                        <tr>
                                            <td class="pad-cell">&nbsp;</td>
                                            <td class="text-center" style="font-size: 8pt; color: #555; border-right:1px solid #000;"><?= $item['coa_code'] ?></td>
                                            <td style="border-right:1px solid #000;"><?= $item['coa_name'] ?></td>
                                            <td width="100" class="text-right" style="border-right:1px solid #000;"><?= formatIDR($item['amount']) ?></td>
                                            <td>&nbsp;</td>
                                            <td class="pad-cell">&nbsp;</td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="font-bold">
                                        <td class="pad-cell">&nbsp;</td>
                                        <td class="border-total">&nbsp;</td>
                                        <td class="text-center border-total">Total <?= $groupName ?></td>
                                        <td class="border-total">&nbsp;</td>
                                        <td class="text-right border-total"><?= formatIDR($gData['total']) ?></td>
                                        <td class="pad-cell">&nbsp;</td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </td>
                    </tr>

                    <tr style="background-color: #eeeeee; font-weight: bold;">
                        <td colspan="6" class="thick-right thick-top">
                            <table width="100%" border="0" style="border-collapse: collapse;">
                                <tr>
                                    <td width="15" style="border:none;">&nbsp;</td>
                                    <td class="text-center" height="35" style="border:none;" colspan="3">TOTAL AKTIVA</td>
                                    <td class="text-right" style="border:none; font-size: 12pt;font-weight: bold;"><?= formatIDR($totalAktiva) ?></td>
                                    <td width="15" style="border:none;">&nbsp;</td>
                                </tr>
                            </table>
                        </td>
                        <td colspan="6" class="thick-top">
                            <table width="100%" border="0" style="border-collapse: collapse;">
                                <tr>
                                    <td width="15" style="border:none;">&nbsp;</td>
                                    <td class="text-center" height="35" style="border:none;" colspan="3">TOTAL PASIVA</td>
                                    <td class="text-right" style="border:none; font-size: 12pt;font-weight: bold;"><?= formatIDR($totalPasiva) ?></td>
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
        <td colspan="14">&nbsp;</td>
    </tr>
    <tr>
        <td class="col-margin">&nbsp;</td>
        <td colspan="6" class="text-center">
            <br>Disetujui Oleh,<br><br><br><br><br>
            <u><b>( Nama Direktur )</b></u><br>
            Direktur Bumdesa
        </td>
        <td colspan="7" class="text-center">
            <br><?= $village ?>, <?= tgl_indo($endDate) ?><br>
            Dibuat Oleh,<br><br><br><br><br>
            <u><b>( Nama Bendahara )</b></u><br>
            Bendahara Bumdesa
        </td>
    </tr>
</table>