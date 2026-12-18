<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('station_documents')) {
            Schema::create('station_documents', function (Blueprint $table) {
                $table->id('station_document_id');
                $table->unsignedBigInteger('station_id');
                $table->string('document_type', 120);
                $table->string('document_name', 255)->nullable();
                $table->string('document_link', 2048);
                $table->string('review_status', 30)->default('pending');
                $table->date('submission_date');
                $table->timestamps();
                $table->foreign('station_id')
                    ->references('station_id')
                    ->on('stations')
                    ->cascadeOnDelete();
                $table->index(['station_id', 'review_status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('station_documents');
    }
};
