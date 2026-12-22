<?php

namespace App\Services;

use App\Models\Camera;
use App\Models\CameraDowntime;
use App\Models\CameraMonitorRun;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Susun ringkasan laporan uptime/downtime mingguan sesuai hak akses pengguna.
     *
     * @return array<string, mixed>
     */
    public function build(
        User $user,
        Carbon $from,
        Carbon $to,
        ?int $unitId = null,
        string $kategori = '',
        string $scope = '',
        ?int $cameraId = null
    ): array {
        $allowedUnits = $user->allowedUnits()
            ->sortBy([['kategori', 'asc'], ['nama', 'asc']])
            ->values();

        $allowedUnitIds = $allowedUnits->pluck('id')->all();

        $targetUnitIds = $allowedUnitIds;
        if ($unitId !== null) {
            abort_unless(in_array($unitId, $allowedUnitIds, true), 403);
            $targetUnitIds = [$unitId];
        }

        // Ambil kamera dalam cakupan unit yang dipilih agar daftar Kategori & Lokasi selalu sinkron dengan Unit Operasional
        $unitCameras = Camera::query()
            ->with(['dvr.unit'])
            ->whereHas('dvr', fn ($q) => $q->whereIn('unit_id', $targetUnitIds))
            ->orderBy('channel')
            ->get()
            ->sortBy([
                fn ($c) => $c->dvr->unit->nama,
                fn ($c) => $c->dvr->id,
                fn ($c) => $c->channel,
            ])
            ->values();

        $cameraKategoris = $unitCameras
            ->pluck('kategori')
            ->filter(fn ($v) => $v !== null && trim((string) $v) !== '')
            ->unique()
            ->sort()
            ->values();

        if ($kategori !== '' && ! $cameraKategoris->contains($kategori)) {
            $kategori = '';
        }

        $availableCameras = $kategori !== ''
            ? $unitCameras->where('kategori', $kategori)->values()
            : $unitCameras;

        if ($cameraId !== null && ! $availableCameras->contains('id', $cameraId)) {
            $cameraId = null;
        }

        $cameras = $cameraId !== null
            ? $availableCameras->where('id', $cameraId)->values()
            : $availableCameras;

        $cameraIds = $cameras->pluck('id')->all();

        // Hitung rentang waktu monitoring nyata dari heartbeat cctv:monitor
        $runs = CameraMonitorRun::query()
            ->whereBetween('checked_at', [$from, $to])
            ->orderBy('checked_at')
            ->get();

        $monitoredSeconds = 0;
        $lastCheckedAt = null;
        $avgSystemLatency = null;
        // Jika belum ada cek pada periode ini, jangan menghitung durasi palsu untuk insiden yang belum ditutup
        $effectiveNow = $from->copy();

        if ($runs->isNotEmpty()) {
            /** @var CameraMonitorRun $firstRun */
            $firstRun = $runs->first();
            /** @var CameraMonitorRun $lastRun */
            $lastRun = $runs->last();

            $windowStart = $from->greaterThan($firstRun->checked_at) ? $from : $firstRun->checked_at;
            $lastCoveredEnd = $lastRun->checked_at->copy()->addSeconds($lastRun->interval_seconds);
            $windowEnd = $to->lessThan($lastCoveredEnd) ? $to : $lastCoveredEnd;

            $monitoredSeconds = max(60, (int) $windowStart->diffInSeconds($windowEnd));
            $effectiveNow = $windowEnd;
            $lastCheckedAt = $lastRun->checked_at;

            $latencies = $runs->pluck('avg_latency_ms')->filter(fn ($v) => $v !== null);
            if ($latencies->isNotEmpty()) {
                $avgSystemLatency = (int) round($latencies->avg());
            }
        }

        // Ambil seluruh kejadian downtime pada rentang [$from, $to] untuk perhitungan Uptime yang akurat
        $allIncidents = CameraDowntime::query()
            ->with(['camera', 'dvr', 'unit'])
            ->whereIn('camera_id', empty($cameraIds) ? [-1] : $cameraIds)
            ->where('started_at', '<=', $to)
            ->where(function ($q) use ($from) {
                $q->whereNull('ended_at')->orWhere('ended_at', '>=', $from);
            })
            ->orderByDesc('started_at')
            ->get();

        // Filter Jenis Gangguan hanya menyaring tabel riwayat insiden agar nilai Uptime kamera tetap akurat
        $incidents = in_array($scope, [CameraDowntime::SCOPE_CAMERA, CameraDowntime::SCOPE_DVR], true)
            ? $allIncidents->where('failure_scope', $scope)->values()
            : $allIncidents;

        // Kelompokkan seluruh insiden per kamera untuk statistik kesiapan (Uptime)
        $incidentsByCamera = $allIncidents->groupBy('camera_id');

        $camerasSummary = $cameras->map(function (Camera $camera) use ($incidentsByCamera, $from, $to, $effectiveNow, $monitoredSeconds) {
            /** @var Collection<int, CameraDowntime> $camIncidents */
            $camIncidents = $incidentsByCamera->get($camera->id, collect());

            $downtimeSeconds = 0;
            foreach ($camIncidents as $incident) {
                $downtimeSeconds += $incident->overlapSeconds($from, $to, $effectiveNow);
            }
            if ($monitoredSeconds > 0) {
                $downtimeSeconds = min($downtimeSeconds, $monitoredSeconds);
            }

            $isChecked = $camera->last_checked_at !== null;
            $hasCheckData = $isChecked || $camIncidents->isNotEmpty();

            $uptimePercent = ($monitoredSeconds > 0 && $hasCheckData)
                ? round(max(0, (($monitoredSeconds - $downtimeSeconds) / $monitoredSeconds) * 100), 2)
                : null;

            return [
                'camera' => $camera,
                'dvr' => $camera->dvr,
                'unit' => $camera->dvr->unit,
                'is_checked' => $isChecked,
                'is_online' => (bool) $camera->is_online,
                'latency_ms' => $camera->latency_ms,
                'incidents_count' => $camIncidents->count(),
                'downtime_seconds' => $downtimeSeconds,
                'downtime_formatted' => CameraDowntime::formatDuration($downtimeSeconds),
                'uptime_percent' => $uptimePercent,
            ];
        })->sortBy([
            ['downtime_seconds', 'desc'],
            ['incidents_count', 'desc'],
            fn ($a, $b) => $a['camera']->channel <=> $b['camera']->channel,
        ])->values();

        // Rekap per Unit
        $camerasByUnit = $camerasSummary->groupBy(fn ($row) => $row['unit']->id);
        $incidentsByUnit = $allIncidents->groupBy('unit_id');

        $unitsToSummarize = $allowedUnits->whereIn('id', $targetUnitIds);
        $unitsSummary = $unitsToSummarize->map(function ($unit) use ($camerasByUnit, $incidentsByUnit, $monitoredSeconds) {
            $unitCamRows = $camerasByUnit->get($unit->id, collect());
            /** @var Collection<int, CameraDowntime> $unitIncidents */
            $unitIncidents = $incidentsByUnit->get($unit->id, collect());

            $totalCams = $unitCamRows->count();
            $checkedRows = $unitCamRows->where('is_checked', true);
            $checkedCams = $checkedRows->count();
            $onlineNow = $checkedRows->where('is_online', true)->count();
            $offlineNow = $checkedRows->where('is_online', false)->count();
            $uncheckedNow = $totalCams - $checkedCams;
            $downtimeSeconds = (int) $unitCamRows->sum('downtime_seconds');
            $unitMonitoredTotal = $monitoredSeconds * $totalCams;
            $hasUnitCheckData = $checkedCams > 0 || $unitIncidents->isNotEmpty();

            $uptimePercent = ($unitMonitoredTotal > 0 && $hasUnitCheckData)
                ? round(max(0, (($unitMonitoredTotal - $downtimeSeconds) / $unitMonitoredTotal) * 100), 2)
                : null;

            $avgDowntimeSeconds = $totalCams > 0 ? (int) round($downtimeSeconds / $totalCams) : 0;

            $camLatencies = $unitCamRows->pluck('latency_ms')->filter(fn ($v) => $v !== null);
            $avgLatency = $camLatencies->isNotEmpty() ? (int) round($camLatencies->avg()) : null;

            return [
                'unit' => $unit,
                'total_cameras' => $totalCams,
                'online_now' => $onlineNow,
                'offline_now' => $offlineNow,
                'unchecked_now' => $uncheckedNow,
                'incidents_count' => $unitIncidents->count(),
                'dvr_incidents' => $unitIncidents->where('failure_scope', CameraDowntime::SCOPE_DVR)->count(),
                'camera_incidents' => $unitIncidents->where('failure_scope', CameraDowntime::SCOPE_CAMERA)->count(),
                'downtime_seconds' => $downtimeSeconds,
                'downtime_formatted' => CameraDowntime::formatDuration($downtimeSeconds),
                'avg_downtime_seconds' => $avgDowntimeSeconds,
                'avg_downtime_formatted' => CameraDowntime::formatDuration($avgDowntimeSeconds),
                'uptime_percent' => $uptimePercent,
                'avg_latency_ms' => $avgLatency,
            ];
        })->sortBy([
            fn ($a, $b) => ($a['uptime_percent'] ?? 999) <=> ($b['uptime_percent'] ?? 999),
            fn ($a, $b) => $b['offline_now'] <=> $a['offline_now'],
            fn ($a, $b) => $b['incidents_count'] <=> $a['incidents_count'],
            fn ($a, $b) => strcmp($a['unit']->nama, $b['unit']->nama),
        ])->values();

        // Lengkapi durasi overlap untuk ditampilkan di timeline insiden
        $incidentsFormatted = $incidents->map(function (CameraDowntime $incident) use ($from, $to, $effectiveNow) {
            $sec = $incident->overlapSeconds($from, $to, $effectiveNow);
            $incident->setAttribute('overlap_seconds', $sec);
            $incident->setAttribute('overlap_formatted', CameraDowntime::formatDuration($sec));

            return $incident;
        });

        $totalCameras = $cameras->count();
        $checkedCameras = $cameras->whereNotNull('last_checked_at');
        $onlineNow = $checkedCameras->where('is_online', true)->count();
        $offlineNow = $checkedCameras->where('is_online', false)->count();
        $uncheckedNow = $totalCameras - $checkedCameras->count();
        $totalDowntimeSeconds = (int) $camerasSummary->sum('downtime_seconds');
        $avgDowntimePerCamera = $totalCameras > 0 ? (int) round($totalDowntimeSeconds / $totalCameras) : 0;
        $totalMonitoredAll = $monitoredSeconds * $totalCameras;
        $hasOverallCheckData = $checkedCameras->isNotEmpty() || $allIncidents->isNotEmpty();

        $overallUptime = ($totalMonitoredAll > 0 && $hasOverallCheckData)
            ? round(max(0, (($totalMonitoredAll - $totalDowntimeSeconds) / $totalMonitoredAll) * 100), 2)
            : null;

        return [
            'allowedUnits' => $allowedUnits,
            'cameraKategoris' => $cameraKategoris,
            'availableCameras' => $availableCameras,
            'appliedKategori' => $kategori,
            'appliedCameraId' => $cameraId,
            'summary' => [
                'total_units' => $unitsToSummarize->count(),
                'total_dvrs' => $cameras->pluck('dvr_id')->unique()->count(),
                'total_cameras' => $totalCameras,
                'online_now' => $onlineNow,
                'offline_now' => $offlineNow,
                'unchecked_now' => $uncheckedNow,
                'total_incidents' => $allIncidents->count(),
                'dvr_incidents' => $allIncidents->where('failure_scope', CameraDowntime::SCOPE_DVR)->count(),
                'camera_incidents' => $allIncidents->where('failure_scope', CameraDowntime::SCOPE_CAMERA)->count(),
                'ongoing_incidents' => $allIncidents->whereNull('ended_at')->count(),
                'total_downtime_seconds' => $totalDowntimeSeconds,
                'total_downtime_formatted' => CameraDowntime::formatDuration($totalDowntimeSeconds),
                'avg_downtime_formatted' => CameraDowntime::formatDuration($avgDowntimePerCamera),
                'overall_uptime_percent' => $overallUptime,
                'avg_latency_ms' => $avgSystemLatency,
                'monitor_runs_count' => $runs->count(),
                'last_checked_at' => $lastCheckedAt,
                'monitored_seconds' => $monitoredSeconds,
                'monitored_formatted' => CameraDowntime::formatDuration($monitoredSeconds),
            ],
            'unitsSummary' => $unitsSummary,
            'camerasSummary' => $camerasSummary,
            'incidents' => $incidentsFormatted,
        ];
    }
}
