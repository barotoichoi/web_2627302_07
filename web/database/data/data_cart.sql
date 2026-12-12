SET NAMES utf8mb4;

USE unistationary;

-- Create sample cart for customer01
INSERT INTO cart (customer_id)
SELECT c.customer_id
FROM customer c
JOIN `user` u ON u.user_id = c.user_id
WHERE u.account = 'customer01'
ON DUPLICATE KEY UPDATE
    customer_id = VALUES(customer_id);