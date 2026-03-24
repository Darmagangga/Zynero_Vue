<?php
$out = '';
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('c:\\laragon\\www\\Zynero_Vue\\server\\api\\finance'));
foreach ($files as $file) {
    if ($file->isFile() && $file->getExtension() === 'ts') {
        $out .= "=================================================\n";
        $out .= "FILE: " . $file->getPathname() . "\n";
        $out .= "=================================================\n";
        $out .= file_get_contents($file->getPathname()) . "\n\n";
    }
}
file_put_contents('c:\\laragon\\www\\Zynero_Vue\\tmp_finance_ts_utf8.txt', $out);
