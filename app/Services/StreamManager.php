<?php

namespace App\Services;

use App\Models\Camera;

class StreamManager
{
    public const STREAM_KEY_PATTERN = '/^[a-z0-9\-_]+$/';

    private RtspGenerator $rtspGenerator;

    public function __construct(?RtspGenerator $rtspGenerator = null)
    {
        $this->rtspGenerator = $rtspGenerator ?? new RtspGenerator;
    }

    public function streamKeyFor(Camera $camera): string
    {
        return 'cam-'.$camera->id;
    }

    protected function rtspUrl(Camera $camera, int $subtype, string $mode): ?string
    {
        return $this->rtspGenerator->generateForMode(
            $camera->dvr,
            $camera->channel,
            $subtype,
            $mode,
        );
    }

    /**
     * Mulai satu stream per kamera. Menolak (tanpa overwrite stream berjalan)
     * bila batas MAX_CONCURRENT_STREAMS sudah tercapai.
     *
     * @param  int|null  $subtype  Override subtype stream; null = pakai config('cctv.subtype').
     * @return array{ok: bool, streamKey?: string, error?: string}
     */
    public function start(Camera $camera, string $mode, ?int $subtype = null): array
    {
        $dvr = $camera->dvr;

        if ($mode === 'public' && blank($dvr->ip_public)) {
            return [
                'ok' => false,
                'error' => 'Mode Public tidak tersedia untuk DVR ini (IP public kosong).',
            ];
        }

        $rtspUrl = $this->rtspUrl($camera, $subtype ?? (int) config('cctv.subtype'), $mode);

        if ($rtspUrl === null) {
            return ['ok' => false, 'error' => 'Tidak dapat membangkitkan URL stream untuk mode '.$mode.'.'];
        }

        $streamKey = $this->streamKeyFor($camera);
        if (! preg_match(self::STREAM_KEY_PATTERN, $streamKey)) {
            return ['ok' => false, 'error' => 'Stream key tidak valid.'];
        }

        $this->ensurePidsDir();
        $lockFile = $this->pidsDir().DIRECTORY_SEPARATOR.$streamKey.'.lock';
        $lockHandle = @fopen($lockFile, 'c');
        if (is_resource($lockHandle)) {
            @flock($lockHandle, LOCK_EX);
        }

        try {
            // DUKUNGAN MULTI-USER & MULTI-DEVICE (REUSE STREAM):
            // Jika stream kamera ini sudah berjalan dan playlist index.m3u8 masih segar,
            // gunakan kembali stream yang aktif agar perangkat kedua/ketiga bisa menonton bersama
            // tanpa mematikan stream yang sedang ditonton perangkat pertama atau menabrak file .tmp!
            if ($this->isRunning($streamKey)) {
                $playlist = $this->hlsDir($streamKey).DIRECTORY_SEPARATOR.'index.m3u8';
                if (is_file($playlist) && (filesize($playlist) > 10) && (time() - (int) filemtime($playlist)) < 15) {
                    $this->touchViewer($streamKey);

                    return [
                        'ok' => true,
                        'streamKey' => $streamKey,
                        'alreadyRunning' => true,
                    ];
                }

                // Jika proses FFmpeg baru dimulai (<= 22 detik) dan sedang menunggu frame pertama dari DVR,
                // jangan dibunuh/restart di tengah jalan agar tidak memicu tabrakan file HLS.
                $pidFile = $this->pidFile($streamKey);
                if (is_file($pidFile) && (time() - (int) filemtime($pidFile)) <= 22) {
                    $this->touchViewer($streamKey);

                    return [
                        'ok' => true,
                        'streamKey' => $streamKey,
                    ];
                }

                // Jika proses ada tapi file playlist tidak terupdate (macet > 22 detik), hentikan paksa sebelum restart
                $this->stop($streamKey, null, true);
            }

            $limit = $this->maxConcurrentStreams();
            if ($limit > 0 && $this->runningCount() >= $limit) {
                return [
                    'ok' => false,
                    'error' => 'Batas stream bersamaan tercapai ('.$limit.'). Hentikan sebagian stream dulu, atau atur MAX_CONCURRENT_STREAMS=0 di .env untuk mode tanpa batas (fleksibel).',
                ];
            }

            $ffmpeg = $this->resolveFfmpegPath();
            if ($ffmpeg === null) {
                return [
                    'ok' => false,
                    'error' => 'FFmpeg tidak ditemukan. Install FFmpeg lalu isi FFMPEG_PATH di .env '
                        .'dengan path lengkap (contoh Windows: "C:\ffmpeg\bin\ffmpeg.exe").',
                ];
            }

            $this->clearHlsFiles($streamKey);

            $hlsDir = $this->hlsDir($streamKey);
            if (! is_dir($hlsDir)) {
                mkdir($hlsDir, 0755, true);
            }

            $playlist = $hlsDir.DIRECTORY_SEPARATOR.'index.m3u8';
            $segment = $hlsDir.DIRECTORY_SEPARATOR.'segment_%03d.ts';
            $logFile = storage_path('logs').DIRECTORY_SEPARATOR.'cctv-'.$streamKey.'.log';
            @file_put_contents($logFile, '--- START '.date('Y-m-d H:i:s')." ---\n", FILE_APPEND);

            $streamMode = config('cctv.stream_mode', 'transcode');

            if ($streamMode === 'copy') {
                $codecArgs = [
                    '-map', '0:v:0',
                    '-c:v', 'copy',
                    '-bsf:v', 'dump_extra',
                    '-an',
                    '-sn',
                ];
            } else {
                $codecArgs = [
                    '-map', '0:v:0',
                    '-c:v', 'libx264',
                    '-preset', 'ultrafast',
                    '-tune', 'zerolatency',
                    '-threads', '1',
                    '-pix_fmt', 'yuv420p',
                    '-r', '15',
                    '-g', '30',
                    '-sc_threshold', '0',
                    '-b:v', '300k',
                    '-maxrate', '400k',
                    '-bufsize', '600k',
                    '-an',
                    '-sn',
                ];
            }

            $cmd = array_merge([
                $ffmpeg,
                '-hide_banner',
                '-loglevel', 'warning',
                '-rtsp_transport', 'tcp',
                '-rtsp_flags', 'prefer_tcp',
                '-timeout', '12000000',
                '-probesize', '256000',
                '-analyzeduration', '3500000',
                '-fflags', '+genpts+nobuffer+discardcorrupt',
                '-flags', '+low_delay',
                '-i', $rtspUrl,
            ], $codecArgs, [
                '-f', 'hls',
                '-hls_time', '2',
                '-hls_list_size', '6',
                '-hls_flags', 'delete_segments+omit_endlist',
                '-hls_segment_filename', $segment,
                $playlist,
            ]);

            $pid = 0;

            if (PHP_OS_FAMILY === 'Windows') {
                $descriptors = [
                    0 => ['file', 'NUL', 'r'],
                    1 => ['file', $logFile, 'a'],
                    2 => ['file', $logFile, 'a'],
                ];

                $proc = @proc_open($cmd, $descriptors, $pipes, $hlsDir);

                if (! is_resource($proc)) {
                    return [
                        'ok' => false,
                        'error' => 'FFmpeg tidak bisa dijalankan. Pastikan FFMPEG_PATH di .env benar dan FFmpeg sudah terinstall.',
                    ];
                }

                $status = proc_get_status($proc);
                $pid = (int) ($status['pid'] ?? 0);
            } else {
                // Di Linux/Unix (termasuk PHP-FPM), jalankan FFmpeg terlepas (detached background)
                // agar request HTTP tidak menunggu/hang sampai proses FFmpeg selesai.
                $escapedArgs = implode(' ', array_map('escapeshellarg', $cmd));
                $escapedLog = escapeshellarg($logFile);
                $shellCmd = 'nohup '.$escapedArgs.' >> '.$escapedLog.' 2>&1 </dev/null & echo $!';

                $descriptors = [
                    0 => ['file', '/dev/null', 'r'],
                    1 => ['pipe', 'w'],
                    2 => ['file', '/dev/null', 'w'],
                ];

                $proc = @proc_open(['/bin/sh', '-c', $shellCmd], $descriptors, $pipes, $hlsDir);

                if (! is_resource($proc)) {
                    return [
                        'ok' => false,
                        'error' => 'FFmpeg tidak bisa dijalankan. Pastikan FFMPEG_PATH di .env benar dan FFmpeg sudah terinstall.',
                    ];
                }

                $pidOutput = stream_get_contents($pipes[1]);
                fclose($pipes[1]);
                proc_close($proc);

                $pid = (int) trim((string) $pidOutput);
            }

            if ($pid <= 0) {
                return [
                    'ok' => false,
                    'error' => 'FFmpeg gagal memulai proses latar belakang.',
                ];
            }

            $this->ensurePidsDir();
            file_put_contents($this->pidFile($streamKey), (string) $pid);
            $this->touchViewer($streamKey);

            return ['ok' => true, 'streamKey' => $streamKey];
        } finally {
            if (is_resource($lockHandle)) {
                @flock($lockHandle, LOCK_UN);
                @fclose($lockHandle);
            }
        }
    }

    /**
     * Status stream: connected (playlist aktif & segar), starting (proses baru
     * berjalan < 12 detik), atau failed. Sangat cepat (< 0.1ms), tanpa subprocess tasklist.
     */
    public function status(string $streamKey): string
    {
        if (! preg_match(self::STREAM_KEY_PATTERN, $streamKey)) {
            return 'failed';
        }

        $pidFile = $this->pidFile($streamKey);
        if (! is_file($pidFile)) {
            return 'failed';
        }

        $playlist = $this->hlsDir($streamKey).DIRECTORY_SEPARATOR.'index.m3u8';
        $now = time();

        // 1. Playlist ada, berukuran valid, dan diperbarui dalam 12 detik terakhir -> connected (LIVE)
        if (is_file($playlist) && (filesize($playlist) > 10) && ($now - (int) filemtime($playlist)) < 12) {
            return 'connected';
        }

        // 2. Jika FFmpeg sudah gagal pada sesi start terakhir -> langsung failed tanpa menunggu 22 detik
        if ($this->hasRecentStartupFailure($streamKey)) {
            return 'failed';
        }

        // 3. Jika baru dimulai dalam 22 detik terakhir -> starting
        if (($now - (int) filemtime($pidFile)) <= 22) {
            return 'starting';
        }

        return 'failed';
    }

    /**
     * Perbarui timestamp penonton untuk banyak stream sekaligus dan kembalikan daftar stream yang mati.
     *
     * @param  array<int, string>  $streamKeys
     * @return array<int, string>
     */
    public function touchViewers(array $streamKeys, ?string $viewerId = null): array
    {
        $dead = [];

        foreach ($streamKeys as $streamKey) {
            if (! is_string($streamKey)) {
                continue;
            }

            if ($this->status($streamKey) === 'failed') {
                $dead[] = $streamKey;
            } else {
                $this->touchViewer($streamKey, $viewerId);
            }
        }

        return $dead;
    }

    /**
     * Catat aktivitas viewer agar stream tetap aktif selama masih ada penonton.
     */
    public function touchViewer(string $streamKey, ?string $viewerId = null): void
    {
        if (! preg_match(self::STREAM_KEY_PATTERN, $streamKey)) {
            return;
        }

        $this->ensurePidsDir();
        $now = time();
        @file_put_contents($this->pidsDir().DIRECTORY_SEPARATOR.$streamKey.'.view', (string) $now);

        if ($viewerId !== null) {
            $viewersFile = $this->pidsDir().DIRECTORY_SEPARATOR.$streamKey.'.viewers';
            $viewers = $this->readViewers($viewersFile);
            $viewers[$viewerId] = $now;
            @file_put_contents($viewersFile, json_encode($viewers));
        }
    }

    /**
     * Hentikan stream dari sisi pengguna tertentu.
     * Hanya bunuh proses FFmpeg jika SUDAH TIDAK ADA pengguna lain yang sedang menonton stream ini!
     *
     * @param string $streamKey
     * @param string|null $viewerId ID Sesi Pengguna saat ini
     * @param bool $force Paksa bunuh proses tanpa memperdulikan penonton lain
     * @return bool True jika proses benar-benar dibunuh, false jika masih ada penonton lain yang menonton
     */
    public function stop(string $streamKey, ?string $viewerId = null, bool $force = false): bool
    {
        if (! preg_match(self::STREAM_KEY_PATTERN, $streamKey)) {
            return false;
        }

        $this->ensurePidsDir();
        $viewersFile = $this->pidsDir().DIRECTORY_SEPARATOR.$streamKey.'.viewers';

        if (! $force && $viewerId !== null && is_file($viewersFile)) {
            $viewers = $this->readViewers($viewersFile);
            unset($viewers[$viewerId]);

            // Bersihkan penonton lama yang sudah tidak aktif (> 120 detik)
            $now = time();
            $activeCount = 0;
            foreach ($viewers as $vId => $t) {
                if (($now - (int) $t) <= 120) {
                    $activeCount++;
                } else {
                    unset($viewers[$vId]);
                }
            }

            @file_put_contents($viewersFile, json_encode($viewers));

            // Jika masih ada penonton lain yang aktif menonton, BIARKAN FFmpeg tetap menyala!
            if ($activeCount > 0) {
                return false;
            }
        }

        $pid = $this->readPid($streamKey);
        if ($pid > 0) {
            $this->killProcess($pid);
        }

        @unlink($this->pidFile($streamKey));
        @unlink($this->pidsDir().DIRECTORY_SEPARATOR.$streamKey.'.view');
        @unlink($viewersFile);
        $this->clearHlsFiles($streamKey);

        return true;
    }

    /**
     * Baca daftar penonton aktif dari berkas JSON.
     *
     * @return array<string, int>
     */
    private function readViewers(string $file): array
    {
        if (! is_file($file)) {
            return [];
        }

        $content = @file_get_contents($file);
        if ($content === false || $content === '') {
            return [];
        }

        $data = json_decode($content, true);

        return is_array($data) ? $data : [];
    }

    /**
     * Hentikan seluruh proses streaming yang sedang aktif dan bersihkan file terkait.
     */
    public function stopAll(): void
    {
        foreach (glob($this->pidsDir().DIRECTORY_SEPARATOR.'*.pid') ?: [] as $file) {
            $streamKey = basename($file, '.pid');
            $this->stop($streamKey);
        }

        // Bersihkan folder HLS yatim/orphan yang tidak memiliki proses aktif
        foreach (glob(public_path('hls').DIRECTORY_SEPARATOR.'*') ?: [] as $dir) {
            if (is_dir($dir)) {
                $k = basename($dir);
                if (! is_file($this->pidFile($k))) {
                    $this->clearHlsFiles($k);
                }
            }
        }
    }

    /**
     * Hentikan seluruh stream KECUALI daftar streamKey yang diizinkan (misal kamera unit saat ini).
     *
     * @param array<string> $allowedStreamKeys
     */
    public function stopExcept(array $allowedStreamKeys): void
    {
        $allowed = array_flip($allowedStreamKeys);

        foreach (glob($this->pidsDir().DIRECTORY_SEPARATOR.'*.pid') ?: [] as $file) {
            $streamKey = basename($file, '.pid');
            if (! isset($allowed[$streamKey])) {
                $this->stop($streamKey);
            }
        }
    }

    /**
     * Jumlah proses stream yang masih aktif (dihitung dari PID & playlist segar).
     * Bersihkan file PID basi secara otomatis dan cepat tanpa loop tasklist.
     */
    public function runningCount(): int
    {
        $count = 0;
        $now = time();

        foreach (glob($this->pidsDir().DIRECTORY_SEPARATOR.'*.pid') ?: [] as $file) {
            $streamKey = basename($file, '.pid');
            $playlist = $this->hlsDir($streamKey).DIRECTORY_SEPARATOR.'index.m3u8';
            $viewFile = $this->pidsDir().DIRECTORY_SEPARATOR.$streamKey.'.view';

            $hasActiveViewer = ! is_file($viewFile) || ($now - (int) filemtime($viewFile)) <= 120;

            $isActive = $hasActiveViewer
                && ((is_file($playlist) && ($now - (int) filemtime($playlist)) <= 15)
                    || (($now - (int) filemtime($file)) <= 24));

            if ($isActive) {
                $count++;
            } else {
                $this->stop($streamKey);
            }
        }

        return $count;
    }

    public function error(string $streamKey): string
    {
        $logFile = storage_path('logs').DIRECTORY_SEPARATOR.'cctv-'.$streamKey.'.log';
        if (! is_file($logFile)) {
            return '';
        }

        $lines = array_slice(file($logFile) ?: [], -6);
        $out = trim(implode("\n", $lines));

        if ($out === '') {
            return '';
        }

        return 'Detail FFmpeg (log terakhir):'."\n".$this->redactCredentials($out);
    }

    /**
     * Sembunyikan kredensial (rtsp://user:pass@...) dari log FFmpeg sebelum
     * dikirim ke client, agar password DVR tidak pernah bocor ke frontend.
     */
    private function redactCredentials(string $text): string
    {
        return preg_replace('#rtsp://[^@\s]+@#', 'rtsp://***@', $text) ?? $text;
    }

    private function maxConcurrentStreams(): int
    {
        return (int) config('cctv.max_concurrent_streams', 16);
    }

    private function isRunning(string $streamKey): bool
    {
        $pidFile = $this->pidFile($streamKey);
        if (! is_file($pidFile)) {
            return false;
        }

        $playlist = $this->hlsDir($streamKey).DIRECTORY_SEPARATOR.'index.m3u8';
        $now = time();

        return (is_file($playlist) && ($now - (int) filemtime($playlist)) <= 15)
            || (($now - (int) filemtime($pidFile)) <= 24);
    }

    private function readPid(string $streamKey): int
    {
        $file = $this->pidFile($streamKey);
        if (! is_file($file)) {
            return 0;
        }

        return (int) trim((string) file_get_contents($file));
    }

    private function isProcessAlive(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            exec('cmd /c "tasklist /FI \"PID eq '.$pid.'\" /NH 2>NUL"', $output);
            return ! empty(array_filter($output, fn ($line) => str_contains($line, (string) $pid)));
        }

        exec('kill -0 '.$pid.' 2>/dev/null', $output, $code);

        return $code === 0;
    }

    private function hasRecentStartupFailure(string $streamKey): bool
    {
        $logFile = storage_path('logs').DIRECTORY_SEPARATOR.'cctv-'.$streamKey.'.log';
        if (! is_file($logFile)) {
            return false;
        }

        $size = (int) @filesize($logFile);
        if ($size <= 0) {
            return false;
        }

        $fp = @fopen($logFile, 'rb');
        if (! is_resource($fp)) {
            return false;
        }

        $readBytes = min($size, 4096);
        fseek($fp, -$readBytes, SEEK_END);
        $tail = (string) fread($fp, $readBytes);
        fclose($fp);

        $markerPos = strrpos($tail, '--- START ');
        $segment = $markerPos !== false ? substr($tail, $markerPos) : $tail;

        return str_contains($segment, 'Error opening input')
            || str_contains($segment, 'Error during demuxing');
    }

    private function killProcess(int $pid): void
    {
        if ($pid <= 0) {
            return;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            exec($this->windowsTool('taskkill').' /FI "IMAGENAME eq ffmpeg.exe" /PID '.$pid.' /T /F >NUL 2>&1');
        } else {
            exec('kill -9 '.$pid.' 2>/dev/null', $output, $code);
        }
    }

    private function windowsTool(string $name): string
    {
        $system32 = getenv('SystemRoot') ? getenv('SystemRoot').'\\System32' : 'C:\\Windows\\System32';

        return rtrim($system32, '\\').'\\'.$name.'.exe';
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

    private function hlsDir(string $streamKey): string
    {
        return public_path('hls').DIRECTORY_SEPARATOR.$streamKey;
    }

    private function pidsDir(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'hls');
    }

    private function pidFile(string $streamKey): string
    {
        return $this->pidsDir().DIRECTORY_SEPARATOR.$streamKey.'.pid';
    }

    private function ensurePidsDir(): void
    {
        $dir = $this->pidsDir();
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    private function clearHlsFiles(string $streamKey): void
    {
        $dir = $this->hlsDir($streamKey);
        if (! is_dir($dir)) {
            return;
        }

        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        @rmdir($dir);
    }
}
