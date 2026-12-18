
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admins')) {
            Schema::create('admins', function (Blueprint $table) {
                $table->unsignedBigInteger('admin_id')->primary();

                $table->string('permission_level', 50);

                $table->foreign('admin_id')
                    ->references('id')
                    ->on('users');
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
