-- SQL dump adapted from superadmin_db.txt
CREATE DATABASE IF NOT EXISTS superadmin_db;
USE superadmin_db;

-- =========================
-- USERS TABLE
-- =========================
CREATE TABLE users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    role ENUM('Admin','Host','Guest','Owner','User') DEFAULT 'User',
    status ENUM('Active','Suspended','Pending') DEFAULT 'Active',
    verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================
-- PROPERTIES TABLE
-- =========================
CREATE TABLE properties (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    host VARCHAR(100),
    location VARCHAR(150),
    type ENUM('Apartment','Condo','House','Villa','Cabin') DEFAULT 'Apartment',
    status ENUM('active','pending','suspended') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================
-- BOOKINGS TABLE
-- =========================
CREATE TABLE bookings (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11),
    property_id INT(11),
    booking_date DATE,
    amount DECIMAL(10,2),
    status ENUM('Pending','Confirmed','Cancelled') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
);

-- =========================
-- PAYOUTS TABLE
-- =========================
CREATE TABLE payouts (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    host_id INT(11),
    amount DECIMAL(10,2),
    payout_date DATE,
    status ENUM('Pending','Completed') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (host_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =========================
-- SETTINGS TABLE (OPTIONAL)
-- =========================
CREATE TABLE settings (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE,
    setting_value TEXT
);

-- =========================
-- SAMPLE DATA
-- =========================
INSERT INTO users (name, email, role, status, verified) VALUES
('Super Admin', 'admin@condo.com', 'Admin', 'Active', 1),
('John Smith', 'john@example.com', 'Host', 'Active', 1),
('Jane Doe', 'jane@example.com', 'Guest', 'Active', 0);

INSERT INTO properties (name, host, location, type, status) VALUES
('Beachfront Villa', 'John Smith', 'Cebu City', 'Villa', 'active'),
('City Condo', 'Jane Doe', 'Manila', 'Condo', 'pending');
