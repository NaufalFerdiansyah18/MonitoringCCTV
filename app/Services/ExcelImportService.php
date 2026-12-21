<?php

namespace App\Services;

use App\Models\Camera;
use App\Models\Dvr;
use App\Models\Unit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SimpleXMLElement;
use ZipArchive;

class ExcelImportService
{
    /**
     * Parse file (CSV atau XLSX) dan import data Unit, DVR, dan Kamera.
     *
     * @return array{
     *     success: bool,
     *     total_rows: int,
     *     imported_units: int,
     *     imported_dvrs: int,
     *     imported_cameras: int,
     *     errors: array<string>,
     * }
     */
    public function import(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        $rows = [];
        if ($extension === 'xlsx') {
            $rows = $this->parseXlsx($path);
        } else {
            $rows = $this->parseCsv($path);
        }

        if (empty($rows)) {
            return [
                'success' => false,
                'total_rows' => 0,
                'imported_units' => 0,
                'imported_dvrs' => 0,
                'imported_cameras' => 0,
                'errors' => ['File kosong atau format data tidak dapat dibaca.'],
            ];
        }

        return $this->processRows($rows);
    }

    /**
     * Membaca file CSV dengan auto-detect delimiter (, atau ;) dan penanganan header multi-baris.
     *
     * @return array<int, array<string, string>>
     */
    /**
     * Membaca file CSV dengan penanganan UTF-8 BOM, direktif pemisah Excel (sep=;), dan pembatas otomatis.
     *
     * @return array<int, array<string, string>>
     */
    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            return [];
        }

        $allRawRows = [];
        $delimiter = ';';
        $isFirst = true;

        while (($line = fgets($handle)) !== false) {
            if ($isFirst) {
                $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
                $isFirst = false;

                // Deteksi jika baris pertama adalah direktif Excel seperti "sep=;" atau "sep=,"
                if (preg_match('/^sep=([,;\t])/i', trim($line), $m)) {
                    $delimiter = $m[1];
                    continue; // Lewati baris direktif sep=
                }

                $delimiter = substr_count($line, ';') >= substr_count($line, ',') ? ';' : ',';
            }

            // Abaikan jika baris mengandung direktif sep=
            if (preg_match('/^sep=([,;\t])/i', trim($line))) {
                continue;
            }

            $data = str_getcsv($line, $delimiter);
            $allRawRows[] = $data;
        }
        fclose($handle);

        if (empty($allRawRows)) {
            return [];
        }

        return $this->extractDataFromRawRows($allRawRows);
    }

    /**
     * Membaca file XLSX (Excel) secara native menggunakan ZipArchive dan SimpleXMLElement.
     *
     * @return array<int, array<string, string>>
     */
    private function parseXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return [];
        }

        // 1. Baca shared strings jika ada
        $sharedStrings = [];
        $stringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($stringsXml !== false) {
            $xml = @simplexml_load_string($stringsXml);
            if ($xml && isset($xml->si)) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string) $r->t;
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // 2. Baca sheet 1
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $xml = @simplexml_load_string($sheetXml);
        if (! $xml || ! isset($xml->sheetData->row)) {
            return [];
        }

        $allRawRows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $cell) {
                $cellRef = (string) $cell['r'];
                preg_match('/^([A-Z]+)/', $cellRef, $matches);
                $colLetters = $matches[1] ?? 'A';
                $colIndex = $this->colLettersToIndex($colLetters);

                $val = '';
                $type = (string) $cell['t'];

                if ($type === 's') {
                    $idx = (int) $cell->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr' || isset($cell->is->t)) {
                    $val = (string) $cell->is->t;
                } elseif (isset($cell->v)) {
                    $val = (string) $cell->v;
                }

                $rowData[$colIndex] = $val;
            }
            $allRawRows[] = $rowData;
        }

        return $this->extractDataFromRawRows($allRawRows);
    }

    /**
     * Ekstrak data dari baris mentah, mendeteksi baris header secara cerdas
     * (mendukung 1-baris header maupun 2-baris header bertingkat grup resmi PTPN IV).
     *
     * @param array<int, array<int, mixed>> $rawRows
     * @return array<int, array<string, string>>
     */
    private function extractDataFromRawRows(array $rawRows): array
    {
        $targetHeaders = [
            'nama_unit', 'kode_unit', 'nama_lokasi', 'channel', 'nama_dvr',
            'port_rtsp', 'ip_public', 'ip_local', 'station', 'username_dvr',
            'password_dvr', 'rtsp_link', 'kategori_kamera',
        ];

        $scoreRow = function(array $row) use ($targetHeaders): array {
            $score = 0;
            $normalized = [];
            foreach ($row as $idx => $cellVal) {
                $norm = $this->normalizeHeader((string) $cellVal);
                $normalized[$idx] = $norm;
                if (in_array($norm, $targetHeaders, true)) {
                    $score++;
                }
            }
            return [$score, $normalized];
        };

        $bestScore = 0;
        $bestHeaders = [];
        $dataStartIndex = 1;
        $limit = min(5, count($rawRows));

        $singleScores = [];
        $singleHeaders = [];

        // 1. Evaluasi skor header baris tunggal (1-tier)
        for ($i = 0; $i < $limit; $i++) {
            [$s, $n] = $scoreRow($rawRows[$i] ?? []);
            $singleScores[$i] = $s;
            $singleHeaders[$i] = $n;
            if ($s > $bestScore) {
                $bestScore = $s;
                $bestHeaders = $n;
                $dataStartIndex = $i + 1;
            }
        }

        // 2. Evaluasi skor penggabungan baris bertingkat (2-tier group header)
        for ($i = 0; $i < $limit - 1; $i++) {
            $r1 = $rawRows[$i] ?? [];
            $r2 = $rawRows[$i + 1] ?? [];
            $maxCols = max(count($r1), count($r2));
            $merged = [];
            for ($c = 0; $c < $maxCols; $c++) {
                $val2 = trim((string) ($r2[$c] ?? ''));
                $val1 = trim((string) ($r1[$c] ?? ''));
                $merged[$c] = $val2 !== '' ? $val2 : $val1;
            }

            [$pairScore, $pairHeaders] = $scoreRow($merged);
            if ($pairScore > $bestScore && $pairScore > max($singleScores[$i], $singleScores[$i + 1])) {
                $bestScore = $pairScore;
                $bestHeaders = $pairHeaders;
                $dataStartIndex = $i + 2; // Data dimulai setelah 2 baris header
            }
        }

        if ($bestScore < 2) {
            $rawHeader = array_shift($rawRows) ?: [];
            $bestHeaders = [];
            foreach ($rawHeader as $idx => $cellVal) {
                $bestHeaders[$idx] = $this->normalizeHeader((string) $cellVal);
            }
            $dataStartIndex = 1;
        }

        $headers = $bestHeaders;
        $rows = [];
        $dataRows = array_slice($rawRows, $dataStartIndex);

        foreach ($dataRows as $idx => $data) {
            $lineNum = $dataStartIndex + $idx + 1;

            if (empty(array_filter($data, fn ($val) => trim((string) $val) !== ''))) {
                continue;
            }

            $row = [];
            foreach ($headers as $colIdx => $headerKey) {
                if ($headerKey !== '') {
                    $row[$headerKey] = trim((string) ($data[$colIdx] ?? ''));
                }
            }
            $row['_row_number'] = $lineNum;
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Konversi kode kolom Excel (A, B, C, ... AA) ke indeks angka (0, 1, 2, ...).
     */
    private function colLettersToIndex(string $letters): int
    {
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }

    /**
     * Normalisasi nama header agar toleran terhadap header resmi PTPN IV maupun format custom.
     */
    private function normalizeHeader(string $name): string
    {
        $clean = strtolower(trim($name));
        $clean = str_replace(["\r", "\n"], ' ', $clean);
        $clean = preg_replace('/\s+/', ' ', $clean);
        $clean = str_replace([' ', '-', '.'], '_', $clean);

        // Pencocokan fleksibel untuk header resmi PTPN IV
        if (str_contains($clean, 'kode_sap') || str_contains($clean, 'sap_plant') || $clean === 'kode_unit' || $clean === 'unit_kode') {
            return 'kode_unit';
        }
        if (str_contains($clean, 'nama_unit') || str_contains($clean, 'unit_usaha') || $clean === 'unit') {
            return 'nama_unit';
        }
        if ($clean === 'station' || $clean === 'stasiun' || str_contains($clean, 'station')) {
            return 'station';
        }
        if (str_contains($clean, 'spot_kamera') || str_contains($clean, 'nama_spot') || $clean === 'nama_lokasi' || $clean === 'titik_kamera') {
            return 'nama_lokasi';
        }
        if (str_contains($clean, 'merek_kamera')) {
            return 'merek_kamera';
        }
        if (str_contains($clean, 'tipe_model_kamera') || str_contains($clean, 'model_kamera')) {
            return 'model_kamera';
        }
        if (str_contains($clean, 'model_perangkat') || $clean === 'nama_dvr' || $clean === 'dvr') {
            return 'nama_dvr';
        }
        if (str_contains($clean, 'jenis_perangkat')) {
            return 'jenis_perangkat';
        }
        if ($clean === 'username' || str_contains($clean, 'user_dvr') || $clean === 'username_dvr') {
            return 'username_dvr';
        }
        if (str_contains($clean, 'password') || $clean === 'pass' || $clean === 'password_dvr') {
            return 'password_dvr';
        }
        if (str_contains($clean, 'port_rtsp') || $clean === 'port' || $clean === 'port_local') {
            return 'port_rtsp';
        }
        if (str_contains($clean, 'nomor_channel') || $clean === 'channel' || $clean === 'ch') {
            return 'channel';
        }
        if (str_contains($clean, 'ip_public') || str_contains($clean, 'domain_name') || str_contains($clean, 'ip_rtsp') || $clean === 'ip_public') {
            return 'ip_public';
        }
        if ($clean === 'ip_local' || $clean === 'ip_lokal' || $clean === 'ip_lan') {
            return 'ip_local';
        }
        if (str_contains($clean, 'rtsp_link') || str_contains($clean, 'rtsp_url') || str_contains($clean, 'link_rtsp')) {
            return 'rtsp_link';
        }
        if (str_contains($clean, 'kategori_kamera') || str_contains($clean, 'kategori')) {
            return 'kategori_kamera';
        }

        return $clean;
    }

    /**
     * Proses rows data dan simpan ke database dengan transaksi atomik.
     *
     * @param array<int, array<string, string>> $rows
     * @return array{
     *     success: bool,
     *     total_rows: int,
     *     imported_units: int,
     *     imported_dvrs: int,
     *     imported_cameras: int,
     *     errors: array<string>,
     * }
     */
    private function processRows(array $rows): array
    {
        $errors = [];
        $importedUnits = [];
        $importedDvrs = [];
        $importedCameras = 0;

        // Variabel untuk mempertahankan konteks DVR/Unit sebelumnya jika baris berikutnya kosong (merged cells Excel)
        $lastUnit = null;
        $lastDvr = null;
        $lastDvrName = '';
        $lastIpPublic = '';
        $lastPortRtsp = 554;
        $lastUsername = 'admin';
        $lastPassword = 'Xtend123';

        DB::beginTransaction();

        try {
            foreach ($rows as $row) {
                $rowNum = $row['_row_number'] ?? '?';

                $kodeUnit = trim($row['kode_unit'] ?? '');
                $namaUnit = trim($row['nama_unit'] ?? '');
                $station = trim($row['station'] ?? '');
                $namaSpot = trim($row['nama_lokasi'] ?? '');

                $namaDvr = trim($row['nama_dvr'] ?? '');
                $ipPublic = trim($row['ip_public'] ?? '');
                $ipLocal = trim($row['ip_local'] ?? '');
                $portRtsp = ! empty($row['port_rtsp']) ? (int) $row['port_rtsp'] : 0;
                $userDvr = trim($row['username_dvr'] ?? '');
                $passDvr = trim($row['password_dvr'] ?? '');
                $channel = ! empty($row['channel']) ? (int) $row['channel'] : null;
                $rtspLink = trim($row['rtsp_link'] ?? '');
                $kategoriKamera = trim($row['kategori_kamera'] ?? '');

                // Jika kolom RTSP Link terisi, ekstrak detail koneksi secara otomatis
                if ($rtspLink !== '') {
                    $parsedRtsp = $this->parseRtspUrl($rtspLink);
                    if ($parsedRtsp) {
                        if ($userDvr === '') $userDvr = $parsedRtsp['user'] ?? '';
                        if ($passDvr === '') $passDvr = $parsedRtsp['pass'] ?? '';
                        if ($portRtsp === 0) $portRtsp = $parsedRtsp['port'] ?? 554;
                        if ($ipPublic === '' && $ipLocal === '') {
                            $host = $parsedRtsp['host'] ?? '';
                            if ($this->isPrivateIp($host)) {
                                $ipLocal = $host;
                            } else {
                                $ipPublic = $host;
                            }
                        }
                        if ($channel === null && isset($parsedRtsp['channel'])) {
                            $channel = (int) $parsedRtsp['channel'];
                        }
                    }
                }

                // Warisi konteks jika baris ini bagian dari unit/DVR sebelumnya (seperti di format tabel PTPN IV)
                if ($namaUnit === '' && $lastUnit !== null) {
                    $unit = $lastUnit;
                } elseif ($namaUnit !== '') {
                    // Cari atau buat Unit
                    $unit = $this->resolveUnit($kodeUnit, $namaUnit);
                    if ($lastUnit !== null && $lastUnit->id !== $unit->id) {
                        // Reset konteks jika berpindah ke unit lain
                        $lastDvr = null;
                        $lastDvrName = '';
                        $lastIpPublic = '';
                        $lastPortRtsp = 554;
                    }
                    $lastUnit = $unit;
                } else {
                    continue; // Abaikan baris tanpa identitas unit
                }

                $importedUnits[$unit->id] = true;

                // Warisi nama DVR dari baris sebelumnya jika di baris ini kosong
                if ($namaDvr === '' && $lastDvrName !== '' && $lastDvr !== null && $lastDvr->unit_id === $unit->id) {
                    $namaDvr = $lastDvrName;
                } elseif ($namaDvr === '') {
                    $namaDvr = "DVR {$unit->nama}";
                } elseif (! Str::startsWith(strtoupper($namaDvr), ['DVR', 'XVR', 'NVR'])) {
                    $namaDvr = "DVR {$namaDvr}";
                }
                $lastDvrName = $namaDvr;

                // Tentukan data koneksi DVR
                if ($ipPublic !== '') $lastIpPublic = $ipPublic;
                if ($portRtsp > 0) $lastPortRtsp = $portRtsp;
                if ($userDvr !== '') $lastUsername = $userDvr;
                if ($passDvr !== '') $lastPassword = $passDvr;

                $effectiveIp = $ipPublic ?: ($ipLocal ?: $lastIpPublic);
                $effectivePort = $portRtsp > 0 ? $portRtsp : $lastPortRtsp;
                $effectiveUser = $userDvr ?: $lastUsername;
                $effectivePass = $passDvr ?: $lastPassword;

                if ($effectiveIp === '') {
                    // Coba cari DVR yang sudah ada di unit ini
                    $existingDvr = $unit->dvrs()->first();
                    if ($existingDvr) {
                        $effectiveIp = $existingDvr->ip_public ?: $existingDvr->ip_local;
                        $effectivePort = $existingDvr->port_public ?: $existingDvr->port_local;
                    }
                }

                // Tentukan nama DVR yang rapi
                if ($namaDvr === '') {
                    $namaDvr = "DVR {$unit->nama}";
                } elseif (! Str::startsWith(strtoupper($namaDvr), ['DVR', 'XVR', 'NVR'])) {
                    $namaDvr = "DVR {$namaDvr}";
                }

                // Cek IP publik vs lokal
                $isPrivate = $this->isPrivateIp($effectiveIp);
                $finalIpLocal = $isPrivate ? $effectiveIp : ($ipLocal ?: $effectiveIp);
                $finalIpPublic = ! $isPrivate ? $effectiveIp : ($ipPublic ?: null);

                // Simpan atau update DVR
                $dvr = Dvr::updateOrCreate(
                    [
                        'unit_id' => $unit->id,
                        'nama' => $namaDvr,
                    ],
                    [
                        'ip_local' => $finalIpLocal ?: '127.0.0.1',
                        'port_local' => $effectivePort > 0 ? $effectivePort : 554,
                        'ip_public' => $finalIpPublic ?: null,
                        'port_public' => $finalIpPublic ? ($effectivePort > 0 ? $effectivePort : 554) : null,
                        'username' => $effectiveUser ?: 'admin',
                        'password' => $effectivePass ?: 'Xtend123',
                    ]
                );
                $importedDvrs[$dvr->id] = true;
                $lastDvr = $dvr;

                // Simpan kamera jika channel valid (1-16)
                if ($channel !== null && $channel >= 1 && $channel <= 16) {
                    $lokasiFinal = $namaSpot !== '' ? $namaSpot : "Kamera Channel {$channel}";
                    $kategoriFinal = $kategoriKamera ?: ($station ?: null);

                    Camera::updateOrCreate(
                        [
                            'dvr_id' => $dvr->id,
                            'channel' => $channel,
                        ],
                        [
                            'nama_lokasi' => $lokasiFinal,
                            'kategori' => $kategoriFinal,
                        ]
                    );
                    $importedCameras++;
                }
            }

            DB::commit();

            return [
                'success' => count($errors) === 0 || count($importedDvrs) > 0,
                'total_rows' => count($rows),
                'imported_units' => count($importedUnits),
                'imported_dvrs' => count($importedDvrs),
                'imported_cameras' => $importedCameras,
                'errors' => $errors,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();

            return [
                'success' => false,
                'total_rows' => count($rows),
                'imported_units' => 0,
                'imported_dvrs' => 0,
                'imported_cameras' => 0,
                'errors' => ['Terjadi kesalahan saat memproses data: '.$e->getMessage()],
            ];
        }
    }

    /**
     * Cari unit yang cocok berdasarkan Kode SAP atau Nama, atau buat baru jika belum ada.
     */
    private function resolveUnit(string $kode, string $nama): Unit
    {
        $unit = null;
        if ($kode !== '') {
            $unit = Unit::where('kode', $kode)->first();
        }

        if (! $unit && $nama !== '') {
            $unit = Unit::where('nama', $nama)->first();
        }

        // Tentukan kategori unit secara cerdas
        $kategori = 'kebun';
        $lower = strtolower($nama);
        if (str_contains($lower, 'pks') || str_contains($lower, 'pabrik')) {
            $kategori = 'pks';
        } elseif (str_contains($lower, 'biogas')) {
            $kategori = 'biogas';
        } elseif (str_contains($lower, 'ro') || str_contains($lower, 'regional')) {
            $kategori = 'ro';
        }

        $kodeFinal = $kode !== '' ? $kode : strtoupper(Str::slug(substr($nama, 0, 8), '-'));

        if (! $unit) {
            $unit = Unit::create([
                'kode' => $kodeFinal,
                'nama' => $nama,
                'kategori' => $kategori,
            ]);
        } else {
            $unit->update([
                'nama' => $nama,
                'kategori' => $kategori,
            ]);
        }

        return $unit;
    }

    /**
     * Ekstrak kredensial dan endpoint dari format RTSP Dahua standar.
     * Contoh: rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=1&subtype=0
     *
     * @return array{user?: string, pass?: string, host?: string, port?: int, channel?: int}|null
     */
    private function parseRtspUrl(string $url): ?array
    {
        if (! preg_match('#^rtsp://(?:([^:@]+)(?::([^@]+))?@)?([^:/]+)(?::(\d+))?(/.*)?$#i', $url, $m)) {
            return null;
        }

        $result = [
            'user' => $m[1] ?: 'admin',
            'pass' => $m[2] ?: 'Xtend123',
            'host' => $m[3] ?: '',
            'port' => ! empty($m[4]) ? (int) $m[4] : 554,
        ];

        $pathAndQuery = $m[5] ?? '';
        if (preg_match('/channel=(\d+)/i', $pathAndQuery, $chMatch)) {
            $result['channel'] = (int) $chMatch[1];
        }

        return $result;
    }

    /**
     * Periksa apakah alamat IP merupakan IP privat (LAN/intranet).
     */
    private function isPrivateIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return true; // Termasuk private IP seperti 10.x, 192.168.x, 172.16-31.x
        }

        // Cek juga subnet 20.x yang umum digunakan intranet internal VPN perusahaan
        if (str_starts_with($ip, '20.')) {
            return true;
        }

        return false;
    }

    /**
     * Membangkitkan file CSV template yang 100% presisi dan rapi sesuai panduan resmi PTPN IV.
     * Menggunakan UTF-8 BOM dan direktif sep=; agar Microsoft Excel di seluruh OS langsung memecah kolom A-R secara sempurna.
     */
    public function generateTemplateCsv(string $delimiter = ';'): string
    {
        $handle = fopen('php://temp', 'r+');
        
        // 1. UTF-8 BOM agar aksen & karakter terbaca benar di Excel
        fwrite($handle, "\xEF\xBB\xBF");

        // 2. Direktif sep= agar Microsoft Excel (semua bahasa/locale) membuka kolom secara rapi & terpisah
        fwrite($handle, "sep={$delimiter}\r\n");

        // Header Resmi Standar PTPN IV (Tepat 18 Kolom Presisi)
        $headers = [
            'No',
            'Kode SAP Plant',
            'Nama Unit Usaha',
            'Station',
            'Evidence (Foto View Kamera)',
            'Nama Spot Kamera',
            'Merek Kamera',
            'Tipe/Model Kamera',
            'Lokasi Perangkat',
            'Merek Perangkat',
            'Model Perangkat',
            'Jenis Perangkat',
            'Username',
            'Password Perangkat Recorder',
            'Port RTSP',
            'Nomor Channel',
            'IP Public/Domain Name untuk RTSP',
            'RTSP Link (Key) Live Streaming',
        ];

        fputcsv($handle, $headers, $delimiter);

        // Contoh Data Sesuai Panduan Gambar & Hirarki Multi-Channel Resmi PTPN IV
        $samples = [
            // PKS Tanjung Medan - Channel 1
            [
                '1',
                '3F02',
                'PKS Tanjung Medan',
                'GERBANG',
                '#UNKNOWN!',
                'PAGAR',
                'Dahua',
                '',
                'PKS',
                'Dahua',
                'DH-XVR5116H-I3',
                'XVR',
                'admin',
                'Xtend123',
                '38003',
                '1',
                '118.97.163.51',
                'rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=1&subtype=0',
            ],
            // PKS Tanjung Medan - Channel 2 (Perangkat Recorder mewarisi Channel 1)
            [
                '',
                '3F02',
                'PKS Tanjung Medan',
                'JEMBATAN TIMBANG',
                '#UNKNOWN!',
                'TIMBANGAN 2',
                'Dahua',
                '',
                '',
                '',
                '',
                '',
                'admin',
                'Xtend123',
                '38003',
                '2',
                '118.97.163.51',
                'rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=2&subtype=0',
            ],
            // PKS Tanjung Medan - Channel 3
            [
                '',
                '3F02',
                'PKS Tanjung Medan',
                'JEMBATAN TIMBANG',
                '#UNKNOWN!',
                'TIMBANGAN 1',
                'Dahua',
                '',
                '',
                '',
                '',
                '',
                'admin',
                'Xtend123',
                '38003',
                '3',
                '118.97.163.51',
                'rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=3&subtype=0',
            ],
            // PKS Tanjung Medan - Channel 4
            [
                '',
                '3F02',
                'PKS Tanjung Medan',
                'PEKARANGAN',
                '#UNKNOWN!',
                'PEKARANGAN',
                'Dahua',
                '',
                '',
                '',
                '',
                '',
                'admin',
                'Xtend123',
                '38003',
                '4',
                '118.97.163.51',
                'rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=4&subtype=0',
            ],
            // PKS Sei Galuh - Channel 1
            [
                '2',
                '3F01',
                'PKS Sei Galuh',
                'GERBANG',
                '#UNKNOWN!',
                'PINTU GERBANG',
                'Dahua',
                '',
                'PKS',
                'Dahua',
                'DH-XVR5116H-I3',
                'XVR',
                'admin',
                'Xtend123',
                '38006',
                '1',
                '118.97.163.51',
                'rtsp://admin:Xtend123@118.97.163.51:38006/cam/realmonitor?channel=1&subtype=0',
            ],
            // PKS Sei Galuh - Channel 2 (Perangkat Recorder mewarisi Channel 1)
            [
                '',
                '3F01',
                'PKS Sei Galuh',
                'TIMBANGAN',
                '#UNKNOWN!',
                'TIMBANGAN 2 depan',
                'Dahua',
                '',
                '',
                '',
                '',
                '',
                'admin',
                'Xtend123',
                '38006',
                '2',
                '118.97.163.51',
                'rtsp://admin:Xtend123@118.97.163.51:38006/cam/realmonitor?channel=2&subtype=0',
            ],
        ];

        foreach ($samples as $row) {
            fputcsv($handle, $row, $delimiter);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv ?: '';
    }

    /**
     * Membangkitkan file asli Microsoft Excel (.xlsx) dengan formatting rapi (warna hijau resmi, merged cells, border, lebar kolom pas).
     */
    public function generateTemplateXlsx(string $destinationPath): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($destinationPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }

        // [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
            '<Default Extension="xml" ContentType="application/xml"/>' .
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
            '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
            '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
            '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // xl/_rels/workbook.xml.rels
        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' .
            '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);

        // xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
            '<sheets>' .
            '<sheet name="CCTV Inventory" sheetId="1" r:id="rId1"/>' .
            '</sheets>' .
            '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // xl/styles.xml
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<fonts count="3">' .
            '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>' .
            '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' .
            '<font><sz val="9.5"/><color rgb="FF166534"/><name val="Consolas"/></font>' .
            '</fonts>' .
            '<fills count="5">' .
            '<fill><patternFill patternType="none"/></fill>' .
            '<fill><patternFill patternType="gray125"/></fill>' .
            '<fill><patternFill patternType="solid"><fgColor rgb="FF385723"/></patternFill></fill>' . // 2: Hijau Resmi Header
            '<fill><patternFill patternType="solid"><fgColor rgb="FFE2EFDA"/></patternFill></fill>' . // 3: Soft Green RTSP
            '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>' . // 4: Alternate row
            '</fills>' .
            '<borders count="2">' .
            '<border><left/><right/><top/><bottom/><diagonal/></border>' .
            '<border>' .
            '<left style="thin"><color rgb="FFCBD5E1"/></left>' .
            '<right style="thin"><color rgb="FFCBD5E1"/></right>' .
            '<top style="thin"><color rgb="FFCBD5E1"/></top>' .
            '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>' .
            '</border>' .
            '</borders>' .
            '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
            '<cellXfs count="6">' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' . // 0: default
            '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' . // 1: header green
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' . // 2: data left
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 3: data center
            '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 4: data code monospace
            '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' . // 5: data RTSP link highlight
            '</cellXfs>' .
            '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);

        // Lebar Kolom Presisi
        $colWidths = [
            1 => 6,   // A: No
            2 => 16,  // B: Kode SAP Plant
            3 => 24,  // C: Nama Unit Usaha
            4 => 20,  // D: Station
            5 => 26,  // E: Evidence
            6 => 22,  // F: Nama Spot Kamera
            7 => 15,  // G: Merek Kamera
            8 => 18,  // H: Tipe/Model Kamera
            9 => 16,  // I: Lokasi Perangkat
            10 => 16, // J: Merek Perangkat
            11 => 22, // K: Model Perangkat
            12 => 14, // L: Jenis Perangkat
            13 => 14, // M: Username
            14 => 26, // N: Password
            15 => 14, // O: Port RTSP
            16 => 16, // P: Nomor Channel
            17 => 32, // Q: IP Public / Domain
            18 => 78, // R: RTSP Link
        ];

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<cols>';
        foreach ($colWidths as $colNum => $width) {
            $sheet .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
        }
        $sheet .= '</cols><sheetData>';

        $rows = [
            // Baris 1: Header Grup (Hijau Tua, Bold Putih)
            [
                ['v' => 'No', 's' => 1],
                ['v' => 'Kode SAP Plant', 's' => 1],
                ['v' => 'Nama Unit Usaha', 's' => 1],
                ['v' => 'Station', 's' => 1],
                ['v' => 'Evidence (Foto View Kamera)', 's' => 1],
                ['v' => 'Perangkat Kamera CCTV', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => 'Perangkat Recorder', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => 'Username', 's' => 1],
                ['v' => 'Password Perangkat Recorder', 's' => 1],
                ['v' => 'Real-time Streaming Protocol (RTSP)', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => '', 's' => 1],
            ],
            // Baris 2: Sub-Header Kolom
            [
                ['v' => '', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => 'Nama Spot Kamera', 's' => 1],
                ['v' => 'Merek Kamera', 's' => 1],
                ['v' => 'Tipe/Model Kamera', 's' => 1],
                ['v' => 'Lokasi Perangkat', 's' => 1],
                ['v' => 'Merek Perangkat', 's' => 1],
                ['v' => 'Model Perangkat', 's' => 1],
                ['v' => 'Jenis Perangkat', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => '', 's' => 1],
                ['v' => 'Port RTSP', 's' => 1],
                ['v' => 'Nomor Channel', 's' => 1],
                ['v' => 'IP Public/Domain Name untuk RTSP', 's' => 1],
                ['v' => 'RTSP Link (Key) Live Streaming', 's' => 1],
            ],
            // Baris 3: PKS Tanjung Medan - Channel 1
            [
                ['v' => '1', 's' => 3],
                ['v' => '3F02', 's' => 4],
                ['v' => 'PKS Tanjung Medan', 's' => 2],
                ['v' => 'GERBANG', 's' => 3],
                ['v' => '#UNKNOWN!', 's' => 3],
                ['v' => 'PAGAR', 's' => 2],
                ['v' => 'Dahua', 's' => 3],
                ['v' => '', 's' => 2],
                ['v' => 'PKS', 's' => 3],
                ['v' => 'Dahua', 's' => 3],
                ['v' => 'DH-XVR5116H-I3', 's' => 2],
                ['v' => 'XVR', 's' => 3],
                ['v' => 'admin', 's' => 3],
                ['v' => 'Xtend123', 's' => 3],
                ['v' => '38003', 's' => 3],
                ['v' => '1', 's' => 3],
                ['v' => '118.97.163.51', 's' => 4],
                ['v' => 'rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=1&subtype=0', 's' => 5],
            ],
            // Baris 4: Channel 2 (Perangkat Recorder di-inherit)
            [
                ['v' => '', 's' => 3],
                ['v' => '3F02', 's' => 4],
                ['v' => 'PKS Tanjung Medan', 's' => 2],
                ['v' => 'JEMBATAN TIMBANG', 's' => 3],
                ['v' => '#UNKNOWN!', 's' => 3],
                ['v' => 'TIMBANGAN 2', 's' => 2],
                ['v' => 'Dahua', 's' => 3],
                ['v' => '', 's' => 2],
                ['v' => '', 's' => 3],
                ['v' => '', 's' => 3],
                ['v' => '', 's' => 2],
                ['v' => '', 's' => 3],
                ['v' => 'admin', 's' => 3],
                ['v' => 'Xtend123', 's' => 3],
                ['v' => '38003', 's' => 3],
                ['v' => '2', 's' => 3],
                ['v' => '118.97.163.51', 's' => 4],
                ['v' => 'rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=2&subtype=0', 's' => 5],
            ],
            // Baris 5: Channel 3
            [
                ['v' => '', 's' => 3],
                ['v' => '3F02', 's' => 4],
                ['v' => 'PKS Tanjung Medan', 's' => 2],
                ['v' => 'JEMBATAN TIMBANG', 's' => 3],
                ['v' => '#UNKNOWN!', 's' => 3],
                ['v' => 'TIMBANGAN 1', 's' => 2],
                ['v' => 'Dahua', 's' => 3],
                ['v' => '', 's' => 2],
                ['v' => '', 's' => 3],
                ['v' => '', 's' => 3],
                ['v' => '', 's' => 2],
                ['v' => '', 's' => 3],
                ['v' => 'admin', 's' => 3],
                ['v' => 'Xtend123', 's' => 3],
                ['v' => '38003', 's' => 3],
                ['v' => '3', 's' => 3],
                ['v' => '118.97.163.51', 's' => 4],
                ['v' => 'rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=3&subtype=0', 's' => 5],
            ],
            // Baris 6: Channel 4
            [
                ['v' => '', 's' => 3],
                ['v' => '3F02', 's' => 4],
                ['v' => 'PKS Tanjung Medan', 's' => 2],
                ['v' => 'PEKARANGAN', 's' => 3],
                ['v' => '#UNKNOWN!', 's' => 3],
                ['v' => 'PEKARANGAN', 's' => 2],
                ['v' => 'Dahua', 's' => 3],
                ['v' => '', 's' => 2],
                ['v' => '', 's' => 3],
                ['v' => '', 's' => 3],
                ['v' => '', 's' => 2],
                ['v' => '', 's' => 3],
                ['v' => 'admin', 's' => 3],
                ['v' => 'Xtend123', 's' => 3],
                ['v' => '38003', 's' => 3],
                ['v' => '4', 's' => 3],
                ['v' => '118.97.163.51', 's' => 4],
                ['v' => 'rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=4&subtype=0', 's' => 5],
            ],
            // Baris 7: PKS Sei Galuh - Channel 1
            [
                ['v' => '2', 's' => 3],
                ['v' => '3F01', 's' => 4],
                ['v' => 'PKS Sei Galuh', 's' => 2],
                ['v' => 'GERBANG', 's' => 3],
                ['v' => '#UNKNOWN!', 's' => 3],
                ['v' => 'PINTU GERBANG', 's' => 2],
                ['v' => 'Dahua', 's' => 3],
                ['v' => '', 's' => 2],
                ['v' => 'PKS', 's' => 3],
                ['v' => 'Dahua', 's' => 3],
                ['v' => 'DH-XVR5116H-I3', 's' => 2],
                ['v' => 'XVR', 's' => 3],
                ['v' => 'admin', 's' => 3],
                ['v' => 'Xtend123', 's' => 3],
                ['v' => '38006', 's' => 3],
                ['v' => '1', 's' => 3],
                ['v' => '118.97.163.51', 's' => 4],
                ['v' => 'rtsp://admin:Xtend123@118.97.163.51:38006/cam/realmonitor?channel=1&subtype=0', 's' => 5],
            ],
            // Baris 8: PKS Sei Galuh - Channel 2
            [
                ['v' => '', 's' => 3],
                ['v' => '3F01', 's' => 4],
                ['v' => 'PKS Sei Galuh', 's' => 2],
                ['v' => 'TIMBANGAN', 's' => 3],
                ['v' => '#UNKNOWN!', 's' => 3],
                ['v' => 'TIMBANGAN 2 depan', 's' => 2],
                ['v' => 'Dahua', 's' => 3],
                ['v' => '', 's' => 2],
                ['v' => '', 's' => 3],
                ['v' => '', 's' => 3],
                ['v' => '', 's' => 2],
                ['v' => '', 's' => 3],
                ['v' => 'admin', 's' => 3],
                ['v' => 'Xtend123', 's' => 3],
                ['v' => '38006', 's' => 3],
                ['v' => '2', 's' => 3],
                ['v' => '118.97.163.51', 's' => 4],
                ['v' => 'rtsp://admin:Xtend123@118.97.163.51:38006/cam/realmonitor?channel=2&subtype=0', 's' => 5],
            ],
        ];

        foreach ($rows as $rowIndex => $rowCells) {
            $rowNum = $rowIndex + 1;
            $rowHeight = ($rowNum <= 2) ? ' ht="26" customHeight="1"' : ' ht="20" customHeight="1"';
            $sheet .= '<row r="' . $rowNum . '"' . $rowHeight . '>';

            foreach ($rowCells as $colIndex => $cellInfo) {
                $colLetters = $this->indexToColLetters($colIndex);
                $cellRef = $colLetters . $rowNum;
                $val = is_array($cellInfo) ? ($cellInfo['v'] ?? '') : (string) $cellInfo;
                $style = is_array($cellInfo) ? ($cellInfo['s'] ?? 0) : 0;

                $escaped = htmlspecialchars($val, ENT_XML1, 'UTF-8');
                $sheet .= '<c r="' . $cellRef . '" s="' . $style . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>';
            }
            $sheet .= '</row>';
        }
        $sheet .= '</sheetData>';

        // Merged Cells persis dengan panduan resmi
        $merges = [
            'A1:A2', // No
            'B1:B2', // Kode SAP Plant
            'C1:C2', // Nama Unit Usaha
            'D1:D2', // Station
            'E1:E2', // Evidence
            'F1:H1', // Perangkat Kamera CCTV
            'I1:L1', // Perangkat Recorder
            'M1:M2', // Username
            'N1:N2', // Password Perangkat Recorder
            'O1:R1', // Real-time Streaming Protocol (RTSP)
        ];

        $sheet .= '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $range) {
            $sheet .= '<mergeCell ref="' . $range . '"/>';
        }
        $sheet .= '</mergeCells>';

        $sheet .= '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);

        $zip->close();
        return true;
    }

    /**
     * Konversi indeks angka 0, 1, 2 ke kode huruf kolom Excel A, B, C.
     */
    private function indexToColLetters(int $idx): string
    {
        $letters = '';
        $idx++;
        while ($idx > 0) {
            $mod = ($idx - 1) % 26;
            $letters = chr(65 + $mod) . $letters;
            $idx = (int) (($idx - $mod) / 26);
        }
        return $letters;
    }
}
