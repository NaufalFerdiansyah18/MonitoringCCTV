@extends('layouts.app')

@section('title', 'Liveview — CCTV Monitoring')

@section('content')
    {{-- Clean Structured Dashboard Header --}}
    <div class="dash-header">
        <div class="dash-header-main">
            <div class="dash-header-title-row">
                <h1 class="dash-title">
                    @if ($selectedDvr)
                        Liveview &mdash; DVR {{ $selectedDvr->nama }}
                    @elseif ($selectedUnit)
                        Liveview &mdash; {{ $selectedUnit->nama }}
                    @else
                        Monitoring CCTV
                    @endif
                </h1>

                @if ($selectedUnit === null)
                    <span class="user-scope-pill">
                        @if (auth()->user()->isSuperadmin())
                            <svg class="scope-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                            </svg>
                            Superadmin &bull; Seluruh Unit
                        @else
                            <svg class="scope-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                            </svg>
                            Bagian {{ auth()->user()->technicalGroup?->nama ? ucfirst(auth()->user()->technicalGroup->nama) : 'Teknis' }} &bull; PTPN IV Regional III
                        @endif
                    </span>
                @else
                    <span class="badge badge-kategori badge-{{ strtolower($selectedUnit->kategori) }}">
                        Unit {{ ucfirst($selectedUnit->kategori) }}
                    </span>
                @endif
            </div>

            <p class="dash-subtitle">
                @if ($selectedDvr)
                    Menampilkan siaran DVR <strong>{{ $selectedDvr->nama }}</strong> pada Unit <strong>{{ $selectedUnit->nama }}</strong> ({{ $selectedUnit->kode }}).
                @elseif ($selectedUnit)
                    Menampilkan siaran kamera pada Unit <strong>{{ $selectedUnit->nama }}</strong> &bull; {{ $selectedUnit->dvrs->count() }} DVR &bull; {{ $selectedUnit->dvrs->sum(fn ($d) => $d->cameras->count()) }} Kamera terpasang.
                @else
                    @if (auth()->user()->isSuperadmin())
                        Pilih unit operasional (Kebun, PKS, atau Biogas) untuk memulai monitoring CCTV.
                    @else
                        Pilih unit operasional {{ auth()->user()->technicalGroup?->nama ? ucfirst(auth()->user()->technicalGroup->nama) : 'Teknis' }} untuk memulai monitoring CCTV.
                    @endif
                @endif
            </p>
        </div>

        <div class="dash-header-actions">
            @if ($selectedDvr)
                <a href="{{ route('dashboard', ['unit' => $selectedUnit->id]) }}" class="btn btn-secondary btn-sm">
                    Semua DVR di Unit
                </a>
                <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-sm">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    &larr; Ganti Unit
                </a>
            @elseif ($selectedUnit)
                <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-sm">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    &larr; Ganti Unit
                </a>
            @else
                {{-- Quick Overview Stats Bar --}}
                <div class="dash-summary-bar">
                    <div class="summary-chip" title="Total Unit yang dapat Anda akses">
                        <span class="chip-num">{{ $units->count() }}</span>
                        <span class="chip-label">Unit</span>
                    </div>
                    <div class="summary-sep"></div>
                    <div class="summary-chip" title="Total DVR aktif">
                        <span class="chip-num">{{ $units->sum(fn ($u) => $u->dvrs->count()) }}</span>
                        <span class="chip-label">DVR</span>
                    </div>
                    <div class="summary-sep"></div>
                    <div class="summary-chip" title="Total Kamera CCTV terpasang">
                        <span class="chip-num">{{ $units->sum(fn ($u) => $u->dvrs->sum(fn ($d) => $d->cameras->count())) }}</span>
                        <span class="chip-label">Kamera</span>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if (session('liveview_error'))
        <div class="alert alert-error">{{ session('liveview_error') }}</div>
    @endif

    @if ($selectedUnit === null)
        @php
            $unitCategories = $units->pluck('kategori')->unique()->values();
        @endphp

        {{-- Clean Enterprise Filter Toolbar --}}
        <div class="unit-filter-toolbar">
            <div class="unit-filter-left">
                <div class="unit-search-box">
                    <svg class="unit-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="unit-search" placeholder="Cari nama atau kode unit..." onkeyup="filterUnitCards()">
                </div>

                @if ($unitCategories->count() > 1)
                    <div class="unit-cat-filter" id="category-filter-tabs">
                        <button type="button" class="unit-cat-pill active" onclick="filterByCategory('all', this)">Semua ({{ $units->count() }})</button>
                        @foreach ($unitCategories as $cat)
                            @php $catCount = $units->where('kategori', $cat)->count(); @endphp
                            <button type="button" class="unit-cat-pill" onclick="filterByCategory('{{ $cat }}', this)">
                                {{ ucfirst($cat) }} ({{ $catCount }})
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="unit-single-cat-badge">
                        <span class="badge badge-kategori badge-{{ strtolower($unitCategories->first() ?? 'teknis') }}">
                            Kategori: {{ ucfirst($unitCategories->first() ?? 'Teknis') }}
                        </span>
                    </div>
                @endif
            </div>

            <div class="unit-filter-right">
                <span class="unit-total-label">Menampilkan <strong id="visible-unit-count">{{ $units->count() }}</strong> unit</span>
            </div>
        </div>

        @if ($units->isEmpty())
            <div class="card empty">Anda belum memiliki akses ke unit operasional mana pun.</div>
        @else
            <div class="unit-grid" id="unit-cards-container">
                @foreach ($units as $unit)
                    @php
                        $camCount = $unit->dvrs->sum(fn ($dvr) => $dvr->cameras->count());
                        $dvrCount = $unit->dvrs->count();
                        $kat = strtolower($unit->kategori);
                    @endphp
                    <a class="unit-card-link unit-card-item"
                       data-name="{{ strtolower($unit->nama) }}"
                       data-code="{{ strtolower($unit->kode) }}"
                       data-kategori="{{ $kat }}"
                       href="{{ route('dashboard', ['unit' => $unit->id]) }}">
                        <div class="unit-card-header">
                            <span class="unit-code-badge">{{ $unit->kode }}</span>
                            <span class="badge badge-kategori badge-{{ $kat }}">{{ ucfirst($unit->kategori) }}</span>
                        </div>
                        <div class="unit-card-name">{{ $unit->nama }}</div>
                        <div class="unit-card-meta">
                            <span class="meta-item">
                                <svg class="meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="2" y="7" width="20" height="10" rx="2"/><path d="M8 7v10M16 7v10"/>
                                </svg>
                                {{ $dvrCount }} DVR
                            </span>
                            <span class="meta-sep">&bull;</span>
                            <span class="meta-item">
                                <svg class="meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                </svg>
                                {{ $camCount }} Kamera
                            </span>
                        </div>
                        <div class="unit-card-footer">
                            <span>Buka Siaran Kamera</span>
                            <svg class="arrow-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 5"></polyline>
                            </svg>
                        </div>
                    </a>
                @endforeach
            </div>
            <div id="no-units-match" class="card empty" style="display:none; margin-top:12px;">
                Tidak ada unit yang sesuai dengan pencarian Anda.
            </div>
        @endif
    @else
        {{-- Unified Control Toolbar --}}
        <div class="card lv-toolbar-card">
            <div class="lv-toolbar-row">
                <div class="lv-toolbar-left">
                    <form method="GET" action="{{ route('dashboard') }}" class="lv-form-group">
                        <label for="unit" class="lv-label">Unit:</label>
                        <select id="unit" name="unit" class="lv-select" onchange="this.form.submit()">
                            @foreach ($units as $u)
                                <option value="{{ $u->id }}" @selected($selectedUnit->id === $u->id)>
                                    {{ $u->kode }} — {{ $u->nama }} ({{ ucfirst($u->kategori) }})
                                </option>
                            @endforeach
                        </select>
                        <noscript><button class="btn btn-secondary btn-xs" type="submit">Pilih</button></noscript>
                    </form>

                    <form method="GET" action="{{ route('dashboard') }}" class="lv-form-group">
                        <input type="hidden" name="unit" value="{{ $selectedUnit->id }}">
                        <label for="kategori" class="lv-label">Kategori:</label>
                        <select id="kategori" name="kategori" class="lv-select" onchange="this.form.submit()">
                            <option value="">Semua Kategori</option>
                            @foreach ($cameraKategoris as $kat)
                                <option value="{{ $kat }}" @selected($kategori === $kat)>{{ ucfirst($kat) }}</option>
                            @endforeach
                        </select>
                        <noscript><button class="btn btn-secondary btn-xs" type="submit">Terapkan</button></noscript>
                    </form>

                    <div class="lv-form-group">
                        <label for="lv-mode" class="lv-label">Mode Stream:</label>
                        <select id="lv-mode" class="lv-select">
                            <option value="local" @selected($mode !== 'public')>Local Network</option>
                            <option value="public" @selected($mode === 'public')>Public IP</option>
                        </select>
                    </div>
                </div>

                <div class="lv-toolbar-right">
                    <span id="lv-active-count" class="lv-active-badge">
                        0 Kamera Aktif
                    </span>
                    <button id="lv-start-all" class="btn btn-primary btn-sm" type="button" title="Putar semua kamera di unit ini secara otomatis">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M8 5v14l11-7z"/>
                        </svg>
                        Putar Semua
                    </button>
                    <button id="lv-stop-all" class="btn btn-secondary btn-danger-tint btn-sm" type="button" title="Hentikan semua siaran kamera">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M6 6h12v12H6z"/>
                        </svg>
                        Hentikan Semua
                    </button>
                </div>
            </div>
        </div>

        <div id="lv-alert" class="alert alert-error" style="display:none;"></div>

        {{-- Workstation 2-Column: Sidebar (Kamera) & Monitor (Video Grid) --}}
        <div class="lv-workspace">
            {{-- Left Panel: Camera List & DVRs --}}
            <div class="lv-sidebar-panel">
                <div class="lv-sidebar-header">
                    <div style="display:flex; align-items:center; justify-content:space-between;">
                        <div>
                            <h3 style="font-size:14px; font-weight:700; margin:0; color:#111827;">Daftar Kamera</h3>
                            <p style="font-size:11px; color:#6b7280; margin:2px 0 0;">Klik kamera untuk langsung mulai live streaming</p>
                        </div>
                        <span id="lv-channel-total" class="badge" style="background:#f3f4f6; color:#4b5563; font-weight:600;">
                            {{ $selectedUnit->dvrs->sum(fn ($dvr) => $dvr->cameras->count()) }} total
                        </span>
                    </div>
                </div>

                @if ($selectedUnit->dvrs->isEmpty())
                    <div class="card empty" style="padding:14px; font-size:13px;">Belum ada DVR pada unit ini.</div>
                @else
                    @foreach ($selectedUnit->dvrs as $dvr)
                        <div class="card lv-dvr-card">
                            <div class="lv-dvr-title">
                                <div>
                                    <strong style="font-size:13px; color:#111827;">DVR {{ $dvr->nama }}</strong>
                                    <div style="font-size:11px; color:#9ca3af; margin-top:1px;">
                                        {{ $dvr->ip_public ? 'Public: '.$dvr->ip_public : 'Local: '.$dvr->ip_local }}
                                    </div>
                                </div>
                                <span class="badge" style="font-size:11px; background:#f3f4f6; color:#4b5563;">
                                    {{ $dvr->cameras->count() }} ch
                                </span>
                            </div>

                            @if ($dvr->cameras->isEmpty())
                                <p style="color:#9ca3af; font-size:12px; margin:8px 0 0;">Belum ada kamera pada DVR ini.</p>
                            @else
                                <div class="lv-cameras">
                                    @foreach ($dvr->cameras as $camera)
                                        <div class="lv-cam-box">
                                            <div class="lv-cam-card"
                                                 data-camera-id="{{ $camera->id }}"
                                                 data-channel="{{ $camera->channel }}"
                                                 data-name="{{ $camera->nama_lokasi }}"
                                                 data-dvr="{{ $dvr->nama }}"
                                                 data-public="{{ $dvr->ip_public ? '1' : '0' }}"
                                                 tabindex="0"
                                                 role="button"
                                                 title="Klik untuk langsung memutar siaran kamera ini">
                                                <div class="lv-cam-card-left">
                                                    <div class="lv-cam-play-btn" title="Status Pemutaran">
                                                        <svg class="lv-icon-idle-play" width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
                                                            <path d="M8 5v14l11-7z"/>
                                                        </svg>
                                                        <span class="lv-pulse-beacon" style="display:none;"></span>
                                                    </div>
                                                    <div class="lv-cam-info-wrap">
                                                        <span class="lv-cam-title">CH {{ $camera->channel }} — {{ $camera->nama_lokasi }}</span>
                                                        <div class="lv-cam-meta-tags">
                                                            <span class="lv-status-dot {{ $camera->is_online ? 'is-online' : 'is-offline' }}"
                                                                  title="{{ $camera->is_online ? 'Online' : 'Offline' }}"></span>
                                                            <span class="lv-cam-online-label">{{ $camera->is_online ? 'Online' : 'Offline' }}</span>
                                                            @if ($camera->kategori)
                                                                <span class="badge badge-kategori" style="font-size:10px; padding:1px 6px;">{{ $camera->kategori }}</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="lv-cam-badge-state">
                                                    <span class="lv-stream-pill">Putar</span>
                                                </div>
                                            </div>

                                            @if ($camera->can_ptz)
                                                <div class="lv-cam-subactions">
                                                    <div class="lv-ptz">
                                                        @foreach (['Up', 'Left', 'Right', 'Down', 'ZoomIn', 'ZoomOut', 'Stop'] as $code)
                                                            <button class="ptz-send btn-xs" type="button"
                                                                    data-url="{{ route('ptz.send', $camera) }}"
                                                                    data-code="{{ $code }}">{{ $code === 'Stop' ? 'Stop' : $code }}</button>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- Right Panel: Surveillance Video Monitor --}}
            <div class="lv-monitor-panel">
                {{-- Placeholder when no stream is playing --}}
                <div id="lv-empty-placeholder" class="lv-empty-monitor">
                    <svg class="lv-empty-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                    <h3 style="font-size:16px; font-weight:700; color:#374151; margin-bottom:6px;">Monitor Siaran Kamera CCTV</h3>
                    <p style="font-size:13px; color:#6b7280; max-width:440px; margin:0 auto 16px; line-height:1.5;">
                        Pilih kamera di panel sebelah kiri untuk langsung memutar siaran secara otomatis tanpa perlu checklist.
                    </p>
                    <button id="lv-quick-start" class="btn btn-primary" type="button" style="font-size:13px; display:inline-flex; align-items:center; gap:6px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M8 5v14l11-7z"/>
                        </svg>
                        Putar Semua Kamera Langsung
                    </button>
                </div>

                {{-- Video Player Grid Container --}}
                <div id="lv-grid" class="lv-grid"></div>
            </div>
        </div>
    @endif

    <style>
        /* Structured Dashboard Header */
        .dash-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .dash-header-main {
            flex: 1;
            min-width: 280px;
        }
        .dash-header-title-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 6px;
        }
        .dash-title {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
        }
        .user-scope-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 10px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 600;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }
        .scope-icon {
            width: 13px;
            height: 13px;
            color: #64748b;
            flex-shrink: 0;
        }
        .dash-subtitle {
            margin: 0;
            font-size: 13px;
            color: #64748b;
            line-height: 1.5;
        }
        .dash-header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .dash-summary-bar {
            display: inline-flex;
            align-items: center;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 7px 14px;
            gap: 14px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
        }
        .summary-chip {
            display: flex;
            align-items: baseline;
            gap: 5px;
        }
        .chip-num {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
        }
        .chip-label {
            font-size: 12px;
            font-weight: 500;
            color: #64748b;
        }
        .summary-sep {
            width: 1px;
            height: 16px;
            background: #e2e8f0;
        }

        /* Clean Enterprise Unit Overview */
        .unit-filter-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 14px;
        }
        .unit-filter-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            flex: 1;
        }
        .unit-search-box {
            position: relative;
            min-width: 240px;
            flex: 1;
            max-width: 340px;
        }
        .unit-search-icon {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 15px;
            height: 15px;
            color: #94a3b8;
            pointer-events: none;
        }
        .unit-search-box input {
            width: 100%;
            padding: 7px 10px 7px 32px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 13px;
            background: #f8fafc;
            outline: none;
            transition: border-color 0.12s, background 0.12s;
        }
        .unit-search-box input:focus {
            background: #ffffff;
            border-color: #2563eb;
        }
        .unit-cat-filter {
            display: inline-flex;
            gap: 4px;
            background: #f1f5f9;
            padding: 2px;
            border-radius: 6px;
        }
        .unit-cat-pill {
            background: transparent;
            border: none;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .unit-cat-pill:hover {
            color: #0f172a;
        }
        .unit-cat-pill.active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 1px 2px rgba(0,0,0,0.06);
        }
        .unit-single-cat-badge {
            display: inline-flex;
            align-items: center;
        }
        .unit-total-label {
            font-size: 12px;
            font-weight: 500;
            color: #64748b;
            white-space: nowrap;
        }
        .unit-total-label strong {
            color: #0f172a;
        }

        .unit-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
            gap: 14px;
        }
        .unit-card-link {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px 18px;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .unit-card-link:hover {
            border-color: #2563eb;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.08);
        }
        .unit-card-link:hover .unit-card-name {
            color: #2563eb;
        }
        .unit-card-link:hover .unit-card-footer {
            color: #2563eb;
        }
        .unit-card-link:hover .arrow-icon {
            transform: translateX(3px);
        }
        .unit-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 10px;
        }
        .unit-code-badge {
            font-family: var(--font-mono, monospace);
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            background: #f1f5f9;
            padding: 2px 6px;
            border-radius: 4px;
            border: 1px solid #e2e8f0;
        }
        .unit-card-name {
            font-size: 14.5px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
            line-height: 1.35;
            transition: color 0.15s ease;
        }
        .unit-card-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: #64748b;
            margin-bottom: 12px;
        }
        .meta-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .meta-icon {
            width: 14px;
            height: 14px;
            color: #94a3b8;
            flex-shrink: 0;
        }
        .meta-sep {
            color: #cbd5e1;
        }
        .unit-card-footer {
            margin-top: auto;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 11.5px;
            font-weight: 600;
            color: #94a3b8;
            transition: color 0.15s ease;
        }
        .arrow-icon {
            width: 13px;
            height: 13px;
            transition: transform 0.15s ease;
        }

        /* Liveview Control Toolbar */
        .lv-toolbar-card {
            padding: 10px 14px;
            margin-bottom: 16px;
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
        }
        .lv-toolbar-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .lv-toolbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .lv-toolbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .lv-form-group {
            display: flex;
            align-items: center;
            gap: 6px;
            margin: 0;
        }
        .lv-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #475569;
            margin: 0;
            white-space: nowrap;
        }
        .lv-select {
            height: 34px;
            padding: 0 10px;
            font-size: 13px;
            color: #1e293b;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            outline: none;
            transition: border-color 0.12s;
        }
        .lv-select:focus {
            border-color: #2563eb;
        }
        .lv-active-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            height: 34px;
            padding: 0 10px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }
        .btn-danger-tint {
            color: #b91c1c;
            border-color: #fecaca;
            background: #fff;
        }
        .btn-danger-tint:hover {
            background: #fee2e2;
            color: #991b1b;
        }

        /* 2-Column Workstation Layout */
        .lv-workspace {
            display: grid;
            grid-template-columns: 330px 1fr;
            gap: 18px;
            align-items: start;
        }
        @media (max-width: 1024px) {
            .lv-workspace {
                grid-template-columns: 1fr;
            }
        }

        /* Left Panel */
        .lv-sidebar-panel {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .lv-sidebar-header {
            padding: 2px 4px;
        }
        .lv-dvr-card {
            padding: 12px 14px;
            margin-bottom: 0;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        .lv-dvr-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid #f3f4f6;
        }
        .lv-cameras {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .lv-cam-box {
            border: 1px solid #f3f4f6;
            background: #fafafa;
            border-radius: 6px;
            padding: 6px 8px;
            transition: all .15s ease;
        }
        .lv-cam-box:hover {
            background: #f3f4f6;
            border-color: #e5e7eb;
        }
        .lv-cam-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 10px;
            border-radius: 8px;
            background: #fff;
            border: 1px solid #e5e7eb;
            cursor: pointer;
            user-select: none;
            transition: all .15s ease-in-out;
        }
        .lv-cam-card:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.04);
        }
        .lv-cam-card:focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 1px;
        }
        .lv-cam-card.is-streaming {
            background: #f0fdf4;
            border-color: #86efac;
            box-shadow: 0 0 0 1px #22c55e;
        }
        .lv-cam-card.is-starting {
            background: #fffbeb;
            border-color: #fde68a;
        }
        .lv-cam-card.lv-cam-disabled {
            opacity: .45;
            pointer-events: none;
            background: #f9fafb;
        }
        .lv-cam-card-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            min-width: 0;
        }
        .lv-cam-play-btn {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: #f1f5f9;
            color: #475569;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all .15s ease;
        }
        .lv-cam-card:hover .lv-cam-play-btn {
            background: #2563eb;
            color: #fff;
        }
        .lv-cam-card.is-streaming .lv-cam-play-btn {
            background: #22c55e;
            color: #fff;
        }
        .lv-cam-info-wrap {
            flex: 1;
            min-width: 0;
        }
        .lv-cam-title {
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .lv-cam-meta-tags {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 3px;
            font-size: 11px;
            color: #64748b;
        }
        .lv-cam-online-label {
            font-size: 11px;
        }
        .lv-stream-pill {
            font-size: 11px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 6px;
            background: #f1f5f9;
            color: #475569;
            white-space: nowrap;
            transition: all .15s ease;
        }
        .lv-cam-card:hover .lv-stream-pill {
            background: #dbeafe;
            color: #1d4ed8;
        }
        .lv-cam-card.is-streaming .lv-stream-pill {
            background: #dcfce7;
            color: #15803d;
        }
        .lv-cam-card.is-starting .lv-stream-pill {
            background: #fef3c7;
            color: #b45309;
        }
        .lv-pulse-beacon {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #fff;
            display: inline-block;
        }
        .lv-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            flex-shrink: 0;
        }
        .lv-status-dot.is-online {
            background: #10b981;
            box-shadow: 0 0 0 2px rgba(16,185,129,0.2);
        }
        .lv-status-dot.is-offline {
            background: #ef4444;
        }
        .lv-cam-subactions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            margin-top: 6px;
            padding-top: 6px;
            border-top: 1px dashed #e5e7eb;
        }
        .lv-quick-tools {
            display: flex;
            gap: 4px;
        }
        .btn-xs {
            padding: 3px 8px;
            font-size: 11px;
            border-radius: 4px;
            border: 1px solid #d1d5db;
            background: #fff;
            color: #4b5563;
            cursor: pointer;
            transition: all .12s;
        }
        .btn-xs:hover {
            background: #f3f4f6;
            color: #111827;
        }
        .lv-ptz {
            display: flex;
            gap: 3px;
            margin-right: auto;
        }
        .ptz-send {
            padding: 2px 6px;
            font-size: 10px;
        }

        /* Right Monitor Panel */
        .lv-monitor-panel {
            min-height: 480px;
        }
        .lv-empty-monitor {
            background: #fff;
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            padding: 60px 24px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 420px;
        }
        .lv-empty-icon {
            width: 54px;
            height: 54px;
            color: #9ca3af;
            margin-bottom: 12px;
        }

        /* Video Grid - Fleksibel Otomatis */
        .lv-grid {
            display: none;
            gap: 12px;
            width: 100%;
            align-content: start;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        }
        .lv-grid[data-cols="1"] {
            grid-template-columns: 1fr;
            max-width: 960px;
            margin: 0 auto;
        }
        .lv-grid[data-cols="2"] {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .lv-grid[data-cols="3"] {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        .lv-grid[data-cols="4"] {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
        .lv-grid[data-cols="5"] {
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }

        .lv-tile {
            background: #0f172a;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #334155;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -2px rgba(0,0,0,0.1);
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .lv-tile video {
            width: 100%;
            aspect-ratio: 16 / 9;
            display: block;
            background: #000;
            object-fit: contain;
        }
        .lv-cap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 12px;
            background: #1e293b;
            color: #f8fafc;
            font-size: 12px;
            border-top: 1px solid #334155;
        }
        .lv-cap-title {
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .lv-cap-actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .lv-cap .lv-cap-btn {
            background: #334155;
            color: #f1f5f9;
            border: 1px solid #475569;
            border-radius: 5px;
            padding: 3px 8px;
            font-size: 11px;
            cursor: pointer;
            transition: background .12s;
        }
        .lv-cap .lv-cap-btn:hover { background: #475569; }
        .lv-cap .lv-cap-stop:hover { background: #dc2626; border-color: #ef4444; }

        .lv-status {
            font-weight: 700;
            font-size: 11px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .lv-status::before {
            content: '';
            display: inline-block;
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }
        .lv-status-connected { color: #34d399; }
        .lv-status-connected::before { background: #10b981; box-shadow: 0 0 6px #10b981; }
        .lv-status-starting { color: #fbbf24; }
        .lv-status-starting::before { background: #f59e0b; }
        .lv-status-failed { color: #f87171; }
        .lv-status-failed::before { background: #ef4444; }

        @media (max-width: 1400px) {
            .lv-grid[data-cols="4"],
            .lv-grid[data-cols="5"] {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        @media (max-width: 1024px) {
            .lv-grid[data-cols="3"],
            .lv-grid[data-cols="4"],
            .lv-grid[data-cols="5"] {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 640px) {
            .lv-grid[data-cols="2"],
            .lv-grid[data-cols="3"],
            .lv-grid[data-cols="4"],
            .lv-grid[data-cols="5"] {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17"></script>
    <script>
        (function () {
            if (!document.getElementById('lv-grid')) {
                return;
            }

            const CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const URLS = {
                start: @json(route('liveview.start')),
                stop: @json(route('liveview.stop')),
                stopAll: @json(route('liveview.stopAll')),
                status: @json(route('liveview.status')),
            };
            const DEFAULT_MODE = @json($mode);
            const UNIT_ID = @json($selectedUnit?->id);
            const DVR_ID = @json($selectedDvr?->id);

            const STORAGE_PREFIX = 'cctv_lv_';

            function getStorageKey(suffix) {
                return STORAGE_PREFIX + (DVR_ID ? 'dvr_' + DVR_ID : 'unit_' + (UNIT_ID || 'global')) + '_' + suffix;
            }

            if (typeof window.Hls === 'undefined') {
                const alertEl = document.getElementById('lv-alert');
                if (alertEl) {
                    alertEl.textContent = 'hls.js gagal dimuat dari CDN (cdn.jsdelivr.net). Cek koneksi internet atau blokir CDN.';
                    alertEl.style.display = 'block';
                }
                return;
            }

            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF,
            };

            const state = {
                mode: DEFAULT_MODE,
                grid: 4,
                streams: {},
            };

            const gridEl = document.getElementById('lv-grid');
            const emptyPlaceholder = document.getElementById('lv-empty-placeholder');
            const alertEl = document.getElementById('lv-alert');
            const modeEl = document.getElementById('lv-mode');
            const activeCountBadge = document.getElementById('lv-active-count');
            const startAllBtn = document.getElementById('lv-start-all');
            const stopAllBtn = document.getElementById('lv-stop-all');
            const quickStartBtn = document.getElementById('lv-quick-start');

            function showAlert(message) {
                alertEl.textContent = message;
                alertEl.style.display = 'block';
            }

            function hideAlert() {
                alertEl.style.display = 'none';
            }

            function updateActiveCountBadge() {
                const count = Object.keys(state.streams).length;
                if (activeCountBadge) {
                    activeCountBadge.textContent = count + ' Kamera Aktif';
                    activeCountBadge.style.background = count > 0 ? '#dcfce7' : '#e5e7eb';
                    activeCountBadge.style.color = count > 0 ? '#15803d' : '#374151';
                }
            }

            function resetCameraCard(cameraId) {
                const card = document.querySelector('.lv-cam-card[data-camera-id="' + cameraId + '"]');
                if (!card) return;

                card.classList.remove('is-streaming', 'is-starting');
                const pill = card.querySelector('.lv-stream-pill');
                if (pill) pill.textContent = 'Putar';

                const playIcon = card.querySelector('.lv-icon-idle-play');
                const pulse = card.querySelector('.lv-pulse-beacon');
                if (playIcon) playIcon.style.display = 'inline-block';
                if (pulse) pulse.style.display = 'none';
            }

            function setCameraCardStreaming(cameraId) {
                const card = document.querySelector('.lv-cam-card[data-camera-id="' + cameraId + '"]');
                if (!card) return;

                card.classList.remove('is-starting');
                card.classList.add('is-streaming');
                const pill = card.querySelector('.lv-stream-pill');
                if (pill) pill.textContent = 'LIVE';

                const playIcon = card.querySelector('.lv-icon-idle-play');
                const pulse = card.querySelector('.lv-pulse-beacon');
                if (playIcon) playIcon.style.display = 'none';
                if (pulse) pulse.style.display = 'inline-block';
            }

            function saveActiveStreamingState() {
                if (!UNIT_ID) return;
                const activeIds = Object.values(state.streams).map(s => s.cameraId).filter(Boolean);
                try {
                    localStorage.setItem(getStorageKey('active_cams'), JSON.stringify(activeIds));
                    localStorage.setItem(getStorageKey('is_streaming'), activeIds.length > 0 ? '1' : '0');
                } catch (e) {}
            }

            function isStreamingSavedActive() {
                if (!UNIT_ID) return false;
                try {
                    return localStorage.getItem(getStorageKey('is_streaming')) === '1';
                } catch (e) {
                    return false;
                }
            }

            function savePreferences() {
                try {
                    localStorage.setItem(STORAGE_PREFIX + 'pref_mode', modeEl.value);
                } catch (e) {}
            }

            function restorePreferences() {
                try {
                    const savedMode = localStorage.getItem(STORAGE_PREFIX + 'pref_mode');
                    if (savedMode && (savedMode === 'local' || savedMode === 'public')) {
                        modeEl.value = savedMode;
                        state.mode = savedMode;
                    }
                } catch (e) {}
            }

            function applyModeVisibility() {
                const isPublic = state.mode === 'public';
                document.querySelectorAll('.lv-cam-card').forEach(function (card) {
                    if (isPublic && card.dataset.public !== '1') {
                        card.classList.add('lv-cam-disabled');
                        card.title = 'Kamera tidak tersedia pada mode Public (DVR belum memiliki IP Public)';
                        const cId = parseInt(card.dataset.cameraId, 10);
                        for (const [sKey, s] of Object.entries(state.streams)) {
                            if (s.cameraId === cId) {
                                stopStream(sKey);
                            }
                        }
                    } else {
                        card.classList.remove('lv-cam-disabled');
                        card.title = 'Klik untuk langsung memutar siaran kamera ini';
                    }
                });
            }

            function updateGridCols() {
                const count = Object.keys(state.streams).length;
                if (count === 0) {
                    gridEl.style.display = 'none';
                    if (emptyPlaceholder) emptyPlaceholder.style.display = 'flex';
                    return;
                }

                gridEl.style.display = 'grid';
                if (emptyPlaceholder) emptyPlaceholder.style.display = 'none';

                let cols = 1;
                if (count === 1) {
                    cols = 1;
                } else if (count === 2) {
                    cols = 2;
                } else if (count === 3) {
                    cols = 3;
                } else if (count === 4) {
                    cols = 2;
                } else if (count <= 6) {
                    cols = 3;
                } else if (count <= 16) {
                    cols = 4;
                } else {
                    cols = 5;
                }
                gridEl.setAttribute('data-cols', String(cols));
            }

            function setStatus(streamKey, status) {
                const stream = state.streams[streamKey];
                if (!stream) return;
                stream.statusEl.textContent = status === 'connected' ? 'LIVE'
                    : status === 'starting' ? 'menyiapkan' : 'gagal';
                stream.statusEl.className = 'lv-status lv-status-' + status;
            }

            function addTile(cameraData, streamKey, cameraId) {
                const tile = document.createElement('div');
                tile.className = 'lv-tile';

                const video = document.createElement('video');
                video.autoplay = true;
                video.muted = true;
                video.playsInline = true;
                video.controls = true;

                const cap = document.createElement('div');
                cap.className = 'lv-cap';

                const titleSpan = document.createElement('span');
                titleSpan.className = 'lv-cap-title';
                titleSpan.innerHTML = 'CH ' + cameraData.channel + ' — ' + cameraData.name
                    + ' <small style="color:#94a3b8; font-weight:normal;">(' + cameraData.dvr + ')</small>';
                cap.appendChild(titleSpan);

                const actionsDiv = document.createElement('div');
                actionsDiv.className = 'lv-cap-actions';

                const statusEl = document.createElement('span');
                statusEl.className = 'lv-status lv-status-starting';
                statusEl.textContent = 'menyiapkan';
                actionsDiv.appendChild(statusEl);

                const fsBtn = document.createElement('button');
                fsBtn.className = 'lv-cap-btn';
                fsBtn.type = 'button';
                fsBtn.title = 'Layar Penuh';
                fsBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle;"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>';
                fsBtn.addEventListener('click', function () {
                    if (!document.fullscreenElement) {
                        tile.requestFullscreen().catch(function () {});
                    } else {
                        document.exitFullscreen().catch(function () {});
                    }
                });
                actionsDiv.appendChild(fsBtn);

                const stopBtn = document.createElement('button');
                stopBtn.className = 'lv-cap-btn lv-cap-stop';
                stopBtn.type = 'button';
                stopBtn.title = 'Hentikan stream kamera ini';
                stopBtn.textContent = 'Stop';
                actionsDiv.appendChild(stopBtn);

                cap.appendChild(actionsDiv);

                tile.appendChild(video);
                tile.appendChild(cap);
                gridEl.appendChild(tile);

                const hls = new Hls({
                    liveSyncDurationCount: 3,
                    maxLiveSyncPlaybackRate: 1.5,
                    manifestLoadingMaxRetry: 10,
                    manifestLoadingRetryDelay: 2000,
                    manifestLoadingTimeOut: 10000,
                });

                hls.on(Hls.Events.ERROR, function (_e, data) {
                    if (data.fatal) {
                        switch (data.type) {
                            case Hls.ErrorTypes.NETWORK_ERROR:
                                hls.startLoad();
                                break;
                            case Hls.ErrorTypes.MEDIA_ERROR:
                                hls.recoverMediaError();
                                break;
                            default:
                                setStatus(streamKey, 'failed');
                                break;
                        }
                    }
                });
                video.addEventListener('loadeddata', function () {
                    setStatus(streamKey, 'connected');
                    video.play().catch(function () {});
                });

                const stream = {
                    hls: hls,
                    tile: tile,
                    statusEl: statusEl,
                    poller: null,
                    loaded: false,
                    cameraId: cameraId,
                };
                state.streams[streamKey] = stream;
                updateGridCols();

                const startLoad = function () {
                    const current = state.streams[streamKey];
                    if (!current || current.loaded) return;
                    current.loaded = true;
                    const src = '/hls/' + encodeURIComponent(streamKey) + '/index.m3u8';
                    if (Hls.isSupported()) {
                        hls.loadSource(src);
                        hls.attachMedia(video);
                        hls.on(Hls.Events.MANIFEST_PARSED, function () {
                            video.play().catch(function () {});
                        });
                    } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                        video.src = src;
                        video.play().catch(function () {});
                    }
                };

                const poll = function () {
                    if (!state.streams[streamKey]) return;
                    fetch(URLS.status + '?stream_key=' + encodeURIComponent(streamKey), { headers: headers })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            setStatus(streamKey, data.status);
                            if (data.status === 'connected') {
                                startLoad();
                            }
                            if (data.status === 'failed') {
                                let msg = 'Stream CH ' + cameraData.channel + ' — ' + cameraData.name + ' gagal terhubung.';
                                if (state.mode === 'local') {
                                    msg += '\nTip: Jika Anda berada di luar jaringan lokal DVR kebun, coba ubah Mode ke "Public" pada pilihan di atas.';
                                }
                                if (data.error) {
                                    msg += '\n\n' + data.error;
                                }
                                showAlert(msg);
                            }
                        })
                        .catch(function () {});
                };
                stream.poller = setInterval(poll, 3000);
                poll();

                stopBtn.addEventListener('click', function () {
                    stopStream(streamKey);
                });
            }

            function stopStream(streamKey) {
                const stream = state.streams[streamKey];
                if (stream && stream.poller) {
                    clearInterval(stream.poller);
                }
                fetch(URLS.stop, {
                    method: 'POST',
                    headers: headers,
                    body: JSON.stringify({ stream_key: streamKey }),
                }).catch(function () {});

                if (stream) {
                    if (stream.cameraId) {
                        resetCameraCard(stream.cameraId);
                    }
                    stream.hls.destroy();
                    stream.tile.remove();
                    delete state.streams[streamKey];
                    updateGridCols();
                }
                updateActiveCountBadge();
                saveActiveStreamingState();
            }

            function stopAllStreams() {
                Object.keys(state.streams).forEach(stopStream);
                document.querySelectorAll('.lv-cam-card').forEach(function (card) {
                    const cId = parseInt(card.dataset.cameraId, 10);
                    resetCameraCard(cId);
                });
                updateActiveCountBadge();

                // Bersihkan juga seluruh proses FFmpeg di server (termasuk proses yatim/orphan)
                if (URLS.stopAll) {
                    fetch(URLS.stopAll, {
                        method: 'POST',
                        headers: headers,
                    }).catch(function () {});
                }
            }

            async function startSingleStream(card) {
                const cameraId = parseInt(card.dataset.cameraId, 10);
                const channel = card.dataset.channel;
                const name = card.dataset.name;
                const dvr = card.dataset.dvr;

                // Jika sudah aktif streaming, klik kembali akan menghentikannya (toggle off)
                for (const [sKey, s] of Object.entries(state.streams)) {
                    if (s.cameraId === cameraId) {
                        stopStream(sKey);
                        return;
                    }
                }

                // Mulai stream kamera
                hideAlert();
                card.classList.add('is-starting');
                const pill = card.querySelector('.lv-stream-pill');
                if (pill) pill.textContent = 'Menghubungkan...';

                try {
                    const response = await fetch(URLS.start, {
                        method: 'POST',
                        headers: headers,
                        body: JSON.stringify({ camera_id: cameraId, mode: state.mode }),
                    });

                    if (response.status === 403 || response.status === 404) {
                        showAlert('Akses ke kamera ini ditolak.');
                        resetCameraCard(cameraId);
                        return;
                    }

                    const data = await response.json();
                    if (!data.ok) {
                        showAlert(data.error || 'Stream gagal dimulai.');
                        resetCameraCard(cameraId);
                        return;
                    }

                    setCameraCardStreaming(cameraId);

                    if (state.streams[data.streamKey]) {
                        return;
                    }

                    addTile({ channel, name, dvr }, data.streamKey, cameraId);
                    updateActiveCountBadge();
                    saveActiveStreamingState();
                } catch (e) {
                    showAlert('Gagal terhubung ke server.');
                    resetCameraCard(cameraId);
                }
            }

            async function startAllStreams() {
                hideAlert();
                const cards = Array.from(document.querySelectorAll('.lv-cam-card:not(.lv-cam-disabled)'));

                cards.forEach(function (card, index) {
                    const cId = parseInt(card.dataset.cameraId, 10);
                    const isRunning = Object.values(state.streams).some(s => s.cameraId === cId);
                    if (!isRunning && !card.classList.contains('is-starting')) {
                        setTimeout(function () {
                            startSingleStream(card);
                        }, index * 80);
                    }
                });
            }

            // Event Listeners untuk Interaksi Otomatis Kamera
            document.querySelectorAll('.lv-cam-card').forEach(function (card) {
                card.addEventListener('click', function () {
                    startSingleStream(card);
                });
                card.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        startSingleStream(card);
                    }
                });
            });

            if (startAllBtn) {
                startAllBtn.addEventListener('click', function () {
                    startAllStreams();
                });
            }

            if (quickStartBtn) {
                quickStartBtn.addEventListener('click', function () {
                    startAllStreams();
                });
            }

            if (stopAllBtn) {
                stopAllBtn.addEventListener('click', stopAllStreams);
            }

            modeEl.addEventListener('change', function () {
                state.mode = modeEl.value;
                savePreferences();
                stopAllStreams();
                applyModeVisibility();
            });

            function cleanupBeforeUnload() {
                // 1. Hentikan pemutaran video di browser seketika agar CPU & memori langsung bebas
                Object.keys(state.streams).forEach(function (streamKey) {
                    const stream = state.streams[streamKey];
                    if (!stream) return;
                    if (stream.poller) {
                        clearInterval(stream.poller);
                    }
                    try {
                        if (stream.hls) {
                            stream.hls.stopLoad();
                            stream.hls.destroy();
                        }
                    } catch (e) {}

                    if (stream.tile) {
                        const vid = stream.tile.querySelector('video');
                        if (vid) {
                            vid.pause();
                            vid.removeAttribute('src');
                            try { vid.load(); } catch (e) {}
                        }
                    }
                });
                state.streams = {};

                // 2. Kirim 1 sinyal stopAll via keepalive agar backend langsung mematikan proses FFmpeg kamera unit sebelumnya
                if (URLS.stopAll) {
                    try {
                        fetch(URLS.stopAll, {
                            method: 'POST',
                            headers: headers,
                            keepalive: true,
                            body: JSON.stringify({}),
                        }).catch(function () {});
                    } catch (e) {}
                }
            }

            window.addEventListener('beforeunload', cleanupBeforeUnload);
            window.addEventListener('pagehide', cleanupBeforeUnload);

            // Hook pembersihan saat berpindah unit atau kategori via dropdown
            const unitSelectEl = document.getElementById('unit');
            if (unitSelectEl) {
                unitSelectEl.addEventListener('change', cleanupBeforeUnload);
            }
            const katSelectEl = document.getElementById('kategori');
            if (katSelectEl) {
                katSelectEl.addEventListener('change', cleanupBeforeUnload);
            }

            // Initial Setup
            restorePreferences();
            applyModeVisibility();
            updateActiveCountBadge();

            // Otomatis langsung putar SEMUA kamera saat unit dibuka tanpa harus klik tombol apapun
            setTimeout(function () {
                startAllStreams();
            }, 100);
        })();
    </script>
@endpush

@push('scripts')
    <script>
        (function () {
            const CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const alertEl = document.getElementById('lv-alert');
            if (!alertEl) {
                return;
            }

            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF,
            };

            function show(message) {
                alertEl.textContent = message;
                alertEl.style.display = 'block';
            }

            document.querySelectorAll('.ptz-send').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const code = btn.dataset.code;
                    const action = code === 'Stop' ? 'stop' : 'start';
                    fetch(btn.dataset.url, {
                        method: 'POST',
                        headers: headers,
                        body: JSON.stringify({ action: action, code: code }),
                    })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            if (!data.ok) {
                                show(data.error || 'Perintah PTZ gagal.');
                            }
                        })
                        .catch(function () { show('Gagal terhubung ke server.'); });
                });
            });
        })();

        // Filter and Search for Dashboard Units Overview
        let currentCategoryFilter = 'all';

        function filterUnitCards() {
            const searchInput = document.getElementById('unit-search');
            const query = (searchInput ? searchInput.value : '').toLowerCase().trim();
            const cards = document.querySelectorAll('.unit-card-item');
            let visibleCount = 0;

            cards.forEach(function (card) {
                const name = (card.dataset.name || '').toLowerCase();
                const code = (card.dataset.code || '').toLowerCase();
                const kat = (card.dataset.kategori || '').toLowerCase();

                const matchesText = !query || name.includes(query) || code.includes(query);
                const matchesCat = currentCategoryFilter === 'all' || kat === currentCategoryFilter;

                if (matchesText && matchesCat) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            const countEl = document.getElementById('visible-unit-count');
            if (countEl) countEl.textContent = visibleCount;

            const noMatchEl = document.getElementById('no-units-match');
            if (noMatchEl) {
                noMatchEl.style.display = (visibleCount === 0) ? 'block' : 'none';
            }
        }

        function filterByCategory(category, btn) {
            currentCategoryFilter = category.toLowerCase();
            document.querySelectorAll('#category-filter-tabs .unit-cat-pill').forEach(function (b) {
                b.classList.remove('active');
            });
            if (btn) btn.classList.add('active');
            filterUnitCards();
        }
    </script>
@endpush