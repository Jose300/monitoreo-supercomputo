<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupercomputoMetric extends Model
{
    protected $fillable = [
        'supercomputo_id',
        'disks_count',
        'disks',
        'ram_total_gb',
        'ram_used_gb',
        'ram_percent',
        'network_latency_ms',
        'network_jitter_ms',
        'network_packet_loss',
        'network_rx_mbps',
        'network_tx_mbps',
        'network_status',
        'processes',
        'active_users',
        'is_simulated',
    ];

    protected $casts = [
        'disks' => 'array',
        'processes' => 'array',
        'active_users' => 'array',
        'is_simulated' => 'boolean',
        'ram_total_gb' => 'float',
        'ram_used_gb' => 'float',
        'ram_percent' => 'float',
        'network_latency_ms' => 'float',
        'network_jitter_ms' => 'float',
        'network_packet_loss' => 'float',
        'network_rx_mbps' => 'float',
        'network_tx_mbps' => 'float',
    ];

    public function supercomputo(): BelongsTo
    {
        return $this->belongsTo(Supercomputo::class);
    }
}
