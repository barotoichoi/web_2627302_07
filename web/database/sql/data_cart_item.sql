SET NAMES utf8mb4;

USE unistationary;

-- Add sample products to customer01's cart
INSERT INTO cart_item (
    cart_id,
    product_id,
    quantity
)
SELECT
    c.cart_id,
    p.product_id,
    sample.quantity
FROM cart c
JOIN customer cu ON cu.customer_id = c.customer_id
JOIN `user` u ON u.user_id = cu.user_id
JOIN (
    SELECT '0.7mm Retractable Blue Ballpoint Pen' AS product_name, 2 AS quantity
    UNION ALL
    SELECT '120-Page College Ruled Notebook', 1
    UNION ALL
    SELECT 'Dust-Free Soft White PVC Eraser', 3
) AS sample
JOIN product p ON p.name = sample.product_name
WHERE u.account = 'customer01'
ON DUPLICATE KEY UPDATE
    quantity = VALUES(quantity);