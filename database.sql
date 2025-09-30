-- ===============================================
-- Protech Billing System Database Schema (MySQL)
-- ===============================================

-- 1. DATABASE CREATION
-- Drop the database if it exists (for clean setup)
DROP DATABASE IF EXISTS protech_billing_db;
CREATE DATABASE protech_billing_db;
USE protech_billing_db;

-- 2. TABLE CREATION

-- 2.1. Admin Accounts (For System Access)
-- IMPORTANT: Passwords should always be stored as secure hashes (e.g., using Argon2 or bcrypt).
-- The hash below is a placeholder simulation for the password 'Pro'.
CREATE TABLE admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL COMMENT 'Store secure password hash here',
    email VARCHAR(100),
    last_login DATETIME
);

-- 2.2. Package Profiles (Hotspot and PPPoE service plans)
CREATE TABLE packages (
    package_id VARCHAR(10) PRIMARY KEY COMMENT 'e.g., 1hr, m10',
    name VARCHAR(100) NOT NULL,
    rate_limit VARCHAR(50) NOT NULL COMMENT 'e.g., 10M/5M',
    service_type ENUM('Hotspot', 'PPPoE', 'System') NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    validity_days INT DEFAULT NULL COMMENT 'Optional: For time-based vouchers/packages'
);

-- 2.3. Customer Accounts (Registered Users)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    -- In a real system, password would be managed by RADIUS or stored as a hash
    password_placeholder VARCHAR(100) NOT NULL COMMENT 'Password for RADIUS/PPPoE client',
    email VARCHAR(100) NULL,
    status ENUM('Active', 'Suspended', 'Inactive') NOT NULL DEFAULT 'Active',
    package_id VARCHAR(10) NOT NULL,
    service_type ENUM('Hotspot', 'PPPoE', 'System') NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (package_id) REFERENCES packages(package_id)
);

-- 2.4. Hotspot Voucher Codes
CREATE TABLE vouchers (
    voucher_code VARCHAR(15) PRIMARY KEY COMMENT 'The 8-character generated code',
    package_id VARCHAR(10) NOT NULL,
    status ENUM('Active', 'Used', 'Expired') NOT NULL DEFAULT 'Active',
    generated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    used_by_user_id INT NULL COMMENT 'Link to the user who consumed the voucher',
    used_at DATETIME NULL,
    FOREIGN KEY (package_id) REFERENCES packages(package_id),
    FOREIGN KEY (used_by_user_id) REFERENCES users(user_id)
);

-- 2.5. Transactions/Revenue Tracking
CREATE TABLE transactions (
    transaction_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL COMMENT 'User who paid for the service (if not voucher)',
    package_id VARCHAR(10) NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_method VARCHAR(50) COMMENT 'e.g., M-Pesa, Cash, Card',
    transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (package_id) REFERENCES packages(package_id)
);

-- 2.6. System and Administrative Action Logs (Audit Trail)
CREATE TABLE system_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    admin_username VARCHAR(50) NOT NULL COMMENT 'Admin who performed the action',
    action_performed TEXT NOT NULL,
    severity ENUM('INFO', 'WARN', 'ERROR') NOT NULL DEFAULT 'INFO'
);


-- 3. INITIAL DATA INSERTS

-- 3.1. Admin User
-- Insert the specified admin user: 'Protech' / 'Pro' (using a placeholder hash)
INSERT INTO admins (username, password_hash, email, last_login) VALUES
('Protech', '$2a$10$T1K7.gJbXyN3hGZ5vC.Q.u.kS7d0l1u.d.D/0JvN7f.L8K', 'admin@protech.com', NOW());

-- 3.2. Packages
INSERT INTO packages (package_id, name, rate_limit, service_type, price, validity_days) VALUES
('1hr', '1 Hour - Basic', '512k/512k', 'Hotspot', 0.50, 1),
('1day', '1 Day - Standard', '2M/1M', 'Hotspot', 2.00, 7),
('1week', '1 Week - Premium', '5M/2M', 'Hotspot', 5.00, 30),
('m10', 'Monthly 10Mbps', '10M/5M', 'PPPoE', 20.00, NULL),
('mUnl', 'Monthly Unlimited', '100M/50M', 'PPPoE', 50.00, NULL);

-- 3.3. Registered Users
INSERT INTO users (username, password_placeholder, email, status, package_id, service_type) VALUES
('jdoe', 'password123', 'jdoe@mail.com', 'Suspended', '1hr', 'Hotspot'),
('tech_user_1', 'mikrotik_pw', 'tech1@company.com', 'Active', 'm10', 'PPPoE'),
('customer_Z', 'simplepass', 'z@test.com', 'Active', '1day', 'Hotspot'),
('old_acc', 'p22', 'old@user.net', 'Inactive', 'm10', 'PPPoE');

-- 3.4. Vouchers
INSERT INTO vouchers (voucher_code, package_id, status) VALUES
('VCCode123', '1hr', 'Active'),
('VCCode456', '1day', 'Used'); -- This voucher status would need updating after user insertion

-- 3.5. System Logs (Initial Log)
INSERT INTO system_logs (admin_username, action_performed) VALUES
('SYSTEM', 'Database schema created and initial data loaded.');

-- ===============================================
-- END OF SCRIPT
-- ===============================================
