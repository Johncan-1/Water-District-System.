-- Water Monitoring and Payment Management System
-- Import via phpMyAdmin (Import tab) or: mysql -u root < database.sql
CREATE DATABASE IF NOT EXISTS water_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE water_system;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  role ENUM('admin','cashier','meter_reader','consumer') NOT NULL DEFAULT 'cashier',
  consumer_id INT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  last_login DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consumers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  account_no VARCHAR(20) NOT NULL UNIQUE,
  full_name VARCHAR(150) NOT NULL,
  address VARCHAR(255) NOT NULL,
  contact_no VARCHAR(30) NOT NULL,
  email VARCHAR(120) NULL,
  connection_type ENUM('Residential','Commercial','Institutional','Industrial') NOT NULL DEFAULT 'Residential',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_name (full_name),
  INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meters (
  id INT AUTO_INCREMENT PRIMARY KEY,
  meter_no VARCHAR(30) NOT NULL UNIQUE,
  consumer_id INT NULL UNIQUE,
  install_date DATE NULL,
  initial_reading DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('active','inactive','faulty') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (consumer_id) REFERENCES consumers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meter_readings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  meter_id INT NOT NULL,
  consumer_id INT NOT NULL,
  billing_period CHAR(7) NOT NULL,
  previous_reading DECIMAL(12,2) NOT NULL,
  current_reading DECIMAL(12,2) NOT NULL,
  consumption DECIMAL(12,2) NOT NULL,
  reading_date DATE NOT NULL,
  read_by INT NULL,
  is_high TINYINT(1) NOT NULL DEFAULT 0,
  remarks VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_meter_period (meter_id, billing_period),
  INDEX idx_period (billing_period),
  FOREIGN KEY (meter_id) REFERENCES meters(id),
  FOREIGN KEY (consumer_id) REFERENCES consumers(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reading_corrections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reading_id INT NOT NULL,
  old_reading DECIMAL(12,2) NOT NULL,
  new_reading DECIMAL(12,2) NOT NULL,
  reason VARCHAR(255) NOT NULL,
  corrected_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reading_id) REFERENCES meter_readings(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS water_rates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  connection_type ENUM('Residential','Commercial','Institutional','Industrial') NOT NULL,
  tier_from DECIMAL(10,2) NOT NULL,
  tier_to DECIMAL(10,2) NULL,
  rate_per_m3 DECIMAL(10,2) NOT NULL,
  UNIQUE KEY uq_tier (connection_type, tier_from)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS minimum_charges (
  connection_type ENUM('Residential','Commercial','Institutional','Industrial') PRIMARY KEY,
  min_charge DECIMAL(10,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(60) PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bills (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bill_no VARCHAR(30) NOT NULL UNIQUE,
  consumer_id INT NOT NULL,
  meter_id INT NOT NULL,
  reading_id INT NOT NULL,
  billing_period CHAR(7) NOT NULL,
  consumption DECIMAL(12,2) NOT NULL,
  water_charge DECIMAL(12,2) NOT NULL,
  previous_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
  penalty DECIMAL(12,2) NOT NULL DEFAULT 0,
  adjustment DECIMAL(12,2) NOT NULL DEFAULT 0,
  adjustment_reason VARCHAR(255) NULL,
  total_amount DECIMAL(12,2) NOT NULL,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  balance DECIMAL(12,2) NOT NULL,
  issue_date DATE NOT NULL,
  due_date DATE NOT NULL,
  status ENUM('unpaid','partial','paid','carried') NOT NULL DEFAULT 'unpaid',
  penalty_applied TINYINT(1) NOT NULL DEFAULT 0,
  carried_to INT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_consumer_period (consumer_id, billing_period),
  INDEX idx_status_due (status, due_date),
  FOREIGN KEY (consumer_id) REFERENCES consumers(id),
  FOREIGN KEY (reading_id) REFERENCES meter_readings(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reference_no VARCHAR(30) NOT NULL UNIQUE,
  bill_id INT NOT NULL,
  consumer_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  method ENUM('Cash','GCash','Maya','Bank Transfer','Other') NOT NULL,
  payment_date DATE NOT NULL,
  external_ref VARCHAR(80) NULL,
  proof_file VARCHAR(255) NULL,
  status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  remarks VARCHAR(255) NULL,
  received_by INT NULL,
  verified_by INT NULL,
  verified_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_status (status),
  INDEX idx_date (payment_date),
  INDEX idx_ext (method, external_ref),
  FOREIGN KEY (bill_id) REFERENCES bills(id),
  FOREIGN KEY (consumer_id) REFERENCES consumers(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_verifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  payment_id INT NOT NULL,
  action ENUM('recorded','verified','rejected') NOT NULL,
  performed_by INT NULL,
  remarks VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (payment_id) REFERENCES payments(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  username VARCHAR(50) NULL,
  action VARCHAR(60) NOT NULL,
  module VARCHAR(40) NOT NULL,
  details VARCHAR(500) NULL,
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- ---------- Seed data ----------
-- Default logins: admin/admin123, cashier/cashier123, reader/reader123  (CHANGE THESE after first login)
-- Consumer portal accounts are created by consumers at register.php (account no. + meter no. + contact no. must match).
INSERT IGNORE INTO users (username, password, full_name, role) VALUES
('admin',   '$2y$10$TYouT0aG3wZJms23s7a.OuSRkE7CLeIMx7qd7fiaXf9bT3UcV6bjO', 'System Administrator', 'admin'),
('cashier', '$2y$10$7QYiI/R9CAcZPtAxVDRlceWIhZCkgM2arEuwShRrLhRrqP65AotVO', 'Maria Cashier',        'cashier'),
('reader',  '$2y$10$aou4x2fDhVci0LQbXcTLtutkVHRapm2VRLgnWkkHCpqG3be83d.Pe', 'Juan Meter Reader',    'meter_reader');

CREATE TABLE IF NOT EXISTS complaints (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_no VARCHAR(30) NOT NULL UNIQUE,
  email VARCHAR(120) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  contact_no VARCHAR(30) NOT NULL,
  meter_no VARCHAR(30) NULL,
  consumer_id INT NULL,
  location VARCHAR(255) NOT NULL,
  category VARCHAR(60) NOT NULL,
  issue_date DATE NOT NULL,
  description TEXT NOT NULL,
  photo_file VARCHAR(80) NULL,
  status ENUM('new','in_progress','resolved') NOT NULL DEFAULT 'new',
  admin_notes VARCHAR(500) NULL,
  handled_by INT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  INDEX (status), INDEX (created_at), INDEX (ip)
) ENGINE=InnoDB;

INSERT IGNORE INTO water_rates (connection_type, tier_from, tier_to, rate_per_m3) VALUES
('Residential',0,10,15.00),('Residential',10,20,18.00),('Residential',20,30,22.00),('Residential',30,NULL,27.00),
('Commercial',0,10,30.00),('Commercial',10,20,36.00),('Commercial',20,30,44.00),('Commercial',30,NULL,54.00),
('Institutional',0,10,22.00),('Institutional',10,20,26.00),('Institutional',20,30,32.00),('Institutional',30,NULL,40.00),
('Industrial',0,10,40.00),('Industrial',10,20,48.00),('Industrial',20,30,58.00),('Industrial',30,NULL,70.00);

INSERT IGNORE INTO minimum_charges (connection_type, min_charge) VALUES
('Residential',150),('Commercial',300),('Institutional',220),('Industrial',400);

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('district_name','Sampaguita Water District'),
('district_address','Municipal Compound, Quezon City, Philippines'),
('district_contact','(02) 8123-4567 | water@example.ph'),
('penalty_percent','10'),
('penalty_grace_days','0'),
('due_days','15'),
('high_usage_percent','150'),
('high_usage_min_m3','40'),
('payment_instructions','GCash / Maya: 0917 000 0000 (Water District Cashier)\nBank: Sample Bank, Acct. No. 0000-0000-00, Acct. Name: Water District');

INSERT INTO announcements (title, body, created_by)
SELECT 'Welcome to the Water Monitoring System','Meter readings are collected from the 20th to the 25th of each month. Bills are due 15 days after issuance.',1
WHERE NOT EXISTS (SELECT 1 FROM announcements);
