<?php
require 'config.php';
$row = $conn->query('SELECT allow_edit_posted FROM sys_settings WHERE setting_id = 1')->fetch(PDO::FETCH_ASSOC);
echo "allow_edit_posted: " . ($row['allow_edit_posted'] ? 'YES' : 'NO') . "\n";
