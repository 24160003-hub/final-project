<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'showroom_phone' => fn (Blueprint $table) => $table->string('showroom_phone', 30)->nullable(),
            'license_number' => fn (Blueprint $table) => $table->string('license_number')->nullable(),
            'latitude' => fn (Blueprint $table) => $table->decimal('latitude', 10, 7)->nullable(),
            'longitude' => fn (Blueprint $table) => $table->decimal('longitude', 10, 7)->nullable(),
            'image_path' => fn (Blueprint $table) => $table->string('image_path')->nullable(),
        ];
        foreach ($columns as $column => $add) {
            if (! Schema::hasColumn('showrooms', $column)) {
                Schema::table('showrooms', fn (Blueprint $table) => $add($table));
            }
        }

        if (! Schema::hasTable('showroom_documents')) {
            Schema::create('showroom_documents', function (Blueprint $table): void {
                $table->bigIncrements('showroom_document_id');
                $table->unsignedBigInteger('showroom_id');
                $table->string('document_type', 60);
                $table->string('file_path');
                $table->string('original_name')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->foreign('showroom_id')->references('showroom_id')->on('showrooms')->cascadeOnDelete();
                $table->index(['showroom_id', 'document_type']);
            });
        }
    }

    public function down(): void
    {
        // Retain branch details and uploaded documents during rollback.
    }
};
