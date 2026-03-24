<?php
$res = json_decode(file_get_contents('http://localhost/Zynero_Vue/api-php/settings_branches.php?user_id=1'), true);
echo is_array($res) ? 'ARRAY' : 'NOT ARRAY';
var_dump($res);
