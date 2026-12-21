<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('camera_downtimes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camera_id')->constrained('cameras')->cascadeOnDelete();
            $table->foreignId('dvr_id')->constrained('dvrs')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->string('failure_scope', 20)->default('camera');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['camera_id', 'ended_at']);
            $table->index(['unit_id', 'started_at']);
            $table->index(['started_at', 'ended_at']);
        });

        Schema::create('camera_monitor_runs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('checked_at');
            $table->unsignedInteger('interval_seconds')->default(300);
            $table->unsignedInteger('total_cameras')->default(0);
            $table->unsignedInteger('online_cameras')->default(0);
            $table->unsignedInteger('offline_cameras')->default(0);
            $table->unsignedInteger('avg_latency_ms')->nullable();
            $table->timestamps();

            $table->index('checked_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('camera_monitor_runs');
        Schema::dropIfExists('camera_downtimes');
    }
};
