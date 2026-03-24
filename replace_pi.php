<?php
$f1 = "pages/pembelian/invoice.vue";
$c1 = file_get_contents($f1);
$c1 = str_replace('Penerimaan Barang (GRN)', 'Faktur Pembelian (PI)', $c1);
$c1 = str_replace('penerimaan_barang.php', 'purchase_invoice.php', $c1);
$c1 = str_replace('nomor_gr', 'nomor_invoice', $c1);
$c1 = str_replace('tgl_terima', 'tgl_invoice', $c1);
$c1 = str_replace('pembelian/penerimaan-form', 'pembelian/invoice-form', $c1);
file_put_contents($f1, $c1);

$f2 = "pages/pembelian/invoice-form.vue";
$c2 = file_get_contents($f2);
$c2 = str_replace('Penerimaan Barang (GRN)', 'Faktur Pembelian (PI)', $c2);
$c2 = str_replace('penerimaan_barang.php', 'purchase_invoice.php', $c2);
$c2 = str_replace("action=' + type", "action=grn_' + type", $c2); // Ambil PO -> Ambil GRN
$c2 = str_replace('action=po_list', 'action=grn_list', $c2);
$c2 = str_replace('action=po_detail', 'action=grn_detail', $c2);
$c2 = str_replace('Ambil PO', 'Ambil GRN', $c2);
$c2 = str_replace('nomor_po', 'nomor_gr', $c2);
$c2 = str_replace('po_id', 'ref_gr_id', $c2);
$c2 = str_replace('po_item_id', 'gr_item_id', $c2);
$c2 = str_replace('nomor_gr', 'nomor_invoice', $c2);
$c2 = str_replace('qty_terima', 'qty_invoice', $c2);
$c2 = str_replace('tgl_terima', 'tgl_invoice', $c2);
$c2 = str_replace('/pembelian/penerimaan', '/pembelian/invoice', $c2);
$c2 = str_replace('gr_id', 'ref_gr_id', $c2);
$c2 = str_replace('qty_pesan', 'qty_grn', $c2);        // Sisa PO -> Sisa GRN
$c2 = str_replace('Sisa PO', 'Sisa GRN', $c2);
$c2 = str_replace('No PO', 'No GRN', $c2);
$c2 = str_replace('Jml Terima', 'Jml Tagih', $c2);
$c2 = str_replace('qty_invoiced', 'qty_tertagih', $c2); // Sisa PO logic relies on qty_sisa
file_put_contents($f2, $c2);
echo "Replaced.";
