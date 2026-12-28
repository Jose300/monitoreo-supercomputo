<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Supercomputo extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'ip_address',
        'agent_port',
        'description',
        'cpu_info',
        'gpu_info',
        'ram_type',
        'status',
        'last_seen_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];

    public function metrics(): HasMany
    {
        return $this->hasMany(SupercomputoMetric::class);
    }

    public function latestMetric(): HasOne
    {
        return $this->hasOne(SupercomputoMetric::class)->latestOfMany();
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(SupercomputoAlert::class)->latest();
    }
}
