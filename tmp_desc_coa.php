<?php
require 'api-php/config.php';
$stmt = $conn->query("DESC coa_accounts");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
