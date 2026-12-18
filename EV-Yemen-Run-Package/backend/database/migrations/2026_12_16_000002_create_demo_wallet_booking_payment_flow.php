<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            if (! Schema::hasColumn('bookings', 'dealer_id')) {
                $table->unsignedBigInteger('dealer_id')->nullable()->after('car_id')->index();
                $table->foreign('dealer_id', 'bookings_dealer_id_foreign')->references('user_id')->on('car_dealers')->nullOnDelete();
            }
            if (! Schema::hasColumn('bookings', 'deposit_amount')) {
                $table->decimal('deposit_amount', 12, 2)->nullable()->after('dealer_id');
            }
            if (! Schema::hasColumn('bookings', 'booking_request_key')) {
                $table->string('booking_request_key', 64)->nullable();
                $table->unique(['customer_id', 'booking_request_key'], 'bookings_customer_request_unique');
            }
            if (! Schema::hasColumn('bookings', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }
            if (! Schema::hasColumn('bookings', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
            if (! Schema::hasColumn('bookings', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable();
            }
        });

        Schema::table('payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('payments', 'customer_id')) {
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->foreign('customer_id', 'payments_customer_id_foreign')->references('user_id')->on('customers')->nullOnDelete();
            }
            if (! Schema::hasColumn('payments', 'dealer_id')) {
                $table->unsignedBigInteger('dealer_id')->nullable()->index();
                $table->foreign('dealer_id', 'payments_dealer_id_foreign')->references('user_id')->on('car_dealers')->nullOnDelete();
            }
            if (! Schema::hasColumn('payments', 'reference_number')) $table->string('reference_number', 40)->nullable()->unique();
            if (! Schema::hasColumn('payments', 'verified_at')) $table->timestamp('verified_at')->nullable();
            if (! Schema::hasColumn('payments', 'commission_amount')) $table->decimal('commission_amount', 12, 2)->nullable();
            if (! Schema::hasColumn('payments', 'dealer_amount')) $table->decimal('dealer_amount', 12, 2)->nullable();
            if (! Schema::hasColumn('payments', 'cancelled_at')) $table->timestamp('cancelled_at')->nullable();
        });

        if (! Schema::hasTable('customer_wallets')) Schema::create('customer_wallets', function (Blueprint $table): void {
            $table->id('wallet_id');
            $table->unsignedBigInteger('customer_id')->unique();
            $table->decimal('balance', 14, 2)->default(0);
            $table->decimal('reserved_balance', 14, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->timestamps();
            $table->foreign('customer_id')->references('user_id')->on('customers')->restrictOnDelete();
        });

        if (! Schema::hasTable('wallet_transactions')) Schema::create('wallet_transactions', function (Blueprint $table): void {
            $table->id('transaction_id');
            $table->unsignedBigInteger('wallet_id')->nullable()->index();
            $table->string('account_type', 32);
            $table->unsignedBigInteger('account_id')->nullable();
            $table->unsignedBigInteger('booking_id')->nullable()->index();
            $table->unsignedBigInteger('payment_id')->nullable()->index();
            $table->string('transaction_type', 40);
            $table->decimal('amount', 14, 2);
            $table->decimal('balance_before', 14, 2)->nullable();
            $table->decimal('balance_after', 14, 2)->nullable();
            $table->decimal('reserved_before', 14, 2)->nullable();
            $table->decimal('reserved_after', 14, 2)->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->string('reference_number', 40)->nullable();
            $table->string('description', 180);
            $table->timestamps();
            $table->foreign('wallet_id')->references('wallet_id')->on('customer_wallets')->restrictOnDelete();
            $table->foreign('booking_id')->references('booking_id')->on('bookings')->nullOnDelete();
            $table->foreign('payment_id')->references('payment_id')->on('payments')->nullOnDelete();
        });

        if (! Schema::hasTable('booking_payment_otps')) Schema::create('booking_payment_otps', function (Blueprint $table): void {
            $table->id('verification_id');
            $table->unsignedBigInteger('payment_id')->unique();
            $table->string('otp_hash', 255);
            $table->dateTime('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('resend_count')->default(0);
            $table->dateTime('last_sent_at');
            $table->dateTime('verified_at')->nullable();
            $table->dateTime('failed_at')->nullable();
            $table->timestamps();
            $table->foreign('payment_id')->references('payment_id')->on('payments')->cascadeOnDelete();
            $table->index(['expires_at', 'failed_at']);
        });

        // Existing customer accounts receive a zero-balance wallet. No user or
        // financial records are changed; wallets are additive and empty.
        DB::table('customers')->orderBy('user_id')->chunk(500, function ($customers): void {
            foreach ($customers as $customer) {
                DB::table('customer_wallets')->insertOrIgnore([
                    'customer_id' => $customer->user_id,
                    'balance' => 0,
                    'reserved_balance' => 0,
                    'currency' => 'USD',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('wallet_transactions') && DB::table('wallet_transactions')->exists()) {
            throw new RuntimeException('Wallet ledger contains financial history; export and handle it before rolling back this migration.');
        }
        if (Schema::hasTable('booking_payment_otps') && DB::table('booking_payment_otps')->exists()) {
            throw new RuntimeException('Payment OTP history is present; this migration cannot be rolled back safely.');
        }
        Schema::dropIfExists('booking_payment_otps');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('customer_wallets');
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropForeign('payments_customer_id_foreign');
            $table->dropForeign('payments_dealer_id_foreign');
            foreach (['customer_id', 'dealer_id', 'reference_number', 'verified_at', 'commission_amount', 'dealer_amount', 'cancelled_at'] as $column) {
                if (Schema::hasColumn('payments', $column)) $table->dropColumn($column);
            }
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign('bookings_dealer_id_foreign');
            $table->dropUnique('bookings_customer_request_unique');
            foreach (['dealer_id', 'deposit_amount', 'booking_request_key', 'created_at', 'updated_at', 'cancelled_at'] as $column) {
                if (Schema::hasColumn('bookings', $column)) $table->dropColumn($column);
            }
        });
    }
};
