@extends('layouts.app')

@section('title', 'Manajemen Unit — CCTV Monitoring')

@section('content')
    <div class="page-head">
        <div class="page-head-title-wrap">
            <h1>Manajemen Unit</h1>
            <p class="page-subtitle">Daftar unit operasional (Biogas Plant, Kebun, PKS) dan asosiasi DVR CCTV.</p>
        </div>
        <div style="display:flex; gap:10px;">
            <a class="btn btn-secondary" href="{{ route('admin.import.index') }}" style="color:#15803d; border-color:#bbf7d0; background:#f0fdf4;">
                <svg class="btn-icon" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/>
                </svg>
                Import Excel / CSV
            </a>
            <a class="btn btn-primary" href="{{ route('admin.units.create') }}">
                <svg class="btn-icon" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/>
                </svg>
                Tambah Unit
            </a>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <form class="filter-toolbar" method="GET" action="{{ route('admin.units.index') }}" id="unit-filter-form">
        <div class="filter-inputs">
            <div class="filter-input-wrap" style="position: relative;">
                <svg class="filter-search-icon" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd"/>
                </svg>
                <input type="text"
                       id="unit-search-input"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari kode atau nama unit..."
                       autocomplete="off"
                       style="padding-right: 32px;">
                <button type="button"
                        id="unit-search-clear"
                        title="Hapus pencarian"
                        style="{{ request('search') ? 'display:block;' : 'display:none;' }} position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:#94a3b8; cursor:pointer; font-size:16px; line-height:1; padding:2px 4px;">
                    &times;
                </button>
            </div>

            <div style="min-width: 180px;">
                <select name="kategori" id="unit-kategori-select">
                    <option value="">— Semua Kategori —</option>
                    @foreach (\App\Models\Unit::KATEGORI as $kat)
                        <option value="{{ $kat }}" @selected(request('kategori') === $kat)>
                            {{ $kat === 'pks' ? 'PKS' : ucfirst($kat) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button class="btn btn-secondary" type="submit" id="unit-filter-submit">Filter</button>

            <div id="unit-search-indicator" style="display:none; align-items:center; gap:6px; font-size:12.5px; color:var(--primary); font-weight:500;">
                <svg style="width:14px; height:14px; animation: spin 0.8s linear infinite;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
                    <path d="M12 2a10 10 0 0 1 10 10"></path>
                </svg>
                <span>Mencari...</span>
            </div>
        </div>
    </form>

    <div id="unit-table-container">
        @if ($units->isEmpty())
            <div class="card empty">
                <svg style="width:40px;height:40px;color:#94a3b8;margin-bottom:10px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>
                <p style="font-weight:600; color:#475569; margin-bottom:4px;">Tidak ada unit yang ditemukan</p>
                <p style="font-size:13px; color:#94a3b8;">Silakan sesuaikan kata kunci pencarian atau tambahkan unit baru.</p>
            </div>
        @else
            <div class="card-table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 120px;">Kode</th>
                            <th>Nama Unit</th>
                            <th style="width: 140px;">Kategori</th>
                            <th style="width: 150px;">Jumlah DVR</th>
                            <th style="width: 170px; text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($units as $unit)
                            <tr>
                                <td>
                                    <span class="unit-code">{{ $unit->kode }}</span>
                                </td>
                                <td>
                                    <strong style="color:var(--text-heading); font-weight:600;">{{ $unit->nama }}</strong>
                                </td>
                                <td>
                                    <span class="badge badge-{{ strtolower($unit->kategori) }}">
                                        {{ $unit->kategori === 'pks' ? 'PKS' : ucfirst($unit->kategori) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="counter-pill">
                                        <svg style="width:13px;height:13px;opacity:0.7;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="2" y="7" width="20" height="10" rx="2"/><path d="M8 7v10M16 7v10"/>
                                        </svg>
                                        {{ $unit->dvrs_count }} DVR
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <div class="actions-group">
                                        <a class="btn btn-secondary btn-xs" href="{{ route('admin.units.edit', $unit) }}" title="Edit unit">
                                            <svg class="btn-icon" viewBox="0 0 20 20" fill="currentColor">
                                                <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/>
                                            </svg>
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.units.destroy', $unit) }}" style="display:inline;"
                                              onsubmit="return confirm('Hapus unit {{ $unit->nama }}? Seluruh DVR dan kamera di dalamnya ikut terhapus.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-danger btn-xs" type="submit" title="Hapus unit">
                                                <svg class="btn-icon" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                                </svg>
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $units->links() }}
        @endif
    </div>

@push('scripts')
<script>
    (function() {
        var searchInput = document.getElementById('unit-search-input');
        var kategoriSelect = document.getElementById('unit-kategori-select');
        var clearBtn = document.getElementById('unit-search-clear');
        var indicator = document.getElementById('unit-search-indicator');
        var container = document.getElementById('unit-table-container');
        var form = document.getElementById('unit-filter-form');

        var debounceTimer = null;
        var currentAbortController = null;

        function performSearch(targetUrl) {
            if (!targetUrl) {
                var params = new URLSearchParams();
                var searchVal = searchInput ? searchInput.value.trim() : '';
                var katVal = kategoriSelect ? kategoriSelect.value : '';

                if (searchVal) params.set('search', searchVal);
                if (katVal) params.set('kategori', katVal);

                var queryStr = params.toString();
                targetUrl = '{{ route("admin.units.index") }}' + (queryStr ? '?' + queryStr : '');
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
                var newContainer = doc.getElementById('unit-table-container');

                if (newContainer && container) {
                    container.innerHTML = newContainer.innerHTML;
                }

                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', targetUrl);
                }
            })
            .catch(function(err) {
                if (err.name !== 'AbortError') {
                    console.error('Pencarian gagal:', err);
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

        if (kategoriSelect) {
            kategoriSelect.addEventListener('change', function() {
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