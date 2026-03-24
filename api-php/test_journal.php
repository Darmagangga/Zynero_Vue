<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'config.php';

$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = [
    'page' => 1,
    'limit' => 10,
    'search' => '',
    'startDate' => '2025-10-04',
    'endDate' => '2026-03-04',
    'branch_id' => '1',
    'sortKey' => 'journal_date',
    'sortOrder' => 'desc'
];

require 'finance_journal.php';
