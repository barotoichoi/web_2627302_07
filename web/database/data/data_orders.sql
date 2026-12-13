SET NAMES utf8mb4;

USE unistationary;

-- Create sample orders for customer01
INSERT INTO `orders` (
    order_number,
    customer_id,
    promotion_id,
    discount_amount,
    order_note,
    delivery_method,
    payment_method,
    shipping_phone,
    shipping_address,
    shipping_ward,
    shipping_district,
    shipping_city,
    subtotal,
    shipping_fee,
    total_amount,
    order_status,
    payment_status
)
SELECT
    sample.order_number,
    c.customer_id,
    NULL,
    0.00,
    sample.order_note,
    sample.delivery_method,
    sample.payment_method,
    '0900000002',
    '123 Nguyen Trai',
    'Phuong Ben Thanh',
    'Quan 1',
    'Ho Chi Minh',
    sample.subtotal,
    0.00,
    sample.subtotal,
    sample.order_status,
    sample.payment_status
FROM customer c
JOIN `user` u ON u.user_id = c.user_id
JOIN (
    SELECT
        'UNI-TEST-001' AS order_number,
        'Sample completed order' AS order_note,
        'standard' AS delivery_method,
        'cod' AS payment_method,
        138000.00 AS subtotal,
        'delivered' AS order_status,
        'paid' AS payment_status

    UNION ALL

    SELECT
        'UNI-TEST-002',
        'Sample processing order',
        'express',
        'bank_transfer',
        912000.00,
        'processing',
        'unpaid'
) AS sample
WHERE u.account = 'customer01'
ON DUPLICATE KEY UPDATE
    order_note = VALUES(order_note),
    order_status = VALUES(order_status),
    payment_status = VALUES(payment_status);