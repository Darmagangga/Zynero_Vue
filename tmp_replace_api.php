<?php
$dirs = [
    'c:\\laragon\\www\\Zynero_Vue\\pages',
    'c:\\laragon\\www\\Zynero_Vue\\layouts',
    'c:\\laragon\\www\\Zynero_Vue\\components',
];

foreach ($dirs as $dir) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($files as $file) {
        if ($file->isFile() && $file->getExtension() === 'vue') {
            $content = file_get_contents($file->getPathname());
            $newContent = str_replace('/api/settings/branches', '/api-php/settings_branches.php', $content);
            $newContent = str_replace('/api/settings/user-branches', '/api-php/settings_user_branches.php', $newContent);
            $newContent = str_replace('/api/dashboard', '/api-php/dashboard.php', $newContent);
            if ($content !== $newContent) {
                file_put_contents($file->getPathname(), $newContent);
                echo "Updated: " . $file->getPathname() . "\n";
            }
        }
    }
}
