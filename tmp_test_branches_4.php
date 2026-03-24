<?php
$res = json_decode(file_get_contents('http://localhost/Zynero_Vue/api-php/settings_branches.php?user_id=null'), true);
var_dump($res);
