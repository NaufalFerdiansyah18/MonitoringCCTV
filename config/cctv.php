<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mode Kamera
    |--------------------------------------------------------------------------
    |
    | local  : gunakan ip_local + port_local.
    | public : gunakan ip_public + port_public (URL tidak dibangkitkan bila
    |          ip_public kosong).
    |
    */

    'mode' => env('CCTV_MODE', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Subtype Stream Dahua
    |--------------------------------------------------------------------------
    |
    | 0 = stream utama, 1 = substream (hemat bandwidth untuk grid).
    |
    */

    'subtype' => env('CCTV_SUBTYPE', 0),

    /*
    |--------------------------------------------------------------------------
    | Subtype Stream Grid (Liveview)
    |--------------------------------------------------------------------------
    |
    | Subtype yang dipakai tile grid di liveview (default substream agar beban
    | lebih ringan). Fullscreen/rekaman/probing tetap memakai 'subtype' di atas.
    |
    */

    'grid_subtype' => env('CCTV_GRID_SUBTYPE', 1),

    /*
    |--------------------------------------------------------------------------
    | Mode Codec FFmpeg (Stream Mode)
    |--------------------------------------------------------------------------
    |
    | 'copy'       : 0% CPU, ultra-cepat. Langsung remux H.264 RTSP ke HLS tanpa transcode.
    |                Sangat direkomendasikan untuk 16+ kamera agar berjalan instan tanpa buffering.
    | 'transcode'  : Re-encode H.264 (CPU tinggi, hanya jika format kamera non-standar).
    |
    */

    'stream_mode' => env('CCTV_STREAM_MODE', 'transcode'),

    /*
    |--------------------------------------------------------------------------
    | Batas Streaming Bersamaan
    |--------------------------------------------------------------------------
    |
    | Jumlah maksimum stream yang boleh berjalan sekaligus (1 proses FFmpeg per kamera).
    | Atur angka lebih besar (contoh: 32, 64) atau isi 0 untuk UNLIMITED (tanpa batas / fleksibel).
    |
    */

    'max_concurrent_streams' => (int) env('MAX_CONCURRENT_STREAMS', 32),

    /*
    |--------------------------------------------------------------------------
    | Path Binary FFmpeg
    |--------------------------------------------------------------------------
    |
    | Dipakai oleh StreamManager (multi-stream) saat membangkitkan HLS.
    |
    */

    'ffmpeg_path' => env('FFMPEG_PATH', 'ffmpeg'),

];
