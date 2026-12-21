@extends('layouts.app')

@section('title', 'DVR — CCTV Monitoring')

@section('content')
    <div class="page-head">
        <div class="page-head-title-wrap">
            <h1>Manajemen DVR</h1>
            <p class="page-subtitle">Kelola perangkat DVR (Digital Video Recorder), konfigurasi IP, dan integrasi kamera.</p>
        </div>
        <div style="display:flex; gap:10px;">
            <a class="btn btn-secondary" href="{{ route('admin.import.index') }}" style="color:#15803d; border-color:#bbf7d0; background:#f0fdf4;">
                <svg class="btn-icon" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/>
                </svg>
                Import Excel / CSV
            </a>
            <a class="btn btn-primary" href="{{ route('admin.dvrs.create') }}">
                <svg class="btn-icon" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/>
                </svg>
                Tambah DVR
            </a>
        </div>
    </div>

    <form class="filter-toolbar" method="GET" action="{{ route('admin.dvrs.index') }}" id="dvr-filter-form">
        <div class="filter-inputs">
            <div class="filter-input-wrap" style="position: relative;">
                <svg class="filter-search-icon" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd"/>
                </svg>
                <input type="text"
                       id="dvr-search-input"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari nama DVR atau alamat IP..."
                       autocomplete="off"
                       style="padding-right: 32px;">
                <button type="button"
                        id="dvr-search-clear"
                        title="Hapus pencarian"
                        style="{{ request('search') ? 'display:block;' : 'display:none;' }} position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; font-size:16px; line-height:1; padding:2px 4px;">
                    &times;
                </button>
            </div>

            <div style="min-width: 260px;">
                <select id="dvr-unit-select" name="unit">
                    <option value="">— Semua Unit Lokasi —</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected($selectedUnit === $unit->id)>{{ $unit->kode }} — {{ $unit->nama }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-secondary" type="submit" id="dvr-filter-submit">Filter</button>

            <div id="dvr-search-indicator" style="display:none; align-items:center; gap:6px; font-size:12.5px; color:var(--primary); font-weight:500;">
                <svg style="width:14px; height:14px; animation: spin 0.8s linear infinite;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
                    <path d="M12 2a10 10 0 0 1 10 10"></path>
                </svg>
                <span>Mencari...</span>
            </div>
        </div>
    </form>

    <div id="dvr-table-container">
        @if ($dvrs->isEmpty())
            <div class="card empty">
                <svg style="width:40px;height:40px;color:#94a3b8;margin-bottom:10px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <rect x="2" y="7" width="20" height="10" rx="2"/><path d="M8 7v10M16 7v10"/>
                </svg>
                <p style="font-weight:600; color:#475569; margin-bottom:4px;">Belum ada DVR yang terdaftar</p>
                <p style="font-size:13px; color:#94a3b8;">Silakan sesuaikan kata kunci pencarian atau tambahkan DVR baru.</p>
            </div>
        @else
            <div class="card-table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Nama DVR</th>
                            <th>Unit Terkait</th>
                            <th>IP Local</th>
                            <th>Port</th>
                            <th>IP Public</th>
                            <th style="width: 110px;">Kamera</th>
                            <th style="width: 250px; text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($dvrs as $dvr)
                            <tr>
                                <td>
                                    <strong style="color:var(--text-heading); font-weight:600;">{{ $dvr->nama }}</strong>
                                </td>
                                <td>
                                    <span class="badge badge-kategori">{{ $dvr->unit?->nama ?? '—' }}</span>
                                </td>
                                <td>
                                    <span class="unit-code">{{ $dvr->ip_local }}</span>
                                </td>
                                <td>{{ $dvr->port_local }}</td>
                                <td>
                                    @if ($dvr->ip_public)
                                        <span class="unit-code">{{ $dvr->ip_public }}:{{ $dvr->port_public }}</span>
                                    @else
                                        <span style="color:#94a3b8;">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="counter-pill">{{ $dvr->cameras_count ?? $dvr->cameras->count() }} ch</span>
                                </td>
                                <td style="text-align: right;">
                                    <div class="actions-group">
                                        <a class="btn btn-primary btn-xs" href="{{ route('dashboard', ['dvr' => $dvr->id]) }}" title="Streaming Langsung DVR ini">Liveview</a>
                                        <a class="btn btn-secondary btn-xs" href="{{ route('admin.dvrs.cameras.index', $dvr) }}">Kamera</a>
                                        <a class="btn btn-secondary btn-xs" href="{{ route('admin.dvrs.edit', $dvr) }}">Edit</a>
                                        <form method="POST" action="{{ route('admin.dvrs.destroy', $dvr) }}" style="display:inline;"
                                              onsubmit="return confirm('Hapus DVR {{ $dvr->nama }}? Semua kamera di dalamnya ikut terhapus.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-danger btn-xs" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $dvrs->links() }}
        @endif
    </div>

@push('scripts')
<script>
    (function() {
        var searchInput = document.getElementById('dvr-search-input');
        var unitSelect = document.getElementById('dvr-unit-select');
        var clearBtn = document.getElementById('dvr-search-clear');
        var indicator = document.getElementById('dvr-search-indicator');
        var container = document.getElementById('dvr-table-container');
        var form = document.getElementById('dvr-filter-form');

        var debounceTimer = null;
        var currentAbortController = null;

        function performSearch(targetUrl) {
            if (!targetUrl) {
                var params = new URLSearchParams();
                var searchVal = searchInput ? searchInput.value.trim() : '';
                var unitVal = unitSelect ? unitSelect.value : '';

                if (searchVal) params.set('search', searchVal);
                if (unitVal) params.set('unit', unitVal);

                var queryStr = params.toString();
                targetUrl = '{{ route("admin.dvrs.index") }}' + (queryStr ? '?' + queryStr : '');
            }

            if (currentAbortController) {
                currentAbortController.abort();
            }
            currentAbortController = new AbortController();

            if (indicator) indicator.style.display = 'inline-flex';
            if (clearBtn) clearBtn.style.display = (searchInput && searchInput.value) ? 'block' : 'none';

            fetch(targetUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: currentAbortController.signal
            })
            .then(function(res) {
                return res.text();
            })
            .then(function(html) {
                var parser = new DOMParser();
                var doc = parser.parseFromString(html, 'text/html');
                var newContainer = doc.getElementById('dvr-table-container');

                if (newContainer && container) {
                    container.innerHTML = newContainer.innerHTML;
                }

                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', targetUrl);
                }
            })
            .catch(function(err) {
                if (err.name !== 'AbortError') {
                    console.error('Pencarian DVR gagal:', err);
                }
            })
            .finally(function() {
                if (indicator) indicator.style.display = 'none';
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                if (clearBtn) clearBtn.style.display = this.value ? 'block' : 'none';
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function() {
                    performSearch();
                }, 280);
            });
        }

        if (unitSelect) {
            unitSelect.addEventListener('change', function() {
                clearTimeout(debounceTimer);
                performSearch();
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                if (searchInput) {
                    searchInput.value = '';
                    clearBtn.style.display = 'none';
                    searchInput.focus();
                }
                clearTimeout(debounceTimer);
                performSearch();
            });
        }

        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                clearTimeout(debounceTimer);
                performSearch();
            });
        }

        // Support pagination without full page reload
        if (container) {
            container.addEventListener('click', function(e) {
                var link = e.target.closest('a');
                if (link && link.href && (link.closest('nav[role="navigation"]') || link.closest('.pagination-wrapper') || link.closest('.pagination'))) {
                    e.preventDefault();
                    clearTimeout(debounceTimer);
                    performSearch(link.href);
                }
            });
        }
    })();
</script>
@endpush
@endsection