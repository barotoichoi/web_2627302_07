SET NAMES utf8mb4;

USE unistationary;

CREATE TABLE IF NOT EXISTS `point_transaction` (
    transaction_id INT(11) NOT NULL AUTO_INCREMENT,
    customer_id INT(11) NOT NULL,
    order_id INT(11) DEFAULT NULL,
    points INT(11) NOT NULL,
    balance_after INT(11) NOT NULL,
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (transaction_id),
    KEY idx_point_customer (customer_id),
    KEY idx_point_order (order_id),

    CONSTRAINT fk_point_customer
        FOREIGN KEY (customer_id)
        REFERENCES `customer` (customer_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;