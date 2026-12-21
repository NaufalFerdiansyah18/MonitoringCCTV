<?php

namespace App\Console\Commands;

use App\Models\Camera;
use App\Models\CameraDowntime;
use App\Models\CameraMonitorRun;
use App\Services\RtspProber;
use App\Services\StreamManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CctvMonitorCommand extends Command
{
    protected $signature = 'cctv:monitor';

    protected $description = 'Perbarui status online/offline kamera via probing RTSP dan catat riwayat downtime.';

    public function handle(): int
    {
        $cameras = Camera::query()->with('dvr')->get();
        if ($cameras->isEmpty()) {
            $this->comment('Tidak ada kamera untuk dimonitor.');

            return self::SUCCESS;
        }

        $prober = app(RtspProber::class);
        $streams = app(StreamManager::class);
        $results = [];
        $camerasToProbe = collect();

        foreach ($cameras as $camera) {
            // Jika liveview kamera ini sedang aktif & playlist segar, tidak perlu buka koneksi RTSP ganda ke DVR
            if ($streams->status($streams->streamKeyFor($camera)) === 'connected') {
                $results[$camera->id] = [
                    'online' => true,
                    'latency_ms' => $camera->latency_ms,
                ];
            } else {
                $camerasToProbe->push($camera);
            }
        }

        if ($camerasToProbe->isNotEmpty()) {
            foreach ($prober->probeMany($camerasToProbe) as $camId => $res) {
                $results[$camId] = $res;
            }
        }

        $now = now();

        // Deteksi apakah seluruh channel pada satu DVR sedang offline bersamaan
        $dvrTotalCounts = [];
        $dvrOfflineCounts = [];
        foreach ($cameras as $camera) {
            $dvrId = $camera->dvr_id;
            $dvrTotalCounts[$dvrId] = ($dvrTotalCounts[$dvrId] ?? 0) + 1;
            $isOnline = $results[$camera->id]['online'] ?? false;
            if (! $isOnline) {
                $dvrOfflineCounts[$dvrId] = ($dvrOfflineCounts[$dvrId] ?? 0) + 1;
            }
        }

        $onlineCount = 0;
        $offlineCount = 0;
        $latencies = [];

        DB::transaction(function () use (
            $cameras,
            $results,
            $now,
            $dvrTotalCounts,
            $dvrOfflineCounts,
            &$onlineCount,
            &$offlineCount,
            &$latencies
        ) {
            $openDowntimes = CameraDowntime::query()
                ->whereNull('ended_at')
                ->get()
                ->keyBy('camera_id');

            foreach ($cameras as $camera) {
                $res = $results[$camera->id] ?? ['online' => false, 'latency_ms' => null];
                $online = (bool) $res['online'];
                $latency = $res['latency_ms'];

                $camera->update([
                    'is_online' => $online,
                    'last_checked_at' => $now,
                    'latency_ms' => $latency,
                ]);

                if ($latency !== null && $online) {
                    $latencies[] = $latency;
                }

                $open = $openDowntimes->get($camera->id);

                if ($online) {
                    $onlineCount++;
                    if ($open !== null) {
                        $duration = max(0, (int) $open->started_at->diffInSeconds($now));
                        $open->update([
                            'ended_at' => $now,
                            'duration_seconds' => $duration,
                        ]);
                    }
                } else {
                    $offlineCount++;
                    $dvrId = $camera->dvr_id;
                    $scope = (($dvrOfflineCounts[$dvrId] ?? 0) >= ($dvrTotalCounts[$dvrId] ?? 1))
                        ? CameraDowntime::SCOPE_DVR
                        : CameraDowntime::SCOPE_CAMERA;

                    if ($open === null) {
                        CameraDowntime::create([
                            'camera_id' => $camera->id,
                            'dvr_id' => $camera->dvr_id,
                            'unit_id' => $camera->dvr->unit_id,
                            'started_at' => $now,
                            'ended_at' => null,
                            'duration_seconds' => 0,
                            'failure_scope' => $scope,
                        ]);
                    } else {
                        $duration = max(0, (int) $open->started_at->diffInSeconds($now));
                        $open->update([
                            'duration_seconds' => $duration,
                            'failure_scope' => $scope,
                        ]);
                    }
                }
            }

            $avgLatency = ! empty($latencies)
                ? (int) round(array_sum($latencies) / count($latencies))
                : null;

            CameraMonitorRun::create([
                'checked_at' => $now,
                'interval_seconds' => 300,
                'total_cameras' => $cameras->count(),
                'online_cameras' => $onlineCount,
                'offline_cameras' => $offlineCount,
                'avg_latency_ms' => $avgLatency,
            ]);
        });

        foreach ($cameras as $camera) {
            $online = (bool) ($results[$camera->id]['online'] ?? false);
            $this->info(sprintf('Kamera %d: %s', $camera->id, $online ? 'online' : 'offline'));
        }

        return self::SUCCESS;
    }
}
