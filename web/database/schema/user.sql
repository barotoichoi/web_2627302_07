SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS unistationary CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE unistationary;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    account VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    full_name VARCHAR(150) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    full_name VARCHAR(150) DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tai khoan admin mau: admin@unistationery.vn / Admin@123
INSERT IGNORE INTO users (account, password_hash, role)
VALUES ('admin@unistationery.vn', '$2y$10$Vy.lokK18jVAaYN2xESe..dNc7Z9okUKp2qId1sFuU011sAvPQcs2', 'admin');
INSERT IGNORE INTO admin (user_id, full_name)
SELECT user_id, 'Administrator' FROM users WHERE account = 'admin@unistationery.vn';
