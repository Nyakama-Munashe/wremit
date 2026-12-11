<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['customer_id', 'id']);
        });

        Schema::create('transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_id');
            $table->decimal('amount', 10, 2);
            $table->decimal('fee', 10, 2);
            $table->decimal('total', 10, 2);
            $table->string('status', 10);
            $table->timestamp('created_at')->useCurrent();
            $table->foreign(['customer_id', 'recipient_id'], 'transfers_recipient_customer_foreign')
                ->references(['customer_id', 'id'])
                ->on('recipients')
                ->cascadeOnDelete();
            $table->index(['status', 'created_at']);
            $table->index(['customer_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfers');
        Schema::dropIfExists('recipients');
        Schema::dropIfExists('customers');
    }
};
