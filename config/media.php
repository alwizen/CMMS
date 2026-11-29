<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Kompresi Foto
    |--------------------------------------------------------------------------
    |
    | Foto unggahan (maintenance, housekeeping & HSSE) otomatis dikonversi ke
    | WebP agar hemat penyimpanan. Ukuran akhir ditargetkan pada rentang
    | `min_kb`–`max_kb` (default 50–100 KB): kualitas diturunkan bertahap bila
    | melebihi `max_kb`, dan dinaikkan bila di bawah `min_kb` (selama masih
    | memungkinkan) agar foto tidak terlalu kecil/pecah saat di-zoom.
    |
    */

    'webp_quality' => (int) env('IMAGE_WEBP_QUALITY', 82),

    'max_width' => (int) env('IMAGE_MAX_WIDTH', 1920),

    'min_kb' => (int) env('IMAGE_MIN_KB', 50),

    'max_kb' => (int) env('IMAGE_MAX_KB', 100),

    'min_quality' => (int) env('IMAGE_MIN_QUALITY', 62),

    /*
    |--------------------------------------------------------------------------
    | Disk Penyimpanan Media
    |--------------------------------------------------------------------------
    |
    | "local" (disk server) atau "r2" (Cloudflare R2, bucket privat).
    | Untuk produksi isi nilai R2 di bawah lalu ubah MEDIA_DISK=r2.
    |
    */

    'disk' => env('MEDIA_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Masa Berlaku URL Media (menit)
    |--------------------------------------------------------------------------
    |
    | Untuk disk privat (R2) API mengirim presigned URL. Nilai ini menentukan
    | berapa lama URL berlaku. URL di-cache agar stabil bagi cache gambar app.
    |
    */

    'url_ttl_minutes' => (int) env('MEDIA_URL_TTL_MINUTES', 720),

];
