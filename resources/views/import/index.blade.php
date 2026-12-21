@extends('layouts.app')

@section('title', 'Import Data CCTV — CCTV Monitoring')

@section('content')
<style>
    /* Styling khusus tabel pratinjau agar header tidak tertimpa CSS global */
    .import-section-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        margin-bottom: 24px;
    }
    .import-card-header {
        padding: 16px 20px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #f8fafc;
        border-top-left-radius: 8px;
        border-top-right-radius: 8px;
    }
    .import-card-title {
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .import-card-body {
        padding: 20px;
    }
    .table-responsive-box {
        width: 100%;
        overflow-x: auto;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #ffffff;
        margin-bottom: 16px;
    }
    .ptpn-preview-table {
        width: 100%;
        border-collapse: collapse !important;
        white-space: nowrap;
        font-size: 12px;
        margin: 0;
    }
    .ptpn-preview-table thead tr.group-header th {
        background: #1e4620 !important;
        color: #ffffff !important;
        font-size: 11.5px !important;
        font-weight: 700 !important;
        text-align: center !important;
        padding: 9px 12px !important;
        border: 1px solid #2f5f32 !important;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }
    .ptpn-preview-table thead tr.col-header th {
        background: #28592c !important;
        color: #ffffff !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        padding: 8px 10px !important;
        border: 1px solid #386f3d !important;
        text-transform: none !important;
        letter-spacing: normal !important;
        text-align: left !important;
    }
    .ptpn-preview-table tbody td {
        padding: 8px 12px !important;
        border: 1px solid #e2e8f0 !important;
        color: #1e293b !important;
        font-size: 12px !important;
        vertical-align: middle;
    }
    .ptpn-preview-table tbody tr:nth-child(even) {
        background: #f8fafc;
    }
    .ptpn-preview-table tbody tr:hover {
        background: #f1f5f9;
    }
    .custom-file-box {
        display: flex;
        align-items: center;
        gap: 12px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 10px 14px;
        background: #f8fafc;
    }
    .custom-file-box:hover {
        border-color: #94a3b8;
    }
    .import-grid-layout {
        display: grid;
        grid-template-columns: 1.1fr 1fr;
        gap: 28px;
        align-items: start;
    }
    @media (max-width: 860px) {
        .import-grid-layout {
            grid-template-columns: 1fr;
            gap: 20px;
        }
        .import-section-card {
            margin-bottom: 16px;
        }
        .import-card-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
            padding: 12px 14px;
        }
        .import-card-body {
            padding: 14px;
        }
    }
</style>

<div style="padding-bottom: 50px;">
    {{-- Header Halaman --}}
    <div class="page-head" style="margin-bottom: 20px;">
        <div class="page-head-title-wrap">
            <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0 0 4px;">Import Data CCTV</h1>
            <p class="page-subtitle" style="font-size: 13px; color: #64748b; margin: 0;">
                Pendaftaran &amp; pembaharuan massal data Unit, DVR, IP, Port RTSP, dan Kamera melalui spreadsheet Excel atau CSV.
            </p>
        </div>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <a class="btn btn-secondary" href="{{ route('admin.dvrs.index') }}">
                &larr; Kembali ke Daftar DVR
            </a>
            <a class="btn btn-secondary" href="{{ route('admin.import.template', ['format' => 'csv']) }}" style="background:#ffffff; color:#334155;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:6px;">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
                </svg>
                Template CSV
            </a>
            <a class="btn btn-primary" href="{{ route('admin.import.template', ['format' => 'xlsx']) }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:6px;">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Download Template Excel (.XLSX)
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success" style="margin-bottom: 20px; font-size: 13.5px;">
            <strong>Sukses:</strong> {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-error" style="margin-bottom: 20px; font-size: 13.5px;">
            <strong>Gagal:</strong> {{ session('error') }}
        </div>
    @endif

    {{-- Card 1: Upload Panel & Petunjuk Teknis --}}
    <div class="import-section-card">
        <div class="import-card-header">
            <h2 class="import-card-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#16804d" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                Upload File Spreadsheet
            </h2>
            <span style="font-size: 12px; color: #64748b;">Mendukung file: <strong>.XLSX</strong> dan <strong>.CSV</strong> (Maks. 10 MB)</span>
        </div>
        <div class="import-card-body">
            <div class="import-grid-layout">
                {{-- Kolom Kiri: Form Input --}}
                <form action="{{ route('admin.import.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div style="margin-bottom: 16px;">
                        <label for="import-file" style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 8px;">
                            Pilih Dokumen File <span style="color:#dc2626;">*</span>
                        </label>
                        <div class="custom-file-box">
                            <input type="file" id="import-file" name="file" accept=".xlsx, .csv, .txt" required style="font-size: 13px; width: 100%;">
                        </div>
                        @error('file')
                            <div class="error-text" style="margin-top: 6px;">{{ $message }}</div>
                        @enderror
                    </div>

                    <div style="background: #f1f5f9; border-left: 3px solid #16804d; padding: 10px 14px; margin-bottom: 20px; font-size: 12px; color: #334155; line-height: 1.5;">
                        <strong>Sistem Sinkronisasi Otomatis:</strong> Data Unit, DVR, dan Kamera yang sudah terdaftar akan diperbarui konfigurasinya. Data yang belum ada akan otomatis dibuatkan baru.
                    </div>

                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary" style="padding: 8px 18px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:6px;">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            Mulai Import Data
                        </button>
                        <a href="{{ route('admin.dvrs.index') }}" class="btn btn-secondary" style="padding: 8px 16px;">
                            Batal
                        </a>
                    </div>
                </form>

                {{-- Kolom Kanan: Panduan Teknis Ringkas --}}
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 16px;">
                    <div style="font-weight: 700; font-size: 13px; color: #0f172a; margin-bottom: 10px;">
                        Ketentuan Pengisian Template Resmi:
                    </div>
                    <table style="width: 100%; font-size: 12px; border-collapse: collapse; margin: 0;">
                        <tbody>
                            <tr>
                                <td style="padding: 6px 0; font-weight: 600; width: 140px; color:#334155; border:none;">Kode SAP Plant &amp; Unit</td>
                                <td style="padding: 6px 0; color:#475569; border:none;">Wajib diisi (contoh: <code>3F02</code> — <code>PKS Tanjung Medan</code>).</td>
                            </tr>
                            <tr>
                                <td style="padding: 6px 0; font-weight: 600; color:#334155; border:none;">Model Perangkat &amp; IP</td>
                                <td style="padding: 6px 0; color:#475569; border:none;">Cukup diisi pada baris <strong>Channel 1</strong>. Baris channel 2–16 otomatis mewarisi DVR &amp; IP yang sama.</td>
                            </tr>
                            <tr>
                                <td style="padding: 6px 0; font-weight: 600; color:#334155; border:none;">Nomor Channel</td>
                                <td style="padding: 6px 0; color:#475569; border:none;">Nomor port channel kamera pada DVR (angka <code>1</code> sampai <code>16</code>).</td>
                            </tr>
                            <tr>
                                <td style="padding: 6px 0; font-weight: 600; color:#334155; border:none;">RTSP Link (Key)</td>
                                <td style="padding: 6px 0; color:#475569; border:none;">URL lengkap Dahua. Jika terisi, IP, Port, kredensial, dan channel otomatis tervalidasi.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Card 2: Pratinjau Struktur Format Tabel Resmi PTPN IV --}}
    <div class="import-section-card">
        <div class="import-card-header">
            <div>
                <h3 class="import-card-title" style="margin-bottom: 2px;">
                    Pratinjau Format Tabel Template Resmi
                </h3>
                <div style="font-size: 12px; color: #64748b;">
                    Struktur 18 kolom standar PTPN IV dengan pengelompokan perangkat dan hierarki multi-channel.
                </div>
            </div>
            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <a href="{{ route('admin.import.template', ['format' => 'csv']) }}" class="btn btn-secondary btn-sm" style="background:#ffffff; color:#334155; border-color:#cbd5e1; font-weight:600;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:4px;">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
                    </svg>
                    Download Format .CSV &darr;
                </a>
                <a href="{{ route('admin.import.template', ['format' => 'xlsx']) }}" class="btn btn-secondary btn-sm" style="background:#f0fdf4; color:#15803d; border-color:#bbf7d0; font-weight:600;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:4px;">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    Download Template Excel (.XLSX) &darr;
                </a>
            </div>
        </div>
        <div class="import-card-body" style="padding-bottom: 24px;">
            <div class="table-responsive-box">
                <table class="ptpn-preview-table">
                    <thead>
                        {{-- Baris 1: Super Header Grup --}}
                        <tr class="group-header">
                            <th colspan="5" style="border-right: 2px solid #163618 !important;">Informasi Unit &amp; Lokasi</th>
                            <th colspan="3" style="border-right: 2px solid #163618 !important;">Perangkat Kamera CCTV</th>
                            <th colspan="6" style="border-right: 2px solid #163618 !important;">Perangkat Recorder (DVR / XVR)</th>
                            <th colspan="4">Real-time Streaming Protocol (RTSP)</th>
                        </tr>
                        {{-- Baris 2: Nama Kolom Detail --}}
                        <tr class="col-header">
                            <th style="width: 40px; text-align:center !important;">No</th>
                            <th style="width: 100px;">Kode SAP Plant</th>
                            <th style="width: 180px;">Nama Unit Usaha</th>
                            <th style="width: 130px;">Station</th>
                            <th style="width: 110px; border-right: 2px solid #163618 !important;">Evidence</th>
                            <th style="width: 140px;">Nama Spot Kamera</th>
                            <th style="width: 90px;">Merek</th>
                            <th style="width: 120px; border-right: 2px solid #163618 !important;">Tipe/Model</th>
                            <th style="width: 90px;">Lokasi</th>
                            <th style="width: 90px;">Merek</th>
                            <th style="width: 140px;">Model Perangkat</th>
                            <th style="width: 80px;">Jenis</th>
                            <th style="width: 80px;">Username</th>
                            <th style="width: 110px; border-right: 2px solid #163618 !important;">Password</th>
                            <th style="width: 80px; text-align:center !important;">Port RTSP</th>
                            <th style="width: 80px; text-align:center !important;">Channel</th>
                            <th style="width: 140px;">IP Public / Domain</th>
                            <th style="min-width: 320px;">RTSP Link (Key) Live Streaming</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Unit 1: PKS Tanjung Medan --}}
                        <tr>
                            <td style="text-align:center; font-weight:600;">1</td>
                            <td><code>3F02</code></td>
                            <td><strong>PKS Tanjung Medan</strong></td>
                            <td><span class="badge badge-info" style="font-size:10.5px;">GERBANG</span></td>
                            <td style="color:#94a3b8; text-align:center; border-right: 2px solid #e2e8f0 !important;">#UNKNOWN!</td>
                            <td><strong>PAGAR</strong></td>
                            <td>Dahua</td>
                            <td style="color:#94a3b8; border-right: 2px solid #e2e8f0 !important;">—</td>
                            <td>PKS</td>
                            <td>Dahua</td>
                            <td><strong>DH-XVR5116H-I3</strong></td>
                            <td>XVR</td>
                            <td>admin</td>
                            <td style="border-right: 2px solid #e2e8f0 !important;">••••••••</td>
                            <td style="text-align:center;"><span class="badge badge-warning" style="font-size:11px;">38003</span></td>
                            <td style="text-align:center; font-weight:700;">1</td>
                            <td style="font-family:monospace;">118.97.163.51</td>
                            <td style="background:#f0fdf4; font-family:monospace; font-size:11px; color:#166534;">rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=1&amp;subtype=0</td>
                        </tr>
                        <tr>
                            <td></td>
                            <td><code>3F02</code></td>
                            <td>PKS Tanjung Medan</td>
                            <td><span class="badge badge-info" style="font-size:10.5px;">JEMBATAN TIMBANG</span></td>
                            <td style="color:#94a3b8; text-align:center; border-right: 2px solid #e2e8f0 !important;">#UNKNOWN!</td>
                            <td><strong>TIMBANGAN 2</strong></td>
                            <td>Dahua</td>
                            <td style="color:#94a3b8; border-right: 2px solid #e2e8f0 !important;">—</td>
                            <td style="color:#94a3b8;"><em>(sama)</em></td>
                            <td style="color:#94a3b8;"><em>(sama)</em></td>
                            <td style="color:#94a3b8;"><em>(mengikuti CH 1)</em></td>
                            <td style="color:#94a3b8;"><em>(sama)</em></td>
                            <td>admin</td>
                            <td style="border-right: 2px solid #e2e8f0 !important;">••••••••</td>
                            <td style="text-align:center;"><span class="badge badge-warning" style="font-size:11px;">38003</span></td>
                            <td style="text-align:center; font-weight:700;">2</td>
                            <td style="font-family:monospace;">118.97.163.51</td>
                            <td style="background:#f0fdf4; font-family:monospace; font-size:11px; color:#166534;">rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=2&amp;subtype=0</td>
                        </tr>
                        <tr>
                            <td></td>
                            <td><code>3F02</code></td>
                            <td>PKS Tanjung Medan</td>
                            <td><span class="badge badge-info" style="font-size:10.5px;">JEMBATAN TIMBANG</span></td>
                            <td style="color:#94a3b8; text-align:center; border-right: 2px solid #e2e8f0 !important;">#UNKNOWN!</td>
                            <td><strong>TIMBANGAN 1</strong></td>
                            <td>Dahua</td>
                            <td style="color:#94a3b8; border-right: 2px solid #e2e8f0 !important;">—</td>
                            <td style="color:#94a3b8;"><em>(sama)</em></td>
                            <td style="color:#94a3b8;"><em>(sama)</em></td>
                            <td style="color:#94a3b8;"><em>(mengikuti CH 1)</em></td>
                            <td style="color:#94a3b8;"><em>(sama)</em></td>
                            <td>admin</td>
                            <td style="border-right: 2px solid #e2e8f0 !important;">••••••••</td>
                            <td style="text-align:center;"><span class="badge badge-warning" style="font-size:11px;">38003</span></td>
                            <td style="text-align:center; font-weight:700;">3</td>
                            <td style="font-family:monospace;">118.97.163.51</td>
                            <td style="background:#f0fdf4; font-family:monospace; font-size:11px; color:#166534;">rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=3&amp;subtype=0</td>
                        </tr>
                        <tr>
                            <td></td>
                            <td><code>3F02</code></td>
                            <td>PKS Tanjung Medan</td>
                            <td><span class="badge badge-info" style="font-size:10.5px;">PEKARANGAN</span></td>
                            <td style="color:#94a3b8; text-align:center; border-right: 2px solid #e2e8f0 !important;">#UNKNOWN!</td>
                            <td><strong>PEKARANGAN</strong></td>
                            <td>Dahua</td>
                            <td style="color:#94a3b8; border-right: 2px solid #e2e8f0 !important;">—</td>
                            <td style="color:#94a3b8;"><em>(sama)</em></td>
                            <td style="color:#94a3b8;"><em>(sama)</em></td>
                            <td style="color:#94a3b8;"><em>(mengikuti CH 1)</em></td>
                            <td style="color:#94a3b8;"><em>(sama)</em></td>
                            <td>admin</td>
                            <td style="border-right: 2px solid #e2e8f0 !important;">••••••••</td>
                            <td style="text-align:center;"><span class="badge badge-warning" style="font-size:11px;">38003</span></td>
                            <td style="text-align:center; font-weight:700;">4</td>
                            <td style="font-family:monospace;">118.97.163.51</td>
                            <td style="background:#f0fdf4; font-family:monospace; font-size:11px; color:#166534;">rtsp://admin:Xtend123@118.97.163.51:38003/cam/realmonitor?channel=4&amp;subtype=0</td>
                        </tr>
                        {{-- Unit 2: PKS Sei Galuh --}}
                        <tr style="border-top: 2px solid #cbd5e1;">
                            <td style="text-align:center; font-weight:600;">2</td>
                            <td><code>3F01</code></td>
                            <td><strong>PKS Sei Galuh</strong></td>
                            <td><span class="badge badge-info" style="font-size:10.5px;">GERBANG</span></td>
                            <td style="color:#94a3b8; text-align:center; border-right: 2px solid #e2e8f0 !important;">#UNKNOWN!</td>
                            <td><strong>PINTU GERBANG</strong></td>
                            <td>Dahua</td>
                            <td style="color:#94a3b8; border-right: 2px solid #e2e8f0 !important;">—</td>
                            <td>PKS</td>
                            <td>Dahua</td>
                            <td><strong>DH-XVR5116H-I3</strong></td>
                            <td>XVR</td>
                            <td>admin</td>
                            <td style="border-right: 2px solid #e2e8f0 !important;">••••••••</td>
                            <td style="text-align:center;"><span class="badge badge-warning" style="font-size:11px;">38006</span></td>
                            <td style="text-align:center; font-weight:700;">1</td>
                            <td style="font-family:monospace;">118.97.163.51</td>
                            <td style="background:#f0fdf4; font-family:monospace; font-size:11px; color:#166534;">rtsp://admin:Xtend123@118.97.163.51:38006/cam/realmonitor?channel=1&amp;subtype=0</td>
                        </tr>
                        <tr>
                            <td></td>
                            <td><code>3F01</code></td>
                            <td>PKS Sei Galuh</td>
                            <td><span class="badge badge-info" style="font-size:10.5px;">TIMBANGAN</span></td>
                            <td style="color:#94a3b8; text-align:center; border-right: 2px solid #e2e8f0 !important;">#UNKNOWN!</td>
                            <td><strong>TIMBANGAN 2 depan</strong></td>
                            <td>Dahua</td>
                            <td style="color:#94a3b8; border-right: 2px solid #e2e8f0 !important;">—</td>
                            <td style="color:#94a3b8;"><em>(sama)</em></td>
                            <td style="color:#94a3b8;"><em>(sama)</em></td>
                            <td style="color:#94a3b8;"><em>(mengikuti CH 1)</em></td>
                            <td style="color:#94a3b8;"><em>(sama)</em></td>
                            <td>admin</td>
                            <td style="border-right: 2px solid #e2e8f0 !important;">••••••••</td>
                            <td style="text-align:center;"><span class="badge badge-warning" style="font-size:11px;">38006</span></td>
                            <td style="text-align:center; font-weight:700;">2</td>
                            <td style="font-family:monospace;">118.97.163.51</td>
                            <td style="background:#f0fdf4; font-family:monospace; font-size:11px; color:#166534;">rtsp://admin:Xtend123@118.97.163.51:38006/cam/realmonitor?channel=2&amp;subtype=0</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div style="font-size: 11.5px; color: #64748b; display: flex; align-items: center; justify-content: space-between;">
                <span>* Geser tabel ke kanan untuk melihat rincian kolom Port, Channel, IP Public, dan RTSP Link.</span>
                <span style="font-style: italic;">Standar Inventaris CCTV PTPN IV Regional III</span>
            </div>
        </div>
    </div>
</div>
@endsection
