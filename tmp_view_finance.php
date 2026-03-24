<?php
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('c:\\laragon\\www\\Zynero_Vue\\server\\api\\finance'));
foreach ($files as $file) {
    if ($file->isFile() && $file->getExtension() === 'ts') {
        echo "=================================================\n";
        echo "FILE: " . $file->getPathname() . "\n";
        echo "=================================================\n";
        echo file_get_contents($file->getPathname()) . "\n\n";
    }
}
