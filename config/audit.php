<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Audit Trail
    |--------------------------------------------------------------------------
    |
    | Menyalakan/mematikan pencatatan riwayat aktivitas pada model kunci.
    | Dimatikan sementara saat seeding atau impor massal bila perlu.
    |
    */

    'enabled' => env('AUDIT_LOG_ENABLED', true),

];
