<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('report_events', function (Blueprint $table): void {
            $table->bigIncrements('event_id');
            $table->string('event_type', 40);
            $table->string('element_type', 30);
            $table->unsignedBigInteger('element_id')->default(0);
            $table->string('region', 120)->nullable();
            $table->timestamps();
            $table->index(['event_type', 'created_at']);
            $table->index(['element_type', 'element_id', 'created_at']);
            $table->index(['region', 'created_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('report_events'); }
};
