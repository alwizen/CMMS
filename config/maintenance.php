<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Work Order Overdue
    |--------------------------------------------------------------------------
    |
    | Pengingat otomatis untuk WO yang melewati `expired_at`. Pada hari
    | pertama pengingat dikirim ke koordinator dan pool fungsi; setelah
    | `escalate_after_days` hari, SPV MOS ikut menerima eskalasi.
    |
    */

    'overdue' => [
        'enabled' => env('OVERDUE_REMINDER_ENABLED', true),
        'escalate_after_days' => (int) env('OVERDUE_ESCALATE_AFTER_DAYS', 3),
        'repeat_after_hours' => (int) env('OVERDUE_REPEAT_AFTER_HOURS', 20),
    ],

];
