
USE unistationary;

SET NAMES utf8mb4;

INSERT INTO promotion (
    promotion_code,
    promotion_name,
    description,
    discount_type,
    discount_value,
    max_discount,
    min_order_amount,
    usage_limit,
    used_count,
    start_date,
    end_date,
    status
) VALUES
(
    'WELCOME10',
    'Welcome Discount 10%',
    'Discount 10% for new customers.',
    'percent',
    10.00,
    50000.00,
    100000.00,
    100,
    0,
    '2026-01-01',
    '2027-12-31',
    TRUE
),
(
    'SAVE20',
    'Save 20%',
    'Discount 20% for orders over 200000 VND.',
    'percent',
    20.00,
    100000.00,
    200000.00,
    50,
    0,
    '2026-01-01',
    '2027-12-31',
    TRUE
),
(
    'FIXED30000',
    'Fixed Discount 30000 VND',
    'Get 30000 VND off your order.',
    'fixed',
    30000.00,
    NULL,
    150000.00,
    200,
    0,
    '2026-01-01',
    '2027-12-31',
    TRUE
),
(
    'STUDENT15',
    'Student Discount',
    'Special discount for students.',
    'percent',
    15.00,
    70000.00,
    100000.00,
    100,
    0,
    '2026-01-01',
    '2027-12-31',
    TRUE
),
(
    'EXPIRED10',
    'Expired Promotion',
    'Promotion used for testing expired status.',
    'percent',
    10.00,
    30000.00,
    50000.00,
    100,
    0,
    '2025-01-01',
    '2025-12-31',
    FALSE
)
ON DUPLICATE KEY UPDATE
    promotion_name = VALUES(promotion_name),
    description = VALUES(description),
    discount_type = VALUES(discount_type),
    discount_value = VALUES(discount_value),
    max_discount = VALUES(max_discount),
    min_order_amount = VALUES(min_order_amount),
    usage_limit = VALUES(usage_limit),
    start_date = VALUES(start_date),
    end_date = VALUES(end_date),
    status = VALUES(status);
