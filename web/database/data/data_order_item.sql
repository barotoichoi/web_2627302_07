SET NAMES utf8mb4;

USE unistationary;

-- Add products to sample orders
INSERT INTO order_item (
    order_id,
    product_id,
    product_name,
    unit_price,
    quantity
)
SELECT
    o.order_id,
    p.product_id,
    p.name,
    p.price,
    sample.quantity
FROM (
    SELECT
        'UNI-TEST-001' AS order_number,
        '0.7mm Retractable Blue Ballpoint Pen' AS product_name,
        1 AS quantity

    UNION ALL

    SELECT
        'UNI-TEST-001',
        '120-Page College Ruled Notebook',
        1

    UNION ALL

    SELECT
        'UNI-TEST-002',
        'Pastel Color Highlighter Set',
        1

    UNION ALL

    SELECT
        'UNI-TEST-002',
        'Casio fx-991EX ClassWiz Scientific Calculator',
        1
) AS sample
JOIN `orders` o
    ON o.order_number = sample.order_number
JOIN product p
    ON p.name = sample.product_name
WHERE NOT EXISTS (
    SELECT 1
    FROM order_item oi
    WHERE oi.order_id = o.order_id
      AND oi.product_id = p.product_id
);