<?php
require 'api-php/config.php';
$conn->query("SET FOREIGN_KEY_CHECKS=0");
$stmt = $conn->query("SELECT TABLE_NAME, TABLE_COLLATION FROM information_schema.tables WHERE table_schema = DATABASE()");
$tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($tables as $t) {
    if (!$t['TABLE_COLLATION']) continue;
    $sql = "ALTER TABLE `{$t['TABLE_NAME']}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";
    echo $sql . "\n";
    $conn->query($sql);
}
$conn->query("SET FOREIGN_KEY_CHECKS=1");
echo "Done unifying collations!\n";
