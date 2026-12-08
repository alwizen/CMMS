<?php

namespace App\Filament\Concerns;

use App\Models\Activity;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Document;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\HousekeepingArea;
use App\Models\HousekeepingManpower;
use App\Models\HousekeepingPlan;
use App\Models\HousekeepingRequest;
use App\Models\HousekeepingTask;
use App\Models\HsseChecklistItem;
use App\Models\HsseEquipment;
use App\Models\HsseEquipmentType;
use App\Models\HsseMonthlyInspection;
use App\Models\KpiMetric;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceRequest;
use App\Models\Regu;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderFinding;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Mengaktifkan pencarian global (global search) untuk seluruh resource
 * beserta atribut & detail hasil yang relevan.
 *
 * Konfigurasi dipusatkan per model agar resource admin maupun app panel
 * memakai perilaku pencarian yang konsisten.
 */
trait GloballySearchable
{
    public static function getRecordTitleAttribute(): ?string
    {
        return static::globalSearchConfig()['title'] ?? null;
    }

    /**
     * @return array<int, string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return static::globalSearchConfig()['attributes'] ?? [];
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = static::globalSearchConfig()['details'] ?? null;

        if ($details === null) {
            return [];
        }

        return array_map(
            fn (mixed $value): string => filled($value) ? (string) $value : '-',
            $details($record),
        );
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        $relations = static::globalSearchConfig()['relations'] ?? [];

        $query = parent::getGlobalSearchEloquentQuery();

        return $relations === [] ? $query : $query->with($relations);
    }

    /**
     * @return array{title?: string, attributes?: array<int, string>, relations?: array<int, string>, details?: callable(Model): array<string, mixed>}
     */
    private static function globalSearchConfig(): array
    {
        return match (static::$model) {
            Activity::class => [
                'title' => 'name',
                'attributes' => ['name', 'reference', 'interval', 'equipmentType.name'],
                'relations' => ['equipmentType'],
                'details' => fn (Activity $record): array => [
                    'Tipe Equipment' => $record->equipmentType?->name,
                    'Interval' => $record->interval,
                ],
            ],
            AuditLog::class => [
                'title' => 'id',
                'attributes' => ['user_name', 'ip_address', 'auditable_type', 'event'],
                'details' => fn (AuditLog $record): array => [
                    'Aksi' => AuditLog::EVENTS[$record->event] ?? $record->event,
                    'Record' => class_basename($record->auditable_type).' #'.$record->auditable_id,
                ],
            ],
            Area::class => [
                'title' => 'name',
                'attributes' => ['name', 'code', 'description', 'company.name'],
                'relations' => ['company'],
                'details' => fn (Area $record): array => [
                    'Kode' => $record->code,
                    'Perusahaan' => $record->company?->name,
                ],
            ],
            Company::class => [
                'title' => 'name',
                'attributes' => ['name', 'code', 'description'],
                'details' => fn (Company $record): array => [
                    'Kode' => $record->code,
                ],
            ],
            Document::class => [
                'title' => 'title',
                'attributes' => ['title', 'document_number', 'issuer', 'description', 'equipment.tag_number'],
                'relations' => ['equipment'],
                'details' => fn (Document $record): array => [
                    'Nomor' => $record->document_number,
                    'Tipe' => Document::TYPES[$record->document_type] ?? $record->document_type,
                    'Equipment' => $record->equipment?->tag_number,
                ],
            ],
            Equipment::class => [
                'title' => 'tag_number',
                'attributes' => ['tag_number', 'pm_tag', 'description', 'serial_number', 'manufacturer', 'model', 'equipmentType.name', 'area.name'],
                'relations' => ['equipmentType', 'area'],
                'details' => fn (Equipment $record): array => [
                    'Tipe' => $record->equipmentType?->name,
                    'Area' => $record->area?->name,
                    'Status' => $record->status,
                ],
            ],
            EquipmentType::class => [
                'title' => 'name',
                'attributes' => ['name', 'code', 'description', 'fungsi'],
                'details' => fn (EquipmentType $record): array => [
                    'Kode' => $record->code,
                    'Fungsi' => $record->fungsi,
                ],
            ],
            WorkOrderFinding::class => [
                'title' => 'finding_number',
                'attributes' => ['finding_number', 'description', 'status', 'equipment.tag_number', 'activity.name'],
                'relations' => ['equipment'],
                'details' => fn (WorkOrderFinding $record): array => [
                    'Equipment' => $record->equipment?->tag_number,
                    'Status' => $record->status,
                ],
            ],
            HousekeepingArea::class => [
                'title' => 'name',
                'attributes' => ['name', 'code', 'description', 'company.name'],
                'relations' => ['company'],
                'details' => fn (HousekeepingArea $record): array => [
                    'Kode' => $record->code,
                    'Perusahaan' => $record->company?->name,
                ],
            ],
            HousekeepingManpower::class => [
                'title' => 'name',
                'attributes' => ['name', 'employee_number', 'phone', 'area.name'],
                'relations' => ['area'],
                'details' => fn (HousekeepingManpower $record): array => [
                    'NIK' => $record->employee_number,
                    'Area' => $record->area?->name,
                    'Telepon' => $record->phone,
                ],
            ],
            HousekeepingPlan::class => [
                'title' => 'plan_number',
                'attributes' => ['plan_number', 'note', 'status', 'area.name'],
                'relations' => ['area'],
                'details' => fn (HousekeepingPlan $record): array => [
                    'Area' => $record->area?->name,
                    'Tanggal' => $record->plan_date,
                    'Status' => $record->status,
                ],
            ],
            HousekeepingRequest::class => [
                'title' => 'request_number',
                'attributes' => ['request_number', 'description', 'priority', 'status', 'area.name', 'facility.name'],
                'relations' => ['area', 'facility'],
                'details' => fn (HousekeepingRequest $record): array => [
                    'Area' => $record->area?->name,
                    'Fasilitas' => $record->facility?->name,
                    'Status' => $record->status,
                ],
            ],
            HousekeepingTask::class => [
                'title' => 'name',
                'attributes' => ['name', 'description', 'facility.name'],
                'relations' => ['facility'],
                'details' => fn (HousekeepingTask $record): array => [
                    'Fasilitas' => $record->facility?->name,
                ],
            ],
            HsseEquipment::class => [
                'title' => 'code',
                'attributes' => ['code', 'description', 'equipmentType.name', 'area.name', 'regu.name'],
                'relations' => ['equipmentType', 'area', 'regu'],
                'details' => fn (HsseEquipment $record): array => [
                    'Tipe' => $record->equipmentType?->name,
                    'Area' => $record->area?->name,
                    'Regu' => $record->regu?->name,
                ],
            ],
            HsseChecklistItem::class => [
                'title' => 'name',
                'attributes' => ['name', 'type', 'answer_type', 'reference', 'equipmentType.name'],
                'relations' => ['equipmentType'],
                'details' => fn (HsseChecklistItem $record): array => [
                    'Tipe Equipment' => $record->equipmentType?->name,
                    'Tipe' => HsseChecklistItem::TYPES[$record->type] ?? $record->type,
                    'Tipe Jawaban' => HsseChecklistItem::ANSWER_TYPES[$record->answer_type] ?? $record->answer_type,
                ],
            ],
            HsseEquipmentType::class => [
                'title' => 'name',
                'attributes' => ['name', 'code', 'description'],
                'details' => fn (HsseEquipmentType $record): array => [
                    'Kode' => $record->code,
                ],
            ],
            HsseMonthlyInspection::class => [
                'title' => 'inspection_number',
                'attributes' => ['inspection_number', 'period', 'status', 'notes'],
                'details' => fn (HsseMonthlyInspection $record): array => [
                    'Periode' => $record->period,
                    'Status' => $record->status,
                ],
            ],
            KpiMetric::class => [
                'title' => 'key',
                'attributes' => ['key', 'source'],
                'details' => fn (KpiMetric $record): array => [
                    'Sumber' => $record->source,
                    'Target' => $record->target_value,
                    'Bobot' => $record->weight,
                ],
            ],
            MaintenanceHistory::class => [
                'title' => 'work_order_number',
                'attributes' => ['work_order_number', 'description', 'findings', 'actions_taken', 'status', 'equipment.tag_number'],
                'relations' => ['equipment'],
                'details' => fn (MaintenanceHistory $record): array => [
                    'Equipment' => $record->equipment?->tag_number,
                    'Tanggal' => $record->maintenance_date,
                    'Status' => $record->status,
                ],
            ],
            MaintenanceRequest::class => [
                'title' => 'request_number',
                'attributes' => ['request_number', 'description', 'operation_status', 'status', 'equipment.tag_number'],
                'relations' => ['equipment'],
                'details' => fn (MaintenanceRequest $record): array => [
                    'Equipment' => $record->equipment?->tag_number,
                    'Status' => $record->status,
                ],
            ],
            Regu::class => [
                'title' => 'name',
                'attributes' => ['name'],
                'details' => fn (Regu $record): array => [
                    'Aktif' => $record->is_active ? 'Ya' : 'Tidak',
                ],
            ],
            User::class => [
                'title' => 'name',
                'attributes' => ['name', 'email', 'employee_number', 'phone'],
                'details' => fn (User $record): array => [
                    'Email' => $record->email,
                    'NIK' => $record->employee_number,
                    'Fungsi' => $record->fungsi,
                ],
            ],
            WorkOrder::class => [
                'title' => 'work_order_number',
                'attributes' => ['work_order_number', 'note', 'status', 'classification', 'interval', 'equipment.tag_number'],
                'relations' => ['equipment'],
                'details' => fn (WorkOrder $record): array => [
                    'Equipment' => $record->equipment?->tag_number,
                    'Status' => $record->status,
                    'Classification' => $record->classification,
                ],
            ],
            default => [],
        };
    }
}
