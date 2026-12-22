@extends('layouts.app')

@section('title', 'Laporan Mingguan CCTV — Monitoring CCTV')

@push('styles')
<style>
    .rep-notice-box {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 18px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: var(--radius-md);
        color: #92400e;
        font-size: 13.5px;
        line-height: 1.5;
        margin-bottom: 18px;
    }
    .rep-notice-box svg {
        width: 20px;
        height: 20px;
        flex-shrink: 0;
        margin-top: 2px;
        color: #d97706;
    }
    .rep-notice-box code {
        background: rgba(146, 64, 14, 0.1);
        padding: 2px 6px;
        border-radius: 4px;
        font-family: var(--font-mono);
        font-size: 12px;
    }

    .rep-filter-card {
        background: var(--card-bg);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-lg);
        padding: 16px 18px;
        margin-bottom: 18px;
        box-shadow: var(--shadow-subtle);
    }
    .rep-filter-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 12px;
        margin-bottom: 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    .rep-preset-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .rep-preset-label {
        font-size: 12px;
        font-weight: 700;
        color: var(--text-muted);
        margin-right: 4px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .rep-period-badge {
        font-size: 12px;
        font-weight: 600;
        color: var(--primary);
        background: var(--primary-light);
        padding: 5px 10px;
        border-radius: 999px;
    }
    .rep-filter-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
        gap: 10px;
        align-items: end;
    }
    .rep-field label {
        display: block;
        font-size: 11.5px;
        font-weight: 600;
        color: var(--text-muted);
        margin-bottom: 5px;
    }
    .rep-field input,
    .rep-field select {
        width: 100%;
        height: 38px;
        padding: 0 10px;
        font-size: 13px;
        border: 1px solid var(--card-border);
        border-radius: var(--radius-md);
        background: #fff;
        color: var(--text-body);
    }
    .rep-filter-action {
        display: flex;
        gap: 8px;
    }

    .rep-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    .rep-stat-card {
        background: var(--card-bg);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-lg);
        padding: 16px 18px;
        box-shadow: var(--shadow-subtle);
        border-top: 3px solid var(--primary);
    }
    .rep-stat-card.is-warn { border-top-color: #d97706; }
    .rep-stat-card.is-info { border-top-color: #0284c7; }
    .rep-stat-label {
        font-size: 12px;
        font-weight: 700;
        color: var(--text-muted);
        margin-bottom: 6px;
    }
    .rep-stat-value {
        font-size: 24px;
        font-weight: 800;
        color: var(--text-heading);
        line-height: 1.2;
    }
    .rep-stat-sub {
        font-size: 12px;
        color: var(--text-muted);
        margin-top: 6px;
        line-height: 1.45;
    }

    .rep-section-head {
        margin: 24px 0 10px;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
    .rep-section-title {
        font-size: 15.5px;
        font-weight: 700;
        color: var(--text-heading);
    }
    .rep-section-desc {
        font-size: 12.5px;
        color: var(--text-muted);
        margin-top: 2px;
    }
    .rep-section-count {
        font-size: 12px;
        font-weight: 600;
        color: var(--text-muted);
        background: #f1f5f9;
        padding: 4px 10px;
        border-radius: 999px;
    }

    .rep-uptime-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .rep-uptime-bar {
        width: 72px;
        height: 7px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        flex-shrink: 0;
    }
    .rep-uptime-fill {
        display: block;
        height: 100%;
        border-radius: 999px;
    }
    .rep-note-form {
        display: flex;
        gap: 6px;
        align-items: center;
    }
    .rep-note-input {
        min-width: 170px;
        padding: 6px 9px;
        font-size: 12.5px;
        border: 1px solid var(--card-border);
        border-radius: var(--radius-sm);
        background: #fff;
        color: var(--text-body);
    }
    .rep-badge-ok { background: #dcfce7; color: #15803d; }
    .rep-badge-warn { background: #fef3c7; color: #b45309; }
    .rep-badge-bad { background: #fee2e2; color: #b91c1c; }
    .rep-badge-muted { background: #f1f5f9; color: #64748b; }

    @media (max-width: 1024px) {
        .rep-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .rep-summary-grid { grid-template-columns: 1fr; }
        .rep-note-form { flex-direction: column; align-items: stretch; }
    }
    @media print {
        .sidebar, .mobile-header, .rep-no-print, .rep-note-form button { display: none !important; }
        .app, .main-content { display: block !important; width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .card, .rep-stat-card, .card-table-wrapper { box-shadow: none !important; break-inside: avoid; }
        .rep-note-input { border: none !important; padding: 0 !important; }
    }
</style>
@endpush

@section('content')
    <div class="page-head">
        <div class="page-head-title-wrap">
            <h1>Laporan Mingguan CCTV</h1>
            <p class="page-subtitle">
                Ringkasan kondisi kamera, berapa kali offline, lama waktu mati, serta kesiapan tiap unit (WIB).
            </p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;" class="rep-no-print">
            @if (auth()->user()->isSuperadmin())
                <form method="POST" action="{{ route('reports.reset') }}" style="display:inline;"
                      onsubmit="return confirm('Reset jam offline dan hapus seluruh riwayat laporan lama agar hitungan dimulai ulang dari 0?');">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm" title="Hapus riwayat lama &amp; mulai hitung ulang dari 0">
                        Reset Jam Offline
                    </button>
                </form>
            @endif
            <a class="btn btn-secondary btn-sm" href="{{ route('reports.export', request()->query()) }}">
                Export Excel / CSV
            </a>
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                Cetak / PDF
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success" style="margin-bottom:16px;">{{ session('success') }}</div>
    @endif

    @if ($summary['monitor_runs_count'] === 0)
        <div class="rep-notice-box rep-no-print">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <div>
                <div style="font-weight:700; margin-bottom:3px;">Belum ada hasil pengecekan otomatis pada periode tanggal ini</div>
                <div>
                    Untuk mulai merekam status online/offline dan menghitung persentase Uptime, jalankan pengecekan
                    <code>php artisan cctv:monitor</code> (atau aktifkan pengecekan otomatis tiap 5 menit dengan
                    <code>php artisan schedule:work</code>).
                </div>
            </div>
        </div>
    @endif

    {{-- Filter Toolbar --}}
    <form id="rep-filter-form" class="rep-filter-card rep-no-print" method="GET" action="{{ route('reports.index') }}" autocomplete="off">
        <div class="rep-filter-top">
            <div class="rep-preset-group">
                <span class="rep-preset-label">Periode Cepat:</span>
                <a class="btn btn-xs {{ $filters['preset'] === 'today' ? 'btn-primary' : 'btn-secondary' }}"
                   href="{{ route('reports.index', ['preset' => 'today', 'unit_id' => $filters['unit_id'], 'kategori' => $filters['kategori'], 'camera_id' => $filters['camera_id'], 'scope' => $filters['scope']]) }}">
                    Hari Ini
                </a>
                <a class="btn btn-xs {{ $filters['preset'] === '7d' ? 'btn-primary' : 'btn-secondary' }}"
                   href="{{ route('reports.index', ['preset' => '7d', 'unit_id' => $filters['unit_id'], 'kategori' => $filters['kategori'], 'camera_id' => $filters['camera_id'], 'scope' => $filters['scope']]) }}">
                    7 Hari Terakhir
                </a>
                <a class="btn btn-xs {{ $filters['preset'] === '30d' ? 'btn-primary' : 'btn-secondary' }}"
                   href="{{ route('reports.index', ['preset' => '30d', 'unit_id' => $filters['unit_id'], 'kategori' => $filters['kategori'], 'camera_id' => $filters['camera_id'], 'scope' => $filters['scope']]) }}">
                    30 Hari Terakhir
                </a>
            </div>
            <div class="rep-period-badge">
                Data: {{ \Carbon\Carbon::parse($filters['from'])->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($filters['to'])->format('d/m/Y') }}
            </div>
        </div>

        <div class="rep-filter-grid">
            <div class="rep-field">
                <label for="rep-from">Dari Tanggal</label>
                <input id="rep-from" type="date" name="from" value="{{ $filters['from'] }}">
            </div>
            <div class="rep-field">
                <label for="rep-to">Sampai Tanggal</label>
                <input id="rep-to" type="date" name="to" value="{{ $filters['to'] }}">
            </div>

            @if ($allowedUnits->count() > 1)
                <div class="rep-field">
                    <label for="rep-unit">Unit Operasional</label>
                    <select id="rep-unit" name="unit_id" autocomplete="off">
                        <option value="">Semua Unit ({{ $allowedUnits->count() }})</option>
                        @foreach ($allowedUnits as $u)
                            <option value="{{ $u->id }}" @selected($filters['unit_id'] == $u->id)>
                                {{ $u->kode }} — {{ $u->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($cameraKategoris->isNotEmpty())
                <div class="rep-field">
                    <label for="rep-kategori">Kategori Kamera</label>
                    <select id="rep-kategori" name="kategori" autocomplete="off">
                        <option value="">Semua Kategori ({{ $cameraKategoris->count() }})</option>
                        @foreach ($cameraKategoris as $kat)
                            <option value="{{ $kat }}" @selected($filters['kategori'] === $kat)>{{ ucfirst($kat) }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($availableCameras->isNotEmpty())
                <div class="rep-field">
                    <label for="rep-camera">Lokasi Kamera</label>
                    <select id="rep-camera" name="camera_id" autocomplete="off">
                        <option value="">Semua Lokasi ({{ $availableCameras->count() }})</option>
                        @foreach ($availableCameras as $cam)
                            <option value="{{ $cam->id }}" @selected($filters['camera_id'] == $cam->id)>
                                @if ($filters['unit_id'] === null && $allowedUnits->count() > 1)
                                    {{ $cam->dvr->unit->kode }} &bull; CH {{ $cam->channel }} — {{ $cam->nama_lokasi }}
                                @else
                                    CH {{ $cam->channel }} — {{ $cam->nama_lokasi }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="rep-field">
                <label for="rep-scope">Jenis Gangguan</label>
                <select id="rep-scope" name="scope" autocomplete="off">
                    <option value="">Semua Gangguan</option>
                    <option value="dvr" @selected($filters['scope'] === 'dvr')>Gangguan DVR / Internet</option>
                    <option value="camera" @selected($filters['scope'] === 'camera')>Kamera / Channel Mati</option>
                </select>
            </div>

            <div class="rep-filter-action">
                <button class="btn btn-primary btn-sm" type="submit" style="height:38px; flex:1;">Tampilkan</button>
                <a class="btn btn-secondary btn-sm" href="{{ route('reports.index') }}" style="height:38px;">Reset Filter</a>
            </div>
        </div>
    </form>

    {{-- Summary KPI Cards --}}
    @php
        $overallPct = $summary['overall_uptime_percent'];
        $overallLatency = $summary['avg_latency_ms'];
        $latencyLabel = $overallLatency === null
            ? 'Belum ada data respon'
            : ($overallLatency <= 500 ? 'Koneksi Lancar' : ($overallLatency <= 1500 ? 'Cukup Lambat' : 'Lambat / Berpotensi Buffering'));
    @endphp
    <div class="rep-summary-grid">
        <div class="rep-stat-card">
            <div class="rep-stat-label">Tingkat Kesiapan (Uptime)</div>
            <div class="rep-stat-value">
                {{ $overallPct !== null ? number_format($overallPct, 2).'%' : 'Belum Ada Data' }}
            </div>
            <div class="rep-stat-sub">
                Saat ini: <strong>{{ $summary['online_now'] }}</strong> hidup, <strong>{{ $summary['offline_now'] }}</strong> mati
                @if (($summary['unchecked_now'] ?? 0) > 0)
                    , <strong>{{ $summary['unchecked_now'] }}</strong> belum dicek
                @endif
                (dari {{ $summary['total_cameras'] }} kamera)
            </div>
        </div>

        <div class="rep-stat-card is-warn">
            <div class="rep-stat-label">Kejadian Kamera Offline</div>
            <div class="rep-stat-value">{{ $summary['total_incidents'] }} Kejadian</div>
            <div class="rep-stat-sub">
                {{ $summary['dvr_incidents'] }} akibat DVR/Internet &bull; {{ $summary['camera_incidents'] }} kamera tunggal
                @if ($summary['ongoing_incidents'] > 0)
                    &bull; <strong style="color:#b91c1c;">{{ $summary['ongoing_incidents'] }} sedang mati</strong>
                @endif
            </div>
        </div>

        <div class="rep-stat-card is-warn">
            <div class="rep-stat-label">Rata-rata Lama Mati / Kamera</div>
            <div class="rep-stat-value">{{ $summary['avg_downtime_formatted'] }}</div>
            <div class="rep-stat-sub">
                Total akumulasi semua kamera: {{ $summary['total_downtime_formatted'] }}<br>
                Dipantau: {{ $summary['monitored_formatted'] }} ({{ $summary['monitor_runs_count'] }}x cek)
            </div>
        </div>

        <div class="rep-stat-card is-info">
            <div class="rep-stat-label">Respon Koneksi DVR (Latensi)</div>
            <div class="rep-stat-value">
                {{ $overallLatency !== null ? $overallLatency.' ms' : 'Belum Ada Data' }}
            </div>
            <div class="rep-stat-sub">
                {{ $latencyLabel }}<br>
                Cek terakhir: {{ $summary['last_checked_at'] ? $summary['last_checked_at']->format('d/m/Y H:i').' WIB' : 'Belum pernah dicek' }}
            </div>
        </div>
    </div>

    {{-- Ringkasan Per Unit --}}
    <div class="rep-section-head">
        <div>
            <div class="rep-section-title">1. Rekap Kondisi &amp; Persentase Per Unit</div>
            <div class="rep-section-desc">Diurutkan dari unit dengan persentase kesiapan terendah agar masalah paling mendesak langsung terlihat.</div>
        </div>
        <span class="rep-section-count">{{ $unitsSummary->count() }} Unit</span>
    </div>

    @if ($unitsSummary->isEmpty())
        <div class="card empty">Tidak ada unit pada filter ini.</div>
    @else
        <div class="card-table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Unit Operasional</th>
                        <th>Kamera</th>
                        <th>Kondisi Sekarang</th>
                        <th>Berapa Kali Mati</th>
                        <th>Rata-rata Lama Mati</th>
                        <th>Respon Koneksi</th>
                        <th>Kesiapan (Uptime)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($unitsSummary as $row)
                        @php
                            $pct = $row['uptime_percent'];
                            $badgeClass = $pct === null ? 'rep-badge-muted' : ($pct >= 95 ? 'rep-badge-ok' : ($pct >= 80 ? 'rep-badge-warn' : 'rep-badge-bad'));
                            $statusWord = $pct === null ? 'Belum dicek' : ($pct >= 95 ? 'Baik' : ($pct >= 80 ? 'Perlu Cek' : 'Bermasalah'));
                            $barColor = $pct >= 95 ? '#16a34a' : ($pct >= 80 ? '#d97706' : '#dc2626');
                            $lat = $row['avg_latency_ms'];
                        @endphp
                        <tr>
                            <td>
                                <span class="unit-code">{{ $row['unit']->kode }}</span>
                                <strong style="color:var(--text-heading); margin-left:6px;">{{ $row['unit']->nama }}</strong>
                            </td>
                            <td>{{ $row['total_cameras'] }} kamera</td>
                            <td>
                                @if ($row['online_now'] > 0)
                                    <span class="badge rep-badge-ok">{{ $row['online_now'] }} Hidup</span>
                                @endif
                                @if ($row['offline_now'] > 0)
                                    <span class="badge rep-badge-bad">{{ $row['offline_now'] }} Mati</span>
                                @endif
                                @if (($row['unchecked_now'] ?? 0) > 0)
                                    <span class="badge rep-badge-muted">{{ $row['unchecked_now'] }} Belum dicek</span>
                                @endif
                                @if ($row['online_now'] === 0 && $row['offline_now'] === 0 && ($row['unchecked_now'] ?? 0) === 0)
                                    <span class="badge rep-badge-muted">0 Kamera</span>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $row['incidents_count'] }}x</strong>
                                @if ($row['incidents_count'] > 0)
                                    <div style="font-size:11px; color:var(--text-muted);">
                                        {{ $row['dvr_incidents'] }} DVR &bull; {{ $row['camera_incidents'] }} Kamera
                                    </div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $row['avg_downtime_formatted'] }}</strong>
                                @if ($row['downtime_seconds'] > 0 && $row['total_cameras'] > 1)
                                    <div style="font-size:11px; color:var(--text-muted);">
                                        Total gabungan: {{ $row['downtime_formatted'] }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($lat !== null)
                                    <span class="badge {{ $lat <= 500 ? 'rep-badge-ok' : ($lat <= 1500 ? 'rep-badge-warn' : 'rep-badge-bad') }}">
                                        {{ $lat }} ms &bull; {{ $lat <= 500 ? 'Lancar' : ($lat <= 1500 ? 'Sedang' : 'Lambat') }}
                                    </span>
                                @else
                                    <span style="color:var(--text-muted);">-</span>
                                @endif
                            </td>
                            <td>
                                @if ($pct !== null)
                                    <div class="rep-uptime-wrap">
                                        <span class="rep-uptime-bar">
                                            <span class="rep-uptime-fill" style="width:{{ $pct }}%; background:{{ $barColor }};"></span>
                                        </span>
                                        <span class="badge {{ $badgeClass }}">{{ number_format($pct, 2) }}% ({{ $statusWord }})</span>
                                    </div>
                                @else
                                    <span class="badge rep-badge-muted">Belum Ada Data</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Riwayat Kejadian Offline / Online --}}
    <div class="rep-section-head">
        <div>
            <div class="rep-section-title">2. Riwayat Kejadian Offline &rarr; Online (Kronologi Gangguan)</div>
            <div class="rep-section-desc">
                Setiap kamera mati tercatat jam mulainya dan otomatis berhenti saat kamera kembali hidup.
                @if ($filters['scope'] === 'camera')
                    <strong>Menampilkan khusus: Kamera / Channel Mati</strong> (persentase Uptime unit di atas tetap menghitung semua gangguan).
                @elseif ($filters['scope'] === 'dvr')
                    <strong>Menampilkan khusus: Gangguan DVR / Internet</strong> (persentase Uptime unit di atas tetap menghitung semua gangguan).
                @endif
            </div>
        </div>
        <span class="rep-section-count">{{ $incidents->count() }} Kejadian</span>
    </div>

    @if ($incidents->isEmpty())
        <div class="card empty">Tidak ada catatan kamera offline pada rentang tanggal yang dipilih.</div>
    @else
        <div class="card-table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Unit / DVR / Kamera</th>
                        <th>Mulai Offline</th>
                        <th>Kembali Online</th>
                        <th>Lama Mati</th>
                        <th>Sumber Gangguan</th>
                        <th>Catatan Teknisi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($incidents as $incident)
                        <tr>
                            <td>
                                <strong>{{ $incident->unit?->nama ?? '-' }}</strong>
                                <div style="font-size:12px; color:var(--text-muted);">
                                    {{ $incident->dvr?->nama ?? '-' }} &bull; CH {{ $incident->camera?->channel ?? '-' }} &mdash; {{ $incident->camera?->nama_lokasi ?? '-' }}
                                </div>
                            </td>
                            <td style="white-space:nowrap;">{{ $incident->started_at?->format('d/m/Y H:i').' WIB' }}</td>
                            <td style="white-space:nowrap;">
                                @if ($incident->ended_at)
                                    {{ $incident->ended_at->format('d/m/Y H:i').' WIB' }}
                                @else
                                    <span class="badge rep-badge-bad">Masih Offline</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;"><strong>{{ $incident->overlap_formatted }}</strong></td>
                            <td>
                                @if ($incident->failure_scope === \App\Models\CameraDowntime::SCOPE_DVR)
                                    <span class="badge rep-badge-warn">DVR / Internet Unit</span>
                                @else
                                    <span class="badge rep-badge-bad">Kamera / Kabel</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('reports.incidents.note', $incident) }}" class="rep-note-form">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text" name="note" class="rep-note-input"
                                           value="{{ $incident->note }}"
                                           maxlength="255"
                                           placeholder="Contoh: PLN padam / adaptor diganti...">
                                    <button type="submit" class="btn btn-secondary btn-xs">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Rekap Per Kamera --}}
    <div class="rep-section-head">
        <div>
            <div class="rep-section-title">3. Rincian Performa Per Kamera</div>
            <div class="rep-section-desc">Diurutkan dari kamera dengan durasi offline paling lama pada periode laporan.</div>
        </div>
        <span class="rep-section-count">{{ $camerasSummary->count() }} Kamera</span>
    </div>

    @if ($camerasSummary->isEmpty())
        <div class="card empty">Tidak ada kamera pada filter ini.</div>
    @else
        <div class="card-table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Titik Kamera</th>
                        <th>Unit / DVR</th>
                        <th>Kategori</th>
                        <th>Status Terakhir</th>
                        <th>Frekuensi Mati</th>
                        <th>Lama Mati</th>
                        <th>Kesiapan (Uptime)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($camerasSummary as $camRow)
                        @php
                            $pct = $camRow['uptime_percent'];
                            $badgeClass = $pct === null ? 'rep-badge-muted' : ($pct >= 95 ? 'rep-badge-ok' : ($pct >= 80 ? 'rep-badge-warn' : 'rep-badge-bad'));
                        @endphp
                        <tr>
                            <td>
                                <span class="unit-code">CH {{ $camRow['camera']->channel }}</span>
                                <strong style="margin-left:6px;">{{ $camRow['camera']->nama_lokasi }}</strong>
                            </td>
                            <td>
                                {{ $camRow['unit']->nama }}
                                <div style="font-size:11.5px; color:var(--text-muted);">{{ $camRow['dvr']->nama }}</div>
                            </td>
                            <td>{{ $camRow['camera']->kategori ?: '-' }}</td>
                            <td>
                                @if ($camRow['camera']->last_checked_at === null)
                                    <span class="badge rep-badge-muted">Belum dicek</span>
                                @elseif ($camRow['is_online'])
                                    <span class="badge rep-badge-ok">Hidup ({{ $camRow['latency_ms'] ?? 0 }} ms)</span>
                                @else
                                    <span class="badge rep-badge-bad">Mati</span>
                                @endif
                            </td>
                            <td>{{ $camRow['incidents_count'] }}x</td>
                            <td>{{ $camRow['downtime_formatted'] }}</td>
                            <td>
                                @if ($pct !== null)
                                    <span class="badge {{ $badgeClass }}">{{ number_format($pct, 2) }}%</span>
                                @else
                                    <span class="badge rep-badge-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('rep-filter-form');
        if (!form) return;

        const unitEl = document.getElementById('rep-unit');
        const kategoriEl = document.getElementById('rep-kategori');
        const cameraEl = document.getElementById('rep-camera');
        const scopeEl = document.getElementById('rep-scope');

        if (unitEl) {
            unitEl.addEventListener('change', function () {
                if (kategoriEl) kategoriEl.value = '';
                if (cameraEl) cameraEl.value = '';
                form.submit();
            });
        }

        if (kategoriEl) {
            kategoriEl.addEventListener('change', function () {
                if (cameraEl) cameraEl.value = '';
                form.submit();
            });
        }

        if (cameraEl) {
            cameraEl.addEventListener('change', function () {
                form.submit();
            });
        }

        if (scopeEl) {
            scopeEl.addEventListener('change', function () {
                form.submit();
            });
        }
    })();
</script>
@endpush
