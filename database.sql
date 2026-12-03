-- PayTrack Employee Payroll Management System Database Schema
-- Matches migrations up to 2026-11-27-000004_AddLguAuditAndStatutoryFields

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `name` VARCHAR(150) DEFAULT NULL,
  `role` VARCHAR(50) DEFAULT 'user',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `offices` (
  `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `office_name` VARCHAR(150) NOT NULL UNIQUE,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `employees` (
  `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` VARCHAR(50) NOT NULL UNIQUE,
  `full_name` VARCHAR(150) NOT NULL,
  `office_id` INT(11) UNSIGNED DEFAULT NULL,
  `position` VARCHAR(150) DEFAULT 'N/A',
  `contact_number` VARCHAR(50) DEFAULT NULL,
  `salary_rate` DECIMAL(12,2) DEFAULT 0.00,
  `employment_status` VARCHAR(50) DEFAULT 'Regular',
  `is_active` TINYINT(1) DEFAULT 1,
  `atm_account_no` VARCHAR(100) DEFAULT NULL,
  `gsis_bp_no` VARCHAR(50) DEFAULT NULL,
  `pagibig_mid` VARCHAR(50) DEFAULT NULL,
  `phic_pin` VARCHAR(50) DEFAULT NULL,
  `tin_no` VARCHAR(50) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_employees_office_id` (`office_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `deductions` (
  `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT(11) UNSIGNED NOT NULL,
  `withholding_tax` DECIMAL(12,2) DEFAULT 0.00,
  `loans` DECIMAL(12,2) DEFAULT 0.00,
  `government_cont` DECIMAL(12,2) DEFAULT 0.00,
  `other_deduct` DECIMAL(12,2) DEFAULT 0.00,
  `gsis_premium` DECIMAL(12,2) DEFAULT 0.00,
  `gsis_policy` DECIMAL(12,2) DEFAULT 0.00,
  `gsis_other` DECIMAL(12,2) DEFAULT 0.00,
  `gsis_ouli` DECIMAL(12,2) DEFAULT 0.00,
  `gsis_diff` DECIMAL(12,2) DEFAULT 0.00,
  `pagibig_premium` DECIMAL(12,2) DEFAULT 0.00,
  `pagibig_loan` DECIMAL(12,2) DEFAULT 0.00,
  `pagibig_mp2` DECIMAL(12,2) DEFAULT 0.00,
  `phic` DECIMAL(12,2) DEFAULT 0.00,
  `phic_diff` DECIMAL(12,2) DEFAULT 0.00,
  `bank_lbp` DECIMAL(12,2) DEFAULT 0.00,
  `bank_other_payables` DECIMAL(12,2) DEFAULT 0.00,
  `bank_mcc` DECIMAL(12,2) DEFAULT 0.00,
  `bank_1stvb` DECIMAL(12,2) DEFAULT 0.00,
  `bank_rbt` DECIMAL(12,2) DEFAULT 0.00,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_deductions_employee_id` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `payroll_records` (
  `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT(11) UNSIGNED NOT NULL,
  `payroll_period` VARCHAR(20) NOT NULL,
  `period_of_service` VARCHAR(100) DEFAULT NULL,
  `refund_rata` DECIMAL(12,2) DEFAULT 0.00,
  `gross_pay` DECIMAL(12,2) DEFAULT 0.00,
  `total_deductions` DECIMAL(12,2) DEFAULT 0.00,
  `net_pay` DECIMAL(12,2) DEFAULT 0.00,
  `first_quincena` DECIMAL(12,2) DEFAULT 0.00,
  `second_quincena` DECIMAL(12,2) DEFAULT 0.00,
  `cash_paid` DECIMAL(12,2) DEFAULT 0.00,
  `processed_by` INT(11) UNSIGNED DEFAULT NULL,
  `deduction_snapshot` TEXT DEFAULT NULL,
  `salary_rate_snapshot` DECIMAL(12,2) DEFAULT NULL,
  `employee_code_snapshot` VARCHAR(50) DEFAULT NULL,
  `full_name_snapshot` VARCHAR(150) DEFAULT NULL,
  `office_id_snapshot` INT(11) UNSIGNED DEFAULT NULL,
  `office_name_snapshot` VARCHAR(150) DEFAULT NULL,
  `position_snapshot` VARCHAR(150) DEFAULT NULL,
  `atm_account_no_snapshot` VARCHAR(100) DEFAULT NULL,
  `dtr_snapshot` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `ux_payroll_emp_period` (`employee_id`, `payroll_period`),
  KEY `payroll_period` (`payroll_period`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `app_settings` (
  `setting_key` VARCHAR(100) NOT NULL PRIMARY KEY,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `payroll_periods` (
  `period` VARCHAR(7) NOT NULL PRIMARY KEY,
  `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
  `locked_at` DATETIME DEFAULT NULL,
  `locked_by` INT(11) UNSIGNED DEFAULT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `jo_dtr_logs` (
  `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT(11) UNSIGNED NOT NULL,
  `payroll_period` VARCHAR(7) NOT NULL,
  `work_date` DATE NOT NULL,
  `am_in` VARCHAR(8) DEFAULT NULL,
  `am_out` VARCHAR(8) DEFAULT NULL,
  `pm_in` VARCHAR(8) DEFAULT NULL,
  `pm_out` VARCHAR(8) DEFAULT NULL,
  `rendered_seconds` INT(11) UNSIGNED DEFAULT 0,
  `late_seconds` INT(11) UNSIGNED DEFAULT 0,
  `undertime_seconds` INT(11) UNSIGNED DEFAULT 0,
  `remarks` VARCHAR(100) DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  UNIQUE KEY `ux_jo_dtr_emp_date` (`employee_id`, `work_date`),
  KEY `idx_jo_dtr_emp_period` (`employee_id`, `payroll_period`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT(11) UNSIGNED DEFAULT NULL,
  `username` VARCHAR(100) DEFAULT NULL,
  `action` VARCHAR(80) NOT NULL,
  `entity_type` VARCHAR(50) DEFAULT NULL,
  `entity_id` VARCHAR(50) DEFAULT NULL,
  `details` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  KEY `idx_audit_logs_created` (`created_at`),
  KEY `idx_audit_logs_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default LGU-Mahinog settings
INSERT INTO `app_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
  ('lgu_name', 'LGU-MAHINOG', NOW()),
  ('municipality_label', 'Mahinog, Camiguin', NOW()),
  ('mayor_name', 'REY LAWRENCE K. TAN', NOW()),
  ('mayor_title', 'Municipal Mayor', NOW()),
  ('treasurer_name', 'MARY LUSSEL S. PACTO', NOW()),
  ('treasurer_title', 'Disbursing Officer', NOW()),
  ('accountant_name', 'MUNICIPAL ACCOUNTANT', NOW()),
  ('accountant_title', 'Municipal Accountant', NOW()),
  ('hrmo_name', 'DEPARTMENT HEAD / HRMO', NOW()),
  ('hrmo_title', 'Department Head / HRMO', NOW())
ON DUPLICATE KEY UPDATE `setting_key`=`setting_key`;

-- Seed default admin account (password: admin123)
INSERT INTO `users` (`username`, `password`, `name`, `role`)
VALUES ('admin', '$2y$10$Atskwnzh7VjPZpbVWbuFd.8pu29SUgwm8ABAKkgWX0dmYvooJ7hRG', 'System Administrator', 'admin')
ON DUPLICATE KEY UPDATE `id`=`id`;
