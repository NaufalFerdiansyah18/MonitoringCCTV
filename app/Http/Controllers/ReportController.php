<?php

namespace App\Http\Controllers;

use App\Models\Camera;
use App\Models\CameraDowntime;
use App\Models\CameraMonitorRun;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports)
    {
        //
    }

    public function index(Request $request): View
    {
        [$from, $to, $unitId, $kategori, $scope, $preset, $cameraId] = $this->parseFilters($request);

        $data = $this->reports->build(
            Auth::user(),
            $from,
            $to,
            $unitId,
            $kategori,
            $scope,
            $cameraId
        );

        return view('reports.index', array_merge($data, [
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'unit_id' => $unitId,
                'kategori' => $data['appliedKategori'],
                'camera_id' => $data['appliedCameraId'],
                'scope' => $scope,
                'preset' => $preset,
            ],
        ]));
    }

    public function updateNote(Request $request, CameraDowntime $downtime): RedirectResponse
    {
        $user = Auth::user();
        $allowedUnitIds = $user->allowedUnits()->pluck('id')->all();
        abort_unless(in_array($downtime->unit_id, $allowedUnitIds, true), 403);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $downtime->update([
            'note' => isset($validated['note']) && trim($validated['note']) !== ''
                ? trim($validated['note'])
                : null,
        ]);

        return back()->with('success', 'Catatan tindak lanjut insiden berhasil disimpan.');
    }

    public function reset(): RedirectResponse
    {
        abort_unless(Auth::user()->isSuperadmin(), 403);

        DB::transaction(function () {
            CameraDowntime::query()->delete();
            CameraMonitorRun::query()->delete();
            Camera::query()->update([
                'is_online' => false,
                'last_checked_at' => null,
                'latency_ms' => null,
            ]);
        });

        return redirect()->route('reports.index')
            ->with('success', 'Jam offline dan seluruh riwayat laporan berhasil direset. Penghitungan baru dimulai dari 0.');
    }

    public function export(Request $request): Response
    {
        [$from, $to, $unitId, $kategori, $scope, $_preset, $cameraId] = $this->parseFilters($request);

        $data = $this->reports->build(
            Auth::user(),
            $from,
            $to,
            $unitId,
            $kategori,
            $scope,
            $cameraId
        );

        $lines = [];
        $lines[] = 'sep=;';
        $lines[] = $this->csvRow(['LAPORAN MINGGUAN MONITORING CCTV PTPN IV REGIONAL III']);
        $lines[] = $this->csvRow(['Periode', $from->format('d/m/Y').' s/d '.$to->format('d/m/Y')]);
        $lines[] = $this->csvRow(['Uptime Keseluruhan', $data['summary']['overall_uptime_percent'] !== null ? $data['summary']['overall_uptime_percent'].'%' : 'Belum ada data']);
        $lines[] = $this->csvRow(['Total Kejadian Offline', (string) $data['summary']['total_incidents']]);
        $lines[] = '';

        $lines[] = $this->csvRow(['RINGKASAN PER UNIT']);
        $lines[] = $this->csvRow(['Kode Unit', 'Nama Unit', 'Kategori', 'Total Kamera', 'Online', 'Offline', 'Kejadian Putus', 'Gangguan DVR', 'Gangguan Kamera', 'Total Durasi Offline', 'Uptime (%)', 'Rata-rata Latensi (ms)']);
        foreach ($data['unitsSummary'] as $row) {
            $lines[] = $this->csvRow([
                $row['unit']->kode,
                $row['unit']->nama,
                strtoupper($row['unit']->kategori),
                (string) $row['total_cameras'],
                (string) $row['online_now'],
                (string) $row['offline_now'],
                (string) $row['incidents_count'],
                (string) $row['dvr_incidents'],
                (string) $row['camera_incidents'],
                $row['downtime_formatted'],
                $row['uptime_percent'] !== null ? $row['uptime_percent'].'%' : '-',
                $row['avg_latency_ms'] !== null ? (string) $row['avg_latency_ms'] : '-',
            ]);
        }

        $lines[] = '';
        $lines[] = $this->csvRow(['RIWAYAT KEJADIAN OFFLINE / INSIDEN']);
        $lines[] = $this->csvRow(['Unit', 'DVR', 'Channel', 'Nama Kamera', 'Mulai Offline', 'Kembali Online', 'Durasi', 'Jenis Gangguan', 'Catatan Teknisi']);
        foreach ($data['incidents'] as $incident) {
            $lines[] = $this->csvRow([
                $incident->unit?->nama ?? '-',
                $incident->dvr?->nama ?? '-',
                'CH '.($incident->camera?->channel ?? '-'),
                $incident->camera?->nama_lokasi ?? '-',
                $incident->started_at?->format('d/m/Y H:i:s') ?? '-',
                $incident->ended_at ? $incident->ended_at->format('d/m/Y H:i:s') : 'Masih Offline',
                $incident->overlap_formatted ?? '-',
                $incident->failure_scope === CameraDowntime::SCOPE_DVR ? 'Gangguan DVR / Jaringan' : 'Kamera / Channel',
                $incident->note ?? '-',
            ]);
        }

        $csv = "\xEF\xBB\xBF".implode("\r\n", $lines)."\r\n";
        $filename = sprintf('laporan_cctv_%s_%s.csv', $from->format('Ymd'), $to->format('Ymd'));

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: ?int, 3: string, 4: string, 5: string, 6: ?int}
     */
    private function parseFilters(Request $request): array
    {
        $preset = (string) $request->query('preset', '7d');
        $today = now();

        if ($request->filled('from') && $request->filled('to')) {
            try {
                $from = Carbon::parse((string) $request->query('from'))->startOfDay();
                $to = Carbon::parse((string) $request->query('to'))->endOfDay();
                if ($from->greaterThan($to)) {
                    [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                }
                if ($from->toDateString() === $today->toDateString() && $to->toDateString() === $today->toDateString()) {
                    $preset = 'today';
                } elseif ($from->toDateString() === $today->copy()->subDays(6)->toDateString() && $to->toDateString() === $today->toDateString()) {
                    $preset = '7d';
                } elseif ($from->toDateString() === $today->copy()->subDays(29)->toDateString() && $to->toDateString() === $today->toDateString()) {
                    $preset = '30d';
                } else {
                    $preset = 'custom';
                }
            } catch (\Throwable) {
                $from = $today->copy()->subDays(6)->startOfDay();
                $to = $today->copy()->endOfDay();
                $preset = '7d';
            }
        } elseif ($preset === '30d') {
            $from = $today->copy()->subDays(29)->startOfDay();
            $to = $today->copy()->endOfDay();
        } elseif ($preset === 'today') {
            $from = $today->copy()->startOfDay();
            $to = $today->copy()->endOfDay();
        } else {
            $preset = '7d';
            $from = $today->copy()->subDays(6)->startOfDay();
            $to = $today->copy()->endOfDay();
        }

        $unitId = $request->filled('unit_id') ? $request->integer('unit_id') : null;
        $kategori = trim((string) $request->query('kategori', ''));
        $scope = trim((string) $request->query('scope', ''));
        $cameraId = $request->filled('camera_id') ? $request->integer('camera_id') : null;

        return [$from, $to, $unitId, $kategori, $scope, $preset, $cameraId];
    }

    /**
     * @param  array<int, string>  $fields
     */
    private function csvRow(array $fields): string
    {
        return implode(';', array_map(function (string $val) {
            $clean = str_replace(["\r", "\n", '"'], [' ', ' ', '""'], $val);

            return '"'.$clean.'"';
        }, $fields));
    }
}
