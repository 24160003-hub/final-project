<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_providers', function (Blueprint $table): void {
            $table->boolean('is_available')->default(true);
            $table->json('notification_preferences')->nullable();
            $table->boolean('settings_initialized')->default(false);
        });

        Schema::table('documents', function (Blueprint $table): void {
            $table->string('original_name', 255)->nullable();
        });

        DB::table('documents')->whereNull('original_name')
            ->orderBy('document_id')->chunkById(200, function ($documents): void {
                foreach ($documents as $document) {
                    DB::table('documents')
                        ->where('document_id', $document->document_id)
                        ->update([
                            'original_name' => basename(str_replace('\\', '/', $document->document_link)),
                        ]);
                }
            }, 'document_id');
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table): void {
            $table->dropColumn('original_name');
        });

        Schema::table('service_providers', function (Blueprint $table): void {
            $table->dropColumn(['is_available', 'notification_preferences']);
        });
    }
};
