
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS unistationary
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE unistationary;

CREATE TABLE IF NOT EXISTS orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) NOT NULL,
    customer_id INT DEFAULT NULL,
    promotion_id INT DEFAULT NULL,

    discount_amount DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    order_note TEXT DEFAULT NULL,

    delivery_method ENUM('standard', 'express') NOT NULL,
    payment_method ENUM('cod', 'bank_transfer', 'e_wallet') NOT NULL,

    shipping_phone VARCHAR(20) NOT NULL,
    shipping_address VARCHAR(255) NOT NULL,
    shipping_ward VARCHAR(100) DEFAULT NULL,
    shipping_district VARCHAR(100) DEFAULT NULL,
    shipping_city VARCHAR(100) DEFAULT NULL,

    subtotal DECIMAL(15, 2) NOT NULL,
    shipping_fee DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(15, 2) NOT NULL,

    order_status ENUM(
        'pending',
        'confirmed',
        'processing',
        'shipped',
        'delivered',
        'cancelled'
    ) NOT NULL DEFAULT 'pending',

    payment_status ENUM(
        'unpaid',
        'paid',
        'failed',
        'refunded'
    ) NOT NULL DEFAULT 'unpaid',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_order_number UNIQUE (order_number),

    CONSTRAINT fk_orders_customer
        FOREIGN KEY (customer_id) REFERENCES customer(customer_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_orders_promotion
        FOREIGN KEY (promotion_id) REFERENCES promotion(promotion_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT chk_orders_discount
        CHECK (discount_amount >= 0),

    CONSTRAINT chk_orders_subtotal
        CHECK (subtotal >= 0),

    CONSTRAINT chk_orders_shipping_fee
        CHECK (shipping_fee >= 0),

    CONSTRAINT chk_orders_total
        CHECK (total_amount >= 0)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE orders
    MODIFY COLUMN customer_id INT DEFAULT NULL;
