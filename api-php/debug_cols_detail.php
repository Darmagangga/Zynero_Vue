<?php
require 'config.php';
$table = 'journal_entry_lines';
$stmt = $conn->query("DESCRIBE $table");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) {
    echo $c['Field'] . ": Type=" . $c['Type'] . ", Null=" . $c['Null'] . ", Key=" . $c['Key'] . ", Default=" . $c['Default'] . ", Extra=" . $c['Extra'] . "\n";
}
