<?php
require_once 'api-php/config.php';
$conn->exec("ALTER TABLE sys_settings ADD COLUMN village VARCHAR(100) AFTER company_address");
$conn->exec("ALTER TABLE sys_settings ADD COLUMN district VARCHAR(100) AFTER village");
$conn->exec("ALTER TABLE sys_settings ADD COLUMN regency VARCHAR(100) AFTER district");
echo "Done\n";
