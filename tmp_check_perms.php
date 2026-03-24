<?php
require 'api-php/config.php';
$stmt = $conn->query("SELECT perm_key FROM permissions WHERE perm_key LIKE '%report%'");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['perm_key'] . "\n";
}
