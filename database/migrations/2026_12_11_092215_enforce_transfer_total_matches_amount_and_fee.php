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
        DB::unprepared('DROP TRIGGER IF EXISTS transfers_total_matches_amount_and_fee_on_update');
        DB::unprepared('DROP TRIGGER IF EXISTS transfers_total_matches_amount_and_fee_on_insert');
    }
};
