<?php
require_once 'config.php';
$stmt = $conn->query("DESCRIBE sys_settings");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) {
    echo $c['Field'] . "\n";
}
