SET NAMES utf8mb4;

USE unistationary;

CREATE TABLE IF NOT EXISTS customer_promotion (
    customer_promotion_id INT(11) NOT NULL AUTO_INCREMENT,
    customer_id INT(11) NOT NULL,
    promotion_id INT(11) NOT NULL,
    points_spent INT(11) NOT NULL DEFAULT 0,
    is_used TINYINT(1) NOT NULL DEFAULT 0,
    order_id INT(11) DEFAULT NULL,
    redeemed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    used_at TIMESTAMP NULL DEFAULT NULL,

    PRIMARY KEY (customer_promotion_id),
    KEY idx_cp_customer (customer_id),
    KEY idx_cp_promotion (promotion_id),

    CONSTRAINT fk_cp_customer
        FOREIGN KEY (customer_id) REFERENCES customer(customer_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_cp_promotion
        FOREIGN KEY (promotion_id) REFERENCES promotion(promotion_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_cp_order
        FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
