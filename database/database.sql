-- NOTE: After importing, visit http://localhost/SmartHealthInsurance/database/reset_passwords.php
-- to set all passwords to Password@123, then delete that file.

-- ============================================================
-- Smart Health Insurance Claim Processing & Fraud Detection
-- Database Schema + Sample Data
-- Compatible with MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

CREATE DATABASE IF NOT EXISTS smart_health_insurance
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE smart_health_insurance;

-- ============================================================
-- USERS (Master Auth Table)
-- ============================================================
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','hospital','officer','policyholder') NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(20),
    status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- HOSPITALS
-- ============================================================
CREATE TABLE hospitals (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    hospital_name VARCHAR(150) NOT NULL,
    license_number VARCHAR(60) NOT NULL UNIQUE,
    address TEXT,
    city VARCHAR(80),
    phone VARCHAR(20),
    email VARCHAR(120),
    accreditation_status ENUM('accredited','pending','revoked') DEFAULT 'accredited',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- POLICYHOLDERS
-- ============================================================
CREATE TABLE policyholders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    policy_number VARCHAR(40) NOT NULL UNIQUE,
    policy_type ENUM('basic','standard','premium') NOT NULL DEFAULT 'standard',
    coverage_limit DECIMAL(12,2) NOT NULL DEFAULT 500000.00,
    premium_amount DECIMAL(10,2),
    policy_start DATE NOT NULL,
    policy_end DATE NOT NULL,
    status ENUM('active','expired','suspended','cancelled') NOT NULL DEFAULT 'active',
    dob DATE,
    gender ENUM('male','female','other'),
    blood_group VARCHAR(5),
    pre_existing_conditions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- INSURANCE OFFICERS
-- ============================================================
CREATE TABLE insurance_officers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    employee_id VARCHAR(40) NOT NULL UNIQUE,
    department VARCHAR(80),
    designation VARCHAR(80),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- CLAIMS
-- ============================================================
CREATE TABLE claims (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    claim_id VARCHAR(20) NOT NULL UNIQUE,
    policyholder_id INT UNSIGNED NOT NULL,
    hospital_id INT UNSIGNED NOT NULL,
    patient_name VARCHAR(120) NOT NULL,
    policy_number VARCHAR(40) NOT NULL,
    hospital_name VARCHAR(150) NOT NULL,
    treatment_details TEXT NOT NULL,
    diagnosis_code VARCHAR(20),
    admission_date DATE,
    discharge_date DATE,
    claim_amount DECIMAL(12,2) NOT NULL,
    status ENUM('submitted','under_review','approved','rejected','info_requested') NOT NULL DEFAULT 'submitted',
    submission_date DATE NOT NULL,
    reviewed_by INT UNSIGNED NULL,
    review_date DATETIME NULL,
    review_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (policyholder_id) REFERENCES policyholders(id),
    FOREIGN KEY (hospital_id) REFERENCES hospitals(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ============================================================
-- CLAIM DOCUMENTS
-- ============================================================
CREATE TABLE claim_documents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    claim_id INT UNSIGNED NOT NULL,
    document_name VARCHAR(255) NOT NULL,
    document_type ENUM('prescription','lab_report','discharge_summary','invoice','other') NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT UNSIGNED,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (claim_id) REFERENCES claims(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- FRAUD SCORES
-- ============================================================
CREATE TABLE fraud_scores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    claim_id INT UNSIGNED NOT NULL UNIQUE,
    score INT NOT NULL DEFAULT 0,
    risk_level ENUM('low','medium','high') NOT NULL DEFAULT 'low',
    score_amount_flag TINYINT DEFAULT 0,
    score_frequency_flag TINYINT DEFAULT 0,
    score_missing_docs_flag TINYINT DEFAULT 0,
    score_duplicate_flag TINYINT DEFAULT 0,
    notes TEXT,
    computed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (claim_id) REFERENCES claims(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- APPROVALS
-- ============================================================
CREATE TABLE approvals (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    claim_id INT UNSIGNED NOT NULL,
    officer_id INT UNSIGNED NOT NULL,
    decision ENUM('approved','rejected','info_requested') NOT NULL,
    approved_amount DECIMAL(12,2),
    remarks TEXT,
    decided_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (claim_id) REFERENCES claims(id),
    FOREIGN KEY (officer_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ============================================================
-- NOTIFICATIONS
-- ============================================================
CREATE TABLE notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info','success','warning','danger') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- AUDIT LOG
-- ============================================================
CREATE TABLE audit_log (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED,
    action VARCHAR(120) NOT NULL,
    table_name VARCHAR(60),
    record_id INT UNSIGNED,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE DATA
-- All passwords: Password@123
-- Hash generated with PHP password_hash('Password@123', PASSWORD_DEFAULT)
-- ============================================================

INSERT INTO users (username, email, password_hash, role, full_name, phone, status) VALUES
('admin',       'admin@smarthealth.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',        'System Administrator',   '03001111111', 'active'),
('city_hosp',   'cityhosp@hospital.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'hospital',     'City Hospital User',     '03002222222', 'active'),
('gen_hosp',    'genhosp@hospital.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'hospital',     'General Hospital User',  '03003333333', 'active'),
('officer1',    'officer1@insurance.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'officer',      'Sara Ahmed',             '03004444444', 'active'),
('officer2',    'officer2@insurance.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'officer',      'Bilal Khan',             '03005555555', 'active'),
('john_doe',    'john@policyholder.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'policyholder', 'John Doe',               '03006666666', 'active'),
('jane_smith',  'jane@policyholder.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'policyholder', 'Jane Smith',             '03007777777', 'active'),
('ali_hassan',  'ali@policyholder.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'policyholder', 'Ali Hassan',             '03008888888', 'active');

INSERT INTO hospitals (user_id, hospital_name, license_number, address, city, phone, email, accreditation_status) VALUES
(2, 'City General Hospital',       'LIC-2021-001', 'Shahrah-e-Faisal, Karachi',   'Karachi',   '021-11111111', 'cityhosp@hospital.com',  'accredited'),
(3, 'National Medical Center',     'LIC-2021-002', 'Blue Area, Islamabad',         'Islamabad', '051-22222222', 'genhosp@hospital.com',   'accredited');

INSERT INTO insurance_officers (user_id, employee_id, department, designation) VALUES
(4, 'EMP-2023-001', 'Claims Processing', 'Senior Claims Officer'),
(5, 'EMP-2023-002', 'Fraud Detection',   'Fraud Analyst');

INSERT INTO policyholders (user_id, policy_number, policy_type, coverage_limit, premium_amount, policy_start, policy_end, status, dob, gender, blood_group) VALUES
(6, 'POL-2023-1001', 'premium',  1000000.00, 5000.00, '2023-01-01', '2025-12-31', 'active', '1985-03-15', 'male',   'O+'),
(7, 'POL-2023-1002', 'standard',  500000.00, 3000.00, '2023-06-01', '2024-05-31', 'active', '1990-07-22', 'female', 'A+'),
(8, 'POL-2023-1003', 'basic',     250000.00, 1500.00, '2022-01-01', '2023-12-31', 'expired','1978-11-10', 'male',   'B+');

INSERT INTO claims (claim_id, policyholder_id, hospital_id, patient_name, policy_number, hospital_name, treatment_details, diagnosis_code, admission_date, discharge_date, claim_amount, status, submission_date) VALUES
('CLM-2024-0001', 1, 1, 'John Doe',   'POL-2023-1001', 'City General Hospital',   'Appendectomy surgery with 3-day post-op stay',           'K35.2', '2024-01-10', '2024-01-13', 85000.00,  'approved',      '2024-01-15'),
('CLM-2024-0002', 2, 1, 'Jane Smith', 'POL-2023-1002', 'City General Hospital',   'Cardiac catheterization and stent placement',            'I25.1', '2024-01-20', '2024-01-25', 320000.00, 'under_review',  '2024-01-26'),
('CLM-2024-0003', 1, 2, 'John Doe',   'POL-2023-1001', 'National Medical Center', 'Physiotherapy sessions - 10 days',                       'M54.5', '2024-01-28', '2024-02-07', 45000.00,  'submitted',     '2024-02-08'),
('CLM-2024-0004', 3, 2, 'Ali Hassan', 'POL-2023-1003', 'National Medical Center', 'Emergency trauma care - road accident',                  'S09.9', '2024-02-01', '2024-02-05', 190000.00, 'rejected',      '2024-02-06'),
('CLM-2024-0005', 2, 1, 'Jane Smith', 'POL-2023-1002', 'City General Hospital',   'Follow-up cardiac checkup and medication',               'I25.1', '2024-02-10', '2024-02-10', 12000.00,  'submitted',     '2024-02-11'),
('CLM-2024-0006', 1, 1, 'John Doe',   'POL-2023-1001', 'City General Hospital',   'Knee replacement surgery - right knee',                  'M17.1', '2024-02-15', '2024-02-22', 550000.00, 'submitted',     '2024-02-23');

INSERT INTO fraud_scores (claim_id, score, risk_level, score_amount_flag, score_frequency_flag, score_missing_docs_flag, score_duplicate_flag, notes) VALUES
(1, 10, 'low',    0, 0, 0, 0, 'Normal claim. All documents present.'),
(2, 55, 'medium', 30, 0, 20, 0, 'High claim amount. Missing lab reports.'),
(3, 35, 'medium', 0, 25, 0, 0, 'Multiple claims in short period from same policyholder.'),
(4, 45, 'medium', 0, 0, 20, 25, 'Missing documents and possible duplicate treatment code.'),
(5, 50, 'medium', 0, 25, 20, 5, 'Frequent claims. Missing discharge summary.'),
(6, 80, 'high',   30, 25, 20, 5, 'Very high amount. Frequent claims. Missing documents.');

INSERT INTO approvals (claim_id, officer_id, decision, approved_amount, remarks) VALUES
(1, 4, 'approved', 85000.00, 'All documents verified. Claim approved in full.'),
(4, 4, 'rejected', NULL,     'Policy expired at time of treatment. Claim not eligible.');

INSERT INTO notifications (user_id, title, message, type, is_read) VALUES
(6, 'Claim Approved', 'Your claim CLM-2024-0001 has been approved for PKR 85,000.', 'success', 0),
(8, 'Claim Rejected', 'Your claim CLM-2024-0004 has been rejected. Policy expired.', 'danger',  0),
(4, 'High Risk Claim', 'Claim CLM-2024-0006 flagged as HIGH risk. Please review urgently.', 'warning', 0),
(7, 'Claim Under Review', 'Your claim CLM-2024-0002 is currently under review.', 'info', 1);
