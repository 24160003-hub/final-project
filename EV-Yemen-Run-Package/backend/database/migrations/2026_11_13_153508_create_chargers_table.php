
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('chargers')) {
            Schema::create('chargers', function (Blueprint $table) {

                // Composite Primary Key
                $table->unsignedBigInteger('station_id');
                $table->unsignedBigInteger('charger_id');

                // Charger Attributes
                $table->decimal('charger_capacity', 8, 2);
                $table->string('charger_type', 100);
                $table->string('charger_status', 30);

                // Composite Primary Key
                $table->primary(['station_id', 'charger_id']);

                // Station Relationship
                $table->foreign('station_id')
                    ->references('station_id')
                    ->on('stations')
                    ->cascadeOnDelete();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('chargers');
    }
};
