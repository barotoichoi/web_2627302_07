SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS unistationary
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE unistationary;

CREATE TABLE IF NOT EXISTS promotion (
    promotion_id INT AUTO_INCREMENT PRIMARY KEY,
    promotion_code VARCHAR(50) NOT NULL,
    promotion_name VARCHAR(255) NOT NULL,
    description TEXT DEFAULT NULL,
    discount_type ENUM('percent', 'fixed') NOT NULL,
    discount_value DECIMAL(10, 2) NOT NULL,
    max_discount DECIMAL(10, 2) DEFAULT NULL,
    min_order_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    usage_limit INT DEFAULT NULL,
    used_count INT NOT NULL DEFAULT 0,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_promotion_code UNIQUE (promotion_code),
    CONSTRAINT chk_promotion_discount_value CHECK (discount_value >= 0),
    CONSTRAINT chk_promotion_min_order CHECK (min_order_amount >= 0),
    CONSTRAINT chk_promotion_used_count CHECK (used_count >= 0),
    CONSTRAINT chk_promotion_dates CHECK (end_date >= start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
