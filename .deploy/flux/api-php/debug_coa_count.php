<?php
require 'api-php/config.php';
$stmt = $conn->query("SELECT COUNT(*) FROM coa_accounts WHERE is_active = 1 AND is_postable = 1");
echo "Postable Active: " . $stmt->fetchColumn() . "\n";
$stmt = $conn->query("SELECT COUNT(*) FROM coa_accounts");
echo "Total COA: " . $stmt->fetchColumn() . "\n";
