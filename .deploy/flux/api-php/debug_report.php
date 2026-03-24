<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>PHP Error Reporting Enabled</h1>";
echo "<p>Checking dependencies...</p>";

$files = [
    'config.php',
    'report_functions.php',
    '../vendor/autoload.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✅ Found: $file<br>";
    } else {
        echo "❌ Missing: $file<br>";
    }
}

echo "<hr>";
echo "Testing vendor classes...<br>";
try {
    if (class_exists('TCPDF')) {
        echo "✅ TCPDF class found.<br>";
    } else {
        echo "❌ TCPDF class NOT found. Did you run 'composer install' or upload the 'vendor' folder?<br>";
    }
} catch (Exception $e) {
    echo "❌ Error testing TCPDF: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "Testing Database Connection...<br>";
try {
    require_once 'config.php';
    if (isset($conn)) {
        echo "✅ Database connection variable found.<br>";
        $stmt = $conn->query("SELECT 1");
        if ($stmt) {
            echo "✅ Database query successful.<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Database Error: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "Done.";
