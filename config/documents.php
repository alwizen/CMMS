<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Disk Penyimpanan Dokumen
    |--------------------------------------------------------------------------
    |
    | Dokumen (PDF, Office, CAD) disimpan di Cloudflare R2 sebagai bucket
    | privat. Unggahan dilakukan langsung dari browser ke R2 memakai presigned
    | PUT agar file besar (100 MB+) tidak melewati batas upload PHP.
    |
    */

    'disk' => env('DOCUMENTS_DISK', 'r2'),

    'prefix' => env('DOCUMENTS_PREFIX', 'documents'),

    /*
    |--------------------------------------------------------------------------
    | Batas Ukuran
    |--------------------------------------------------------------------------
    |
    | Ukuran maksimum per dokumen dalam kilobyte (KB). Default 102400 KB
    | sama dengan 100 MB.
    |
    */

    'max_kb' => (int) env('DOCUMENTS_MAX_KB', 102400),

    /*
    |--------------------------------------------------------------------------
    | Tipe File yang Diizinkan
    |--------------------------------------------------------------------------
    |
    | Ekstensi (huruf kecil) yang boleh diunggah.
    |
    */

    'extensions' => [
        'pdf',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'ppt',
        'pptx',
        'dwg',
        'dxf',
    ],

    /*
    |--------------------------------------------------------------------------
    | Masa Berlaku Presigned URL Upload
    |--------------------------------------------------------------------------
    |
    | Berapa menit URL presigned PUT berlaku sejak diterbitkan. Beri waktu
    | cukup untuk file besar pada koneksi lambat.
    |
    */

    'presign_ttl_minutes' => (int) env('DOCUMENTS_PRESIGN_TTL_MINUTES', 30),

    /*
    |--------------------------------------------------------------------------
    | Masa Berlaku URL Unduh
    |--------------------------------------------------------------------------
    |
    | Berapa menit URL presigned GET berlaku saat file disajikan.
    |
    */

    'url_ttl_minutes' => (int) env('DOCUMENTS_URL_TTL_MINUTES', 5),

];
