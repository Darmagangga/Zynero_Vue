<?php
require 'api-php/config.php';
try {
    // Let's manually approve DO 2 via the action=approve code block
    $_POST = json_decode('{"id": 2}', true);

    // Check current state of DO 2
    $doCheck = $conn->prepare("SELECT status FROM delivery_orders WHERE id=2");
    $doCheck->execute();
    $stat = $doCheck->fetchColumn();
    echo "Current Status: $stat\n";

    // If it's already approved, let's unapprove it first, then approve it to see if it works.
} catch (Exception $e) {
    echo $e->getMessage();
}
