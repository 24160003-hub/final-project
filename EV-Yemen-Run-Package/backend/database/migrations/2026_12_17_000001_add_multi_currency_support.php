<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('currency_exchange_rates')) {
            Schema::create('currency_exchange_rates', function (Blueprint $table): void {
                $table->id();
                $table->decimal('usd_to_yer', 14, 6);
                $table->decimal('sar_to_yer', 14, 6);
                $table->dateTime('effective_at');
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->index('effective_at');
            });
        }
        // Preserve any exchange-rate history that already exists in the merged database.
        if (DB::table('currency_exchange_rates')->doesntExist()) {
            DB::table('currency_exchange_rates')->insert([
                'usd_to_yer' => 535,
                'sar_to_yer' => 141,
                'effective_at' => now(),
                'updated_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Existing car prices and station tariffs were entered as Yemeni rials
        // in the dealer/station-owner forms. Preserve the numeric values.
        if (Schema::hasTable('cars') && ! Schema::hasColumn('cars', 'price_currency')) {
            Schema::table('cars', fn (Blueprint $table) => $table->char('price_currency', 3)->default('YER'));
        }
        if (Schema::hasTable('chargers') && ! Schema::hasColumn('chargers', 'tariff_currency')) {
            Schema::table('chargers', fn (Blueprint $table) => $table->char('tariff_currency', 3)->default('YER'));
        }
        Schema::table('bookings', function (Blueprint $table): void {
            if (! Schema::hasColumn('bookings', 'deposit_original_amount')) $table->decimal('deposit_original_amount', 14, 2)->nullable();
            if (! Schema::hasColumn('bookings', 'deposit_original_currency')) $table->char('deposit_original_currency', 3)->nullable();
            if (! Schema::hasColumn('bookings', 'exchange_rate_id')) $table->unsignedBigInteger('exchange_rate_id')->nullable();
        });
        Schema::table('payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('payments', 'original_amount')) $table->decimal('original_amount', 14, 2)->nullable();
            if (! Schema::hasColumn('payments', 'original_currency')) $table->char('original_currency', 3)->nullable();
            if (! Schema::hasColumn('payments', 'exchange_rate_id')) $table->unsignedBigInteger('exchange_rate_id')->nullable();
        });
        Schema::table('wallet_transactions', function (Blueprint $table): void {
            if (! Schema::hasColumn('wallet_transactions', 'original_amount')) $table->decimal('original_amount', 14, 2)->nullable();
            if (! Schema::hasColumn('wallet_transactions', 'original_currency')) $table->char('original_currency', 3)->nullable();
            if (! Schema::hasColumn('wallet_transactions', 'exchange_rate_id')) $table->unsignedBigInteger('exchange_rate_id')->nullable();
        });
    }

    public function down(): void
    {
        // Rate history and transaction snapshots are retained on rollback.
        // This migration intentionally does not remove financial history.
    }
};
