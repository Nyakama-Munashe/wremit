<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL UNIQUE,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE recipients (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                customer_id INTEGER NOT NULL,
                name VARCHAR(255) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (customer_id, id),
                FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE transfers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                customer_id INTEGER NOT NULL,
                recipient_id INTEGER NOT NULL,
                amount DECIMAL(10, 2) NOT NULL CHECK (amount BETWEEN 10.00 AND 1000.00),
                fee DECIMAL(10, 2) NOT NULL CHECK (fee >= 2.00),
                total DECIMAL(10, 2) NOT NULL CHECK (total >= amount + fee - 0.001),
                status VARCHAR(10) NOT NULL CHECK (status IN ('PENDING', 'PAID', 'FAILED', 'CANCELLED')),
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE,
                FOREIGN KEY (customer_id, recipient_id) REFERENCES recipients (customer_id, id) ON DELETE CASCADE
            )
        SQL);

        DB::statement('CREATE INDEX transfers_status_created_at_index ON transfers (status, created_at)');
        DB::statement('CREATE INDEX transfers_customer_created_at_index ON transfers (customer_id, created_at)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS transfers');
        DB::statement('DROP TABLE IF EXISTS recipients');
        DB::statement('DROP TABLE IF EXISTS customers');
    }
};
