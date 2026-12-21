<?php

namespace App\Services;

use App\Models\Camera;
use App\Models\Dvr;
use Illuminate\Support\Collection;

class RtspProber
{
    private RtspGenerator $rtspGenerator;

    private mixed $runner = null;

    public function __construct(?RtspGenerator $rtspGenerator = null, ?callable $runner = null)
    {
        $this->rtspGenerator = $rtspGenerator ?? new RtspGenerator;
        $this->runner = $runner;
    }

    /**
     * Probe kamera via RTSP DESCRIBE (terbuka oleh FFmpeg dengan timeout).
     * Runner dapat di-stub di pengujian agar tidak bergantung jaringan.
     *
     * @return array{online: bool, latency_ms: ?int}
     */
    public function probe(Camera $camera): array
    {
        $cmd = $this->buildCommand($camera);
        if ($cmd === null) {
            return ['online' => false, 'latency_ms' => null];
        }

        $runner = $this->runner ?? $this->defaultRunner();
        $started = hrtime(true);
        $online = $runner($cmd);
        $latency = (int) round((hrtime(true) - $started) / 1_000_000);

        return ['online' => $online, 'latency_ms' => $latency];
    }

    /**
     * Probe banyak kamera sekaligus dengan pre-check port TCP DVR dan batch paralel FFmpeg.
     *
     * @param  Collection<int, Camera>  $cameras
     * @return array<int, array{online: bool, latency_ms: ?int}>
     */
    public function probeMany(Collection $cameras, int $concurrency = 4): array
    {
        if ($cameras->isEmpty()) {
            return [];
        }

        // Bila runner di-stub pada unit test, jalankan lewat probe() standar
        if ($this->runner !== null) {
            $results = [];
            foreach ($cameras as $camera) {
                $results[$camera->id] = $this->probe($camera);
            }

            return $results;
        }

        $results = [];
        $reachableByDvr = [];
        $pending = [];

        foreach ($cameras as $camera) {
            $dvr = $camera->dvr;
            $dvrId = $dvr->id;

            if (! array_key_exists($dvrId, $reachableByDvr)) {
                $reachableByDvr[$dvrId] = $this->isDvrReachable($dvr);
            }

            if (! $reachableByDvr[$dvrId]) {
                $results[$camera->id] = ['online' => false, 'latency_ms' => null];
                continue;
            }

            $cmd = $this->buildCommand($camera);
            if ($cmd === null) {
                $results[$camera->id] = ['online' => false, 'latency_ms' => null];
                continue;
            }

            $pending[$camera->id] = $cmd;
        }

        foreach (array_chunk($pending, max(1, $concurrency), true) as $batch) {
            foreach ($this->runParallelBatch($batch) as $cameraId => $res) {
                $results[$cameraId] = $res;
            }
        }

        return $results;
    }

    private function buildCommand(Camera $camera): ?array
    {
        $mode = $this->resolveModeForDvr($camera->dvr);
        $url = $this->rtspGenerator->generateForMode(
            $camera->dvr,
            $camera->channel,
            (int) config('cctv.subtype'),
            $mode,
        );

        $ffmpeg = $this->resolveFfmpegPath();
        if ($url === null || ($ffmpeg === null && $this->runner === null)) {
            return null;
        }

        $ffmpeg ??= (string) config('cctv.ffmpeg_path', 'ffmpeg');

        return [
            $ffmpeg,
            '-hide_banner', '-loglevel', 'error',
            '-rtsp_transport', 'tcp',
            '-timeout', '5000000',
            '-i', $url,
            '-t', '1',
            '-f', 'null', '-',
        ];
    }

    private function resolveModeForDvr(Dvr $dvr): string
    {
        $mode = (string) config('cctv.mode', 'local');
        if ($mode === 'public' && blank($dvr->ip_public)) {
            return 'local';
        }

        return $mode;
    }

    private function isDvrReachable(Dvr $dvr): bool
    {
        $mode = $this->resolveModeForDvr($dvr);
        $host = $mode === 'public' ? $dvr->ip_public : $dvr->ip_local;
        $port = (int) ($mode === 'public' ? $dvr->port_public : $dvr->port_local);

        if (blank($host) || $port <= 0) {
            return false;
        }

        $fp = @fsockopen((string) $host, $port, $errno, $errstr, 2.5);
        if (is_resource($fp)) {
            fclose($fp);

            return true;
        }

        return false;
    }

    /**
     * @param  array<int, array<int, string>>  $commandsByCameraId
     * @return array<int, array{online: bool, latency_ms: ?int}>
     */
    private function runParallelBatch(array $commandsByCameraId): array
    {
        $devNull = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $descriptors = [
            0 => ['file', $devNull, 'r'],
            1 => ['file', $devNull, 'w'],
            2 => ['file', $devNull, 'w'],
        ];

        $running = [];
        $results = [];

        foreach ($commandsByCameraId as $cameraId => $cmd) {
            $started = hrtime(true);
            $proc = @proc_open($cmd, $descriptors, $pipes);
            if (! is_resource($proc)) {
                $results[$cameraId] = ['online' => false, 'latency_ms' => null];
                continue;
            }

            $running[$cameraId] = [
                'proc' => $proc,
                'started' => $started,
                'deadline' => microtime(true) + 6.0,
            ];
        }

        while (! empty($running)) {
            $nowMicro = microtime(true);
            foreach ($running as $cameraId => $entry) {
                $status = proc_get_status($entry['proc']);
                if (! $status['running']) {
                    $latency = (int) round((hrtime(true) - $entry['started']) / 1_000_000);
                    $online = ($status['exitcode'] === 0);
                    proc_close($entry['proc']);
                    $results[$cameraId] = ['online' => $online, 'latency_ms' => $latency];
                    unset($running[$cameraId]);
                    continue;
                }

                if ($nowMicro > $entry['deadline']) {
                    proc_terminate($entry['proc']);
                    proc_close($entry['proc']);
                    $latency = (int) round((hrtime(true) - $entry['started']) / 1_000_000);
                    $results[$cameraId] = ['online' => false, 'latency_ms' => $latency];
                    unset($running[$cameraId]);
                }
            }

            if (! empty($running)) {
                usleep(150000);
            }
        }

        return $results;
    }

    private function defaultRunner(): callable
    {
        return function (array $cmd): bool {
            $devNull = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
            $descriptors = [
                0 => ['file', $devNull, 'r'],
                1 => ['file', $devNull, 'w'],
                2 => ['file', $devNull, 'w'],
            ];

            $proc = @proc_open($cmd, $descriptors, $pipes);
            if (! is_resource($proc)) {
                return false;
            }

            $deadline = microtime(true) + 6.0;
            while (true) {
                $status = proc_get_status($proc);
                if (! $status['running']) {
                    break;
                }

                if (microtime(true) > $deadline) {
                    proc_terminate($proc);
                    break;
                }

                usleep(200000);
            }

            $status = proc_get_status($proc);
            $exitCode = $status['exitcode'];
            proc_close($proc);

            return $exitCode === 0;
        };
    }

    private function resolveFfmpegPath(): ?string
    {
        $configured = trim((string) config('cctv.ffmpeg_path', 'ffmpeg'));
        if ($configured === '') {
            return null;
        }

        $hasSeparator = strpbrk($configured, '/\\') !== false;
        if ($hasSeparator) {
            return is_file($configured) ? $configured : null;
        }

        $names = [$configured, $configured.'.exe'];
        $path = (string) getenv('PATH');
        foreach (explode(PATH_SEPARATOR, $path) as $dir) {
            if ($dir === '') {
                continue;
            }
            foreach ($names as $name) {
                $candidate = rtrim($dir, '/\\').DIRECTORY_SEPARATOR.$name;
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }
}
