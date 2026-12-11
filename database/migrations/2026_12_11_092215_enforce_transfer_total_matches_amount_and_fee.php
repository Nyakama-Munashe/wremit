<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE transfers ADD CONSTRAINT transfers_amount_range_check CHECK (amount BETWEEN 10.00 AND 1000.00)');
            DB::statement('ALTER TABLE transfers ADD CONSTRAINT transfers_fee_minimum_check CHECK (fee >= 2.00)');
            DB::statement("ALTER TABLE transfers ADD CONSTRAINT transfers_status_allowed_check CHECK (status IN ('PENDING', 'PAID', 'FAILED', 'CANCELLED'))");
            DB::statement('ALTER TABLE transfers ADD CONSTRAINT transfers_total_matches_amount_and_fee_check CHECK (total = amount + fee)');

            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER transfers_values_are_valid_on_insert
            BEFORE INSERT ON transfers
            FOR EACH ROW
            WHEN NEW.amount NOT BETWEEN 10.00 AND 1000.00
                OR NEW.fee < 2.00
                OR NEW.status NOT IN ('PENDING', 'PAID', 'FAILED', 'CANCELLED')
            BEGIN
                SELECT RAISE(ABORT, 'Transfer values are outside the allowed range.');
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER transfers_values_are_valid_on_update
            BEFORE UPDATE OF amount, fee, status ON transfers
            FOR EACH ROW
            WHEN NEW.amount NOT BETWEEN 10.00 AND 1000.00
                OR NEW.fee < 2.00
                OR NEW.status NOT IN ('PENDING', 'PAID', 'FAILED', 'CANCELLED')
            BEGIN
                SELECT RAISE(ABORT, 'Transfer values are outside the allowed range.');
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER transfers_total_matches_amount_and_fee_on_insert
            BEFORE INSERT ON transfers
            FOR EACH ROW
            WHEN ROUND(NEW.total * 100) != ROUND((NEW.amount + NEW.fee) * 100)
            BEGIN
                SELECT RAISE(ABORT, 'Transfer total must equal amount plus fee.');
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER transfers_total_matches_amount_and_fee_on_update
            BEFORE UPDATE OF amount, fee, total ON transfers
            FOR EACH ROW
            WHEN ROUND(NEW.total * 100) != ROUND((NEW.amount + NEW.fee) * 100)
            BEGIN
                SELECT RAISE(ABORT, 'Transfer total must equal amount plus fee.');
            END
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $dropSyntax = DB::getDriverName() === 'mysql' ? 'DROP CHECK' : 'DROP CONSTRAINT';

            foreach ([
                'transfers_amount_range_check',
                'transfers_fee_minimum_check',
                'transfers_status_allowed_check',
                'transfers_total_matches_amount_and_fee_check',
            ] as $constraint) {
                DB::statement("ALTER TABLE transfers {$dropSyntax} {$constraint}");
            }

            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS transfers_values_are_valid_on_update');
        DB::unprepared('DROP TRIGGER IF EXISTS transfers_values_are_valid_on_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS transfers_total_matches_amount_and_fee_on_update');
        DB::unprepared('DROP TRIGGER IF EXISTS transfers_total_matches_amount_and_fee_on_insert');
    }
};
