SET NAMES utf8mb4;

USE unistationary;

CREATE TABLE IF NOT EXISTS `address` (
    address_id INT(11) NOT NULL AUTO_INCREMENT,
    customer_id INT(11) NOT NULL,
    recipient_name VARCHAR(150) DEFAULT NULL,
    recipient_phone VARCHAR(20) DEFAULT NULL,
    street_address VARCHAR(255) DEFAULT NULL,
    ward VARCHAR(100) DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    district VARCHAR(100) DEFAULT NULL,
    is_default TINYINT(1) DEFAULT NULL,

    PRIMARY KEY (address_id),
    KEY idx_address_customer (customer_id),

    CONSTRAINT fk_address_customer
        FOREIGN KEY (customer_id)
        REFERENCES `customer` (customer_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;