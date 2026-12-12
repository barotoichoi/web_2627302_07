SET NAMES utf8mb4;

USE unistationary;

CREATE TABLE IF NOT EXISTS `customer` (
    customer_id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    loyalty_points INT(11) NOT NULL DEFAULT 0,

    PRIMARY KEY (customer_id),
    UNIQUE KEY uq_customer_user (user_id),

    CONSTRAINT fk_customer_user
        FOREIGN KEY (user_id)
        REFERENCES `user` (user_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;