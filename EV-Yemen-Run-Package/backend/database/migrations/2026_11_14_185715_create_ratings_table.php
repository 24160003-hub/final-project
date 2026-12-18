
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ratings')) {
            Schema::create('ratings', function (Blueprint $table) {

                // Rating attributes
                $table->id('rating_id');
                $table->string('rating_type', 100);
                $table->unsignedTinyInteger('number_of_stars');
                $table->date('rating_date');
                $table->text('comment')->nullable();

                // Customer: one customer can create many ratings
                $table->unsignedBigInteger('customer_id');

                $table->foreign('customer_id')
                    ->references('user_id')
                    ->on('customers')
                    ->cascadeOnDelete();

                // One rating targets one car, service provider, or station
                $table->unsignedBigInteger('car_id')->nullable();
                $table->unsignedBigInteger('service_provider_id')->nullable();
                $table->unsignedBigInteger('station_id')->nullable();

                $table->foreign('car_id')
                    ->references('car_id')
                    ->on('cars')
                    ->cascadeOnDelete();

                $table->foreign('service_provider_id')
                    ->references('user_id')
                    ->on('service_providers')
                    ->cascadeOnDelete();

                $table->foreign('station_id')
                    ->references('station_id')
                    ->on('stations')
                    ->cascadeOnDelete();
            });
        }


        // Exactly one rating target must be selected. SQLite cannot add a named
        // table constraint after creation; API validation still enforces this
        // rule in SQLite-backed test databases.
        if (DB::getDriverName() !== 'sqlite'
            && ! $this->hasCheckConstraint('ratings', 'chk_rating_single_target')) {
            DB::statement("
            ALTER TABLE ratings
            ADD CONSTRAINT chk_rating_single_target
            CHECK (
                (car_id IS NOT NULL) +
                (service_provider_id IS NOT NULL) +
                (station_id IS NOT NULL) = 1
            )
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }

    private function hasCheckConstraint(string $table, string $constraint): bool
    {
        return DB::table('information_schema.check_constraints')
            ->where('constraint_schema', DB::getDatabaseName())
            ->where('table_name', $table)
            ->where('constraint_name', $constraint)
            ->exists();
    }
};
