@extends('layouts.app')

@section('title', 'Edit User — CCTV Monitoring')

@section('content')
    <div class="page-head">
        <div class="page-head-title-wrap">
            <h1>Edit Pengguna</h1>
            <p class="page-subtitle">Perbarui data login, profil personel, peran sistem, dan unit akses.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('admin.users.index') }}">
            Kembali ke Daftar
        </a>
    </div>

    <form class="card" method="POST" action="{{ route('admin.users.update', $user) }}" style="max-width: 760px;">
        @csrf
        @method('PUT')

        <div class="form-section-title">
            <span class="step-num">1</span> Informasi Akun Pengguna
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="name">Nama Lengkap <span class="required-mark">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required autofocus>
                <div class="form-hint">Nama pengguna atau posisi dinas.</div>
                @error('name') <div class="error-text">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label for="username">Username <span style="font-weight:400; color:#64748b;">(opsional)</span></label>
                <input type="text" id="username" name="username" value="{{ old('username', $user->username) }}" placeholder="Contoh: pks.seigaluh" autocomplete="off">
                <div class="form-hint">Username unik untuk login alternatif selain email.</div>
                @error('username') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="email">Alamat Email <span class="required-mark">*</span></label>
                <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                <div class="form-hint">Digunakan untuk autentikasi sistem.</div>
                @error('email') <div class="error-text">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label for="password">Password Baru <span style="font-weight:400; color:#64748b;">(opsional)</span></label>
                <div class="password-input-wrap">
                    <input type="password" id="password" name="password" placeholder="Kosongkan jika tetap">
                    <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility('password', this)" title="Lihat/Sembunyikan Password">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
                <div class="form-hint">Hanya isi bidang ini apabila ingin mereset password akun.</div>
                @error('password') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-section-title" style="margin-top: 10px;">
            <span class="step-num">2</span> Peran & Hak Akses
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="role">Peran Sistem (Role) <span class="required-mark">*</span></label>
                <select id="role" name="role" @disabled($user->is(auth()->user())) required onchange="handleRoleChange(this.value)">
                    <option value="teknis" @selected(old('role', $user->role) === 'teknis')>Teknis (Petugas Unit / Bagian)</option>
                    <option value="superadmin" @selected(old('role', $user->role) === 'superadmin')>Superadmin (Akses Penuh Semua Unit & Master Data)</option>
                </select>
                @if ($user->is(auth()->user()))
                    <input type="hidden" name="role" value="superadmin">
                @endif
                <div class="form-hint">Tingkat wewenang user dalam sistem.</div>
                @error('role') <div class="error-text">{{ $message }}</div> @enderror
            </div>
            <div class="form-group" id="group-select-wrap">
                <label for="technical_group_id">Grup Teknis (Bagian)</label>
                <select id="technical_group_id" name="technical_group_id" @disabled($user->is(auth()->user()))>
                    <option value="">— Pilih grup bagian —</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}" @selected(old('technical_group_id', $user->technical_group_id) == $group->id)>
                            Bagian {{ $group->nama }}
                        </option>
                    @endforeach
                </select>
                <div class="form-hint" id="group-hint">Contoh: Tekpol (PKS), Tanaman/DPM (Kebun), PMO (Biogas).</div>
                @error('technical_group_id') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-row" id="unit-specific-row">
            <div class="form-group">
                <label for="unit_id">Unit Khusus <span style="font-weight:400; color:#64748b;">(Opsional - Akses Terbatas 1 Unit Saja)</span></label>
                <select id="unit_id" name="unit_id" @disabled($user->is(auth()->user()))>
                    <option value="">— Akses Seluruh Unit sesuai Grup Bagian —</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected(old('unit_id', $user->unit_id) == $unit->id)>
                            [{{ strtoupper($unit->kategori) }}] {{ $unit->nama }} ({{ $unit->kode }})
                        </option>
                    @endforeach
                </select>
                <div class="form-hint">Pilih unit ini jika akun diperuntukkan khusus bagi petugas di 1 unit operasional tertentu (misal akun PKS Sei Galuh).</div>
                @error('unit_id') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>

        <div id="role-info-banner" class="info-banner" style="margin-top: 10px;">
            <strong>Catatan Hak Akses:</strong> <span id="role-info-text">Akun Teknis dapat memantau liveview kamera unit yang terdaftar pada grup teknis atau unit khusus yang dipilih.</span>
        </div>

        <div class="actions" style="margin-top: 24px;">
            <button class="btn btn-primary" type="submit">
                <svg class="btn-icon" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                </svg>
                Perbarui Pengguna
            </button>
            <a class="btn btn-secondary" href="{{ route('admin.users.index') }}">Batal</a>
        </div>
    </form>

    <script>
        function handleRoleChange(role) {
            const groupSelect = document.getElementById('technical_group_id');
            const unitSelect = document.getElementById('unit_id');
            const groupWrap = document.getElementById('group-select-wrap');
            const unitRow = document.getElementById('unit-specific-row');
            const groupHint = document.getElementById('group-hint');
            const infoText = document.getElementById('role-info-text');

            if (!groupSelect) return;

            const isSelf = {{ $user->is(auth()->user()) ? 'true' : 'false' }};
            if (isSelf) return;

            if (role === 'superadmin') {
                groupSelect.value = '';
                groupSelect.disabled = true;
                if (unitSelect) { unitSelect.value = ''; unitSelect.disabled = true; }
                if (groupWrap) groupWrap.style.opacity = '0.5';
                if (unitRow) unitRow.style.opacity = '0.5';
                if (groupHint) groupHint.textContent = 'Tidak diperlukan (Superadmin otomatis dapat mengakses seluruh unit).';
                if (infoText) infoText.textContent = 'Superadmin memiliki akses penuh ke manajemen Unit, DVR, Kamera, User, dan Test RTSP.';
            } else {
                groupSelect.disabled = false;
                if (unitSelect) unitSelect.disabled = false;
                if (groupWrap) groupWrap.style.opacity = '1';
                if (unitRow) unitRow.style.opacity = '1';
                if (groupHint) groupHint.textContent = 'Pilih bagian (Tekpol, Tanaman, DPM, atau PMO).';
                if (infoText) infoText.textContent = 'Pilih Grup Teknis untuk akses seluruh unit di bagian tersebut, atau tentukan Unit Khusus jika akun hanya boleh melihat 1 unit.';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const roleEl = document.getElementById('role');
            if (roleEl) handleRoleChange(roleEl.value);
        });
    </script>
@endsection
