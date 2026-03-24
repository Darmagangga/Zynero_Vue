<?php
require 'api-php/config.php';
$stmt = $conn->query("DESC permissions");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row) {
    echo $row['Field'] . "\n";
}
