<?php
require_once 'api-php/config.php';

try {
    $q1 = "SELECT SUM(balance) as total_cash FROM (
                    SELECT SUM(l.debit - l.credit) as balance 
                    FROM journal_entry_lines l 
                    JOIN coa_accounts a ON l.coa_id = a.coa_id 
                    WHERE a.account_subclass IN ('KAS', 'BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%'
                    UNION ALL
                    SELECT SUM(CASE WHEN transaction_type = 'in' THEN total_amount ELSE -total_amount END) as balance 
                    FROM cash_transactions c
                    JOIN coa_accounts a ON c.cash_account_id = a.coa_id 
                    WHERE a.account_subclass IN ('KAS', 'BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%'
                    UNION ALL
                    SELECT SUM(total_amount) as balance FROM pos_orders
                  ) combined";
    $conn->query($q1);
    echo "Q1 OK\n";
} catch (Exception $e) {
    echo "Q1 FAIL: " . $e->getMessage() . "\n";
}

try {
    $q3 = "SELECT * FROM (
                        SELECT journal_date as date, 'Journal' as type, journal_number as ref, description, status, 0 as amount, created_at
                        FROM journal_entries 
                        UNION ALL 
                        SELECT transaction_date as date, CASE WHEN transaction_type = 'in' THEN 'Cash In' ELSE 'Cash Out' END as type, 
                        transaction_number as ref, description, status, total_amount as amount, created_at
                        FROM cash_transactions
                        UNION ALL
                        SELECT DATE(created_at) as date, 'POS Sale' as type, invoice_no as ref, CONCAT('Sales to ', IFNULL(customer_name, 'General Customer')) as description, 'posted' as status, total_amount as amount, created_at
                        FROM pos_orders
                      ) combined 
                      ORDER BY date DESC, created_at DESC LIMIT 8";
    $conn->query($q3);
    echo "Q3 OK\n";
} catch (Exception $e) {
    echo "Q3 FAIL: " . $e->getMessage() . "\n";
}

try {
    $q4 = "SELECT txn_date, ref_number, amount, time FROM (
                        SELECT transaction_date as txn_date, created_at as time, transaction_number as ref_number, 
                        CASE WHEN transaction_type = 'in' THEN total_amount ELSE -total_amount END as amount 
                        FROM cash_transactions WHERE status = 'posted' AND transaction_date BETWEEN '2020-01-01' AND '2030-01-01'
                        UNION ALL 
                        SELECT j.journal_date as txn_date, j.created_at as time, j.journal_number as ref_number, SUM(l.debit - l.credit) as amount 
                        FROM journal_entry_lines l JOIN journal_entries j ON l.journal_id = j.journal_id 
                        JOIN coa_accounts a ON l.coa_id = a.coa_id 
                        WHERE j.status = 'posted' AND j.journal_date BETWEEN '2020-01-01' AND '2030-01-01'
                        AND (a.account_subclass IN ('KAS', 'BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%')
                        GROUP BY j.journal_id, j.journal_date, j.created_at, j.journal_number
                        UNION ALL
                        SELECT DATE(created_at) as txn_date, created_at as time, invoice_no as ref_number, total_amount as amount
                        FROM pos_orders WHERE created_at BETWEEN '2020-01-01' AND '2030-01-01'
                    ) comb ORDER BY txn_date ASC, time ASC";
    $conn->query($q4);
    echo "Q4 OK\n";
} catch (Exception $e) {
    echo "Q4 FAIL: " . $e->getMessage() . "\n";
}
