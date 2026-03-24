-- Cash Transaction Tables
-- Run this in your MySQL database to create tables for Cash In/Out transactions

CREATE TABLE IF NOT EXISTS cash_transactions (
  cash_id INT AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT NOT NULL DEFAULT 1,
  transaction_number VARCHAR(50) NOT NULL,
  transaction_date DATE NOT NULL,
  cash_account_id BIGINT NOT NULL,
  transaction_type ENUM('in', 'out') NOT NULL,
  description TEXT,
  total_amount DECIMAL(15,2) DEFAULT 0,
  status ENUM('draft', 'posted', 'void') DEFAULT 'posted',
  created_by INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (cash_account_id) REFERENCES coa_accounts(coa_id),
  INDEX idx_cash_date (transaction_date),
  INDEX idx_cash_number (transaction_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cash_transaction_details (
  detail_id INT AUTO_INCREMENT PRIMARY KEY,
  cash_id INT NOT NULL,
  coa_id BIGINT NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  amount DECIMAL(15,2) DEFAULT 0,
  FOREIGN KEY (cash_id) REFERENCES cash_transactions(cash_id) ON DELETE CASCADE,
  FOREIGN KEY (coa_id) REFERENCES coa_accounts(coa_id),
  INDEX idx_cash_id (cash_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
