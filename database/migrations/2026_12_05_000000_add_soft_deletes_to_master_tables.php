<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom `deleted_at` (soft delete) ke tabel master data yang
 * dipakai resource panel admin. Kolom nullable sehingga data yang sudah ada
 * tidak terpengaruh (semua baris lama dianggap belum dihapus).
 */
return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $tables = [
        'activities',
        'areas',
        'companies',
        'documents',
        'equipment',
        'equipment_types',
        'work_order_findings',
        'housekeeping_areas',
        'housekeeping_manpowers',
        'housekeeping_plans',
        'housekeeping_requests',
        'housekeeping_tasks',
        'hsse_equipment',
        'hsse_equipment_types',
        'hsse_monthly_inspections',
        'kpi_metrics',
        'maintenance_histories',
        'maintenance_requests',
        'regus',
        'users',
        'work_orders',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'deleted_at')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->softDeletes();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'deleted_at')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropSoftDeletes();
            });
        }
    }
};
