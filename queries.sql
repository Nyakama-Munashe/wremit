-- (a) Pending transfers older than one hour, with both parties' names.
SELECT
    t.id,
    c.name AS customer_name,
    r.name AS recipient_name,
    t.amount,
    t.fee,
    t.total,
    t.created_at
FROM transfers AS t
JOIN customers AS c ON c.id = t.customer_id
JOIN recipients AS r ON r.id = t.recipient_id AND r.customer_id = t.customer_id
WHERE t.status = 'PENDING'
  AND t.created_at < datetime('now', '-1 hour')
ORDER BY t.created_at ASC;

-- (b) Principal amount and fees sent by each customer this calendar month,
-- ranked by principal amount sent.
SELECT
    c.id AS customer_id,
    c.name AS customer_name,
    COALESCE(SUM(t.amount), 0) AS total_amount,
    COALESCE(SUM(t.fee), 0) AS total_fees
FROM customers AS c
LEFT JOIN transfers AS t
    ON t.customer_id = c.id
   AND strftime('%Y-%m', t.created_at) = strftime('%Y-%m', 'now')
GROUP BY c.id, c.name
ORDER BY total_amount DESC, c.id ASC;

-- (c) Customers who have never sent a transfer.
SELECT c.id, c.name, c.email
FROM customers AS c
LEFT JOIN transfers AS t ON t.customer_id = c.id
WHERE t.id IS NULL
ORDER BY c.id;
