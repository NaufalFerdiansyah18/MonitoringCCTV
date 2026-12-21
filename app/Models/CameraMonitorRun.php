<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CameraMonitorRun extends Model
{
    protected $fillable = [
        'checked_at',
        'interval_seconds',
        'total_cameras',
        'online_cameras',
        'offline_cameras',
        'avg_latency_ms',
    ];

    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'interval_seconds' => 'integer',
            'total_cameras' => 'integer',
            'online_cameras' => 'integer',
            'offline_cameras' => 'integer',
            'avg_latency_ms' => 'integer',
        ];
    }
}
