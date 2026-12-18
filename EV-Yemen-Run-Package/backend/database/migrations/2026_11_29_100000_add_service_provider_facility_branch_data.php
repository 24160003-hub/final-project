<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table): void {
            $table->string('facility_phone', 30)->nullable();
            $table->string('license_number', 100)->nullable();
            $table->text('facility_image_path')->nullable();
        });

        Schema::create('facility_documents', function (Blueprint $table): void {
            $table->id('facility_document_id');
            $table->unsignedBigInteger('facility_id');
            $table->string('document_type', 100);
            $table->text('document_link');
            $table->string('original_name', 255);
            $table->date('submission_date');
            $table->timestamps();

            $table->foreign('facility_id')
                ->references('facility_id')
                ->on('facilities')
                ->cascadeOnDelete();
            $table->unique(['facility_id', 'document_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_documents');

        Schema::table('facilities', function (Blueprint $table): void {
            $table->dropColumn([
                'facility_phone',
                'license_number',
                'facility_image_path',
            ]);
        });
    }
};
