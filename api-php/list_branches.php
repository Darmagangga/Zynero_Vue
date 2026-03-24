<?php
require 'config.php';
print_r($conn->query('SELECT * FROM branches')->fetchAll(PDO::FETCH_ASSOC));
