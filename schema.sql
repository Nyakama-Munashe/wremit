-- SQLite schema for the Wiremit transfer service. Run against a new database.
PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

CREATE TABLE customers (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE recipients (
    id INTEGER PRIMARY KEY,
    customer_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    payout_method TEXT NOT NULL CHECK (payout_method IN ('BANK_TRANSFER', 'MOBILE_MONEY', 'CASH_PICKUP')),
    account_details JSON NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (customer_id, id),
    FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
);

CREATE TABLE transfers (
    id INTEGER PRIMARY KEY,
    customer_id INTEGER NOT NULL,
    recipient_id INTEGER NOT NULL,
    amount DECIMAL(10, 2) NOT NULL CHECK (amount BETWEEN 10.00 AND 1000.00),
    fee DECIMAL(10, 2) NOT NULL CHECK (fee >= 2.00),
    total DECIMAL(10, 2) NOT NULL CHECK (ROUND(total * 100) = ROUND((amount + fee) * 100)),
    status TEXT NOT NULL CHECK (status IN ('PENDING', 'PAID', 'FAILED', 'CANCELLED')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id, recipient_id) REFERENCES recipients (customer_id, id) ON DELETE CASCADE
);

CREATE INDEX transfers_status_created_at_index ON transfers (status, created_at);
CREATE INDEX transfers_customer_created_at_index ON transfers (customer_id, created_at);

INSERT INTO customers (id, name, email) VALUES
    (1, 'Amina Dube', 'amina@example.test'),
    (2, 'Tariro Moyo', 'tariro@example.test'),
    (3, 'Kuda Ncube', 'kuda@example.test');

INSERT INTO recipients (id, customer_id, name, payout_method, account_details) VALUES
    (1, 1, 'Rudo Dube', 'BANK_TRANSFER', '{"bankName":"Demo Bank","accountName":"Rudo Dube","accountNumber":"0001234567","branchCode":"0001"}'),
    (2, 1, 'Munashe Dube', 'MOBILE_MONEY', '{"provider":"Demo Mobile","phoneNumber":"+263771000002"}'),
    (3, 2, 'Tendai Moyo', 'CASH_PICKUP', '{"pickupNetwork":"Demo Pickup Network","phoneNumber":"+263771000003"}'),
    (4, 2, 'Nyasha Moyo', 'BANK_TRANSFER', '{"bankName":"Demo Bank","accountName":"Nyasha Moyo","accountNumber":"0001234564","branchCode":"0002"}');

INSERT INTO transfers (customer_id, recipient_id, amount, fee, total, status, created_at) VALUES
    (1, 1, 10.00, 2.00, 12.00, 'PENDING', datetime('now', '-2 hours')),
    (1, 2, 50.00, 2.00, 52.00, 'PAID', datetime('now', '-1 day')),
    (1, 1, 100.00, 3.00, 103.00, 'FAILED', datetime('now', '-3 days')),
    (1, 2, 66.67, 2.00, 68.67, 'CANCELLED', datetime('now', '-5 days')),
    (1, 1, 1000.00, 30.00, 1030.00, 'PENDING', datetime('now', '-7 days')),
    (2, 3, 100.00, 3.00, 103.00, 'PENDING', datetime('now', '-30 minutes')),
    (2, 4, 50.00, 2.00, 52.00, 'PAID', datetime('now', '-2 days')),
    (2, 3, 1000.00, 30.00, 1030.00, 'FAILED', datetime('now', '-4 days')),
    (2, 4, 10.00, 2.00, 12.00, 'CANCELLED', datetime('now', '-6 days')),
    (2, 3, 66.67, 2.00, 68.67, 'PENDING', datetime('now', '-8 days'));

COMMIT;
