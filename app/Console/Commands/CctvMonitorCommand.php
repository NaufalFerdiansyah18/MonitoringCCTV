<?php

namespace App\Console\Commands;

use App\Models\Camera;
use App\Services\RtspProber;
use Illuminate\Console\Command;

class CctvMonitorCommand extends Command
{
    protected $signature = 'cctv:monitor';

    protected $description = 'Perbarui status online/offline kamera via probing RTSP.';

    public function handle(): int
    {
        if (Camera::count() === 0) {
            $this->comment('Tidak ada kamera untuk dimonitor.');

            return self::SUCCESS;
        }

        $prober = app(RtspProber::class);

        foreach (Camera::query()->with('dvr')->get() as $camera) {
            $result = $prober->probe($camera);
            $online = $result['online'];

            $camera->update([
                'is_online' => $online,
                'last_checked_at' => now(),
                'latency_ms' => $result['latency_ms'],
            ]);

            $this->info(sprintf('Kamera %d: %s', $camera->id, $online ? 'online' : 'offline'));
        }

        return self::SUCCESS;
    }
}
