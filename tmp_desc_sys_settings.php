<?php
require 'api-php/config.php';
$stmt = $conn->query("DESC sys_settings");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row) {
    if ($row['Field'] == 'company_logo') {
        echo $row['Type'] . "\n";
    }
}
