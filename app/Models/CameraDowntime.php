<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CameraDowntime extends Model
{
    public const SCOPE_CAMERA = 'camera';

    public const SCOPE_DVR = 'dvr';

    protected $fillable = [
        'camera_id',
        'dvr_id',
        'unit_id',
        'started_at',
        'ended_at',
        'duration_seconds',
        'failure_scope',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'duration_seconds' => 'integer',
        ];
    }

    public function camera(): BelongsTo
    {
        return $this->belongsTo(Camera::class);
    }

    public function dvr(): BelongsTo
    {
        return $this->belongsTo(Dvr::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function isOngoing(): bool
    {
        return $this->ended_at === null;
    }

    public function overlapSeconds(Carbon $from, Carbon $to, ?Carbon $now = null): int
    {
        $effectiveEnd = $this->ended_at ?? ($now ?? now());
        $start = $this->started_at->greaterThan($from) ? $this->started_at : $from;
        $end = $effectiveEnd->lessThan($to) ? $effectiveEnd : $to;

        if ($end->lessThanOrEqualTo($start)) {
            return 0;
        }

        return (int) $start->diffInSeconds($end);
    }

    public static function formatDuration(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0 detik';
        }

        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        $parts = [];
        if ($days > 0) {
            $parts[] = $days.' hari';
        }
        if ($hours > 0) {
            $parts[] = $hours.' jam';
        }
        if ($minutes > 0) {
            $parts[] = $minutes.' menit';
        }
        if (empty($parts) && $secs > 0) {
            $parts[] = $secs.' detik';
        }

        return implode(' ', array_slice($parts, 0, 2));
    }
}
