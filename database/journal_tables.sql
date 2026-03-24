-- Journal Entry Tables
-- Run this in your MySQL database

CREATE TABLE IF NOT EXISTS journal_entries (
  journal_id INT AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT NOT NULL DEFAULT 1,
  journal_number VARCHAR(50) NOT NULL,
  journal_date DATE NOT NULL,
  description TEXT,
  total_debit DECIMAL(15,2) DEFAULT 0,
  total_credit DECIMAL(15,2) DEFAULT 0,
  status ENUM('draft', 'posted', 'void') DEFAULT 'draft',
  created_by INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_journal_date (journal_date),
  INDEX idx_journal_number (journal_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS journal_entry_lines (
  line_id INT AUTO_INCREMENT PRIMARY KEY,
  journal_id INT NOT NULL,
  coa_id INT NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  debit DECIMAL(15,2) DEFAULT 0,
  credit DECIMAL(15,2) DEFAULT 0,
  line_order INT DEFAULT 0,
  FOREIGN KEY (journal_id) REFERENCES journal_entries(journal_id) ON DELETE CASCADE,
  FOREIGN KEY (coa_id) REFERENCES coa_accounts(coa_id),
  INDEX idx_journal_id (journal_id),
  INDEX idx_coa_id (coa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
