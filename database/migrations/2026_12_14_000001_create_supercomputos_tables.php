<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supercomputos', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('ip_address', 45);
            $table->unsignedInteger('agent_port')->default(9100);
            $table->string('status')->default('offline'); // online, warning, offline
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('supercomputo_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supercomputo_id')->constrained('supercomputos')->cascadeOnDelete();
            $table->unsignedInteger('disks_count')->default(0);
            $table->json('disks')->nullable();
            $table->decimal('ram_total_gb', 8, 2)->default(0);
            $table->decimal('ram_used_gb', 8, 2)->default(0);
            $table->decimal('ram_percent', 5, 2)->default(0);
            $table->decimal('network_latency_ms', 8, 2)->nullable();
            $table->decimal('network_jitter_ms', 8, 2)->nullable();
            $table->decimal('network_packet_loss', 5, 2)->default(0);
            $table->decimal('network_rx_mbps', 8, 2)->default(0);
            $table->decimal('network_tx_mbps', 8, 2)->default(0);
            $table->string('network_status')->default('stable'); // stable, fluctuating, offline
            $table->json('processes')->nullable();
            $table->json('active_users')->nullable();
            $table->boolean('is_simulated')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supercomputo_metrics');
        Schema::dropIfExists('supercomputos');
    }
};
