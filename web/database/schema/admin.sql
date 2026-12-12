SET NAMES utf8mb4;

USE unistationary;

CREATE TABLE IF NOT EXISTS `admin` (
    admin_id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (admin_id),
    UNIQUE KEY uq_admin_user (user_id),

    CONSTRAINT fk_admin_user
        FOREIGN KEY (user_id)
        REFERENCES `user` (user_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;