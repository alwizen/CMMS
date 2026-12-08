<?php

namespace Tests\Feature;

use App\Filament\Imports\ActivityImporter;
use App\Filament\Imports\AreaImporter;
use App\Filament\Imports\EquipmentImporter;
use App\Filament\Imports\EquipmentTypeImporter;
use App\Filament\Imports\HousekeepingAreaImporter;
use App\Filament\Imports\HousekeepingManpowerImporter;
use App\Filament\Imports\HousekeepingTaskImporter;
use App\Filament\Imports\HsseChecklistItemImporter;
use App\Filament\Imports\HsseEquipmentImporter;
use App\Filament\Imports\HsseEquipmentTypeImporter;
use App\Models\Activity;
use App\Models\Area;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\HousekeepingArea;
use App\Models\HousekeepingFacility;
use App\Models\HousekeepingManpower;
use App\Models\HousekeepingTask;
use App\Models\HsseChecklistItem;
use App\Models\HsseEquipment;
use App\Models\HsseEquipmentType;
use App\Models\Regu;
use App\Models\User;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ImporterTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Company $company;

    protected Area $area;

    protected EquipmentType $pumpType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->company = Company::create([
            'code' => 'FT-TGL',
            'name' => 'FT Tegal',
        ]);

        $this->area = Area::create([
            'company_id' => $this->company->id,
            'code' => 'LOAD',
            'name' => 'Loading',
        ]);

        $this->pumpType = EquipmentType::create([
            'code' => 'pump',
            'name' => 'Pompa',
        ]);
    }

    /**
     * @param  class-string  $importerClass
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function runImport(string $importerClass, array $rows): void
    {
        $columnMap = collect($importerClass::getColumns())
            ->mapWithKeys(fn ($column): array => [$column->getName() => $column->getName()])
            ->all();

        $import = Import::create([
            'file_name' => 'test.csv',
            'file_path' => 'imports/test.csv',
            'importer' => $importerClass,
            'total_rows' => count($rows),
            'successful_rows' => 0,
            'user_id' => $this->user->id,
        ]);

        $importer = $import->getImporter($columnMap, []);

        foreach ($rows as $row) {
            $importer($row);
        }
    }

    public function test_area_import_resolves_company_by_name_code_and_id(): void
    {
        $this->runImport(AreaImporter::class, [
            ['company_id' => 'FT Tegal', 'code' => 'STORE', 'name' => 'Storage'],
            ['company_id' => 'FT-TGL', 'code' => 'UTIL', 'name' => 'Utility'],
            ['company_id' => (string) $this->company->id, 'code' => 'MCC', 'name' => 'MCC'],
        ]);

        $this->assertDatabaseHas('areas', ['code' => 'STORE', 'company_id' => $this->company->id]);
        $this->assertDatabaseHas('areas', ['code' => 'UTIL', 'company_id' => $this->company->id]);
        $this->assertDatabaseHas('areas', ['code' => 'MCC', 'company_id' => $this->company->id]);
    }

    public function test_area_import_updates_existing_row_instead_of_duplicating(): void
    {
        $this->runImport(AreaImporter::class, [
            ['company_id' => 'FT-TGL', 'code' => 'LOAD', 'name' => 'Loading Baru', 'description' => 'Diperbarui'],
        ]);

        $this->assertSame(1, Area::where('company_id', $this->company->id)->where('code', 'LOAD')->count());
        $this->assertSame('Loading Baru', $this->area->fresh()->name);
        $this->assertSame('Diperbarui', $this->area->fresh()->description);
    }

    public function test_area_import_parses_boolean_variants(): void
    {
        $this->runImport(AreaImporter::class, [
            ['company_id' => 'FT-TGL', 'code' => 'A1', 'name' => 'A1', 'is_active' => 'inactive'],
            ['company_id' => 'FT-TGL', 'code' => 'A2', 'name' => 'A2', 'is_active' => '0'],
            ['company_id' => 'FT-TGL', 'code' => 'A3', 'name' => 'A3', 'is_active' => 'aktif'],
        ]);

        $this->assertFalse((bool) Area::where('code', 'A1')->value('is_active'));
        $this->assertFalse((bool) Area::where('code', 'A2')->value('is_active'));
        $this->assertTrue((bool) Area::where('code', 'A3')->value('is_active'));
    }

    public function test_area_import_stores_coordinates(): void
    {
        $this->runImport(AreaImporter::class, [
            [
                'company_id' => 'FT-TGL',
                'code' => 'GEO',
                'name' => 'Geo Area',
                'latitude' => '-6.8702557',
                'longitude' => '109.1867048',
            ],
        ]);

        $area = Area::where('code', 'GEO')->first();

        $this->assertSame(-6.8702557, $area->latitude);
        $this->assertSame(109.1867048, $area->longitude);
    }

    public function test_area_import_fails_when_company_is_unknown(): void
    {
        $this->expectException(ValidationException::class);

        $this->runImport(AreaImporter::class, [
            ['company_id' => 'PT Tidak Ada', 'code' => 'X1', 'name' => 'X1'],
        ]);
    }

    public function test_area_import_keeps_optional_values_when_blank_on_update(): void
    {
        $this->area->update([
            'description' => 'Deskripsi lama',
            'is_active' => false,
        ]);

        $this->runImport(AreaImporter::class, [
            ['company_id' => 'FT-TGL', 'code' => 'LOAD', 'name' => 'Loading'],
        ]);

        $area = $this->area->fresh();

        $this->assertSame('Deskripsi lama', $area->description);
        $this->assertFalse($area->is_active);
    }

    public function test_equipment_import_resolves_area_and_type_and_updates_by_tag_number(): void
    {
        $this->runImport(EquipmentImporter::class, [
            [
                'area_id' => 'LOAD',
                'tag_number' => 'P-101',
                'description' => 'Pompa transfer',
                'equipment_type_id' => 'Pompa',
                'status' => 'active',
                'criticality' => 'medium',
            ],
        ]);

        $equipment = Equipment::where('tag_number', 'P-101')->first();

        $this->assertNotNull($equipment);
        $this->assertSame($this->area->id, $equipment->area_id);
        $this->assertSame($this->pumpType->id, $equipment->equipment_type_id);

        $this->runImport(EquipmentImporter::class, [
            [
                'area_id' => 'Loading',
                'tag_number' => 'P-101',
                'description' => 'Pompa transfer utama',
                'equipment_type_id' => 'pump',
                'status' => 'active',
                'criticality' => 'high',
            ],
        ]);

        $this->assertSame(1, Equipment::where('tag_number', 'P-101')->count());
        $this->assertSame('Pompa transfer utama', $equipment->fresh()->description);
        $this->assertSame('high', $equipment->fresh()->criticality);
    }

    public function test_equipment_import_fails_when_equipment_type_is_unknown(): void
    {
        $this->expectException(ValidationException::class);

        $this->runImport(EquipmentImporter::class, [
            [
                'area_id' => 'LOAD',
                'tag_number' => 'P-999',
                'equipment_type_id' => 'Tipe Tidak Ada',
                'status' => 'active',
                'criticality' => 'medium',
            ],
        ]);
    }

    public function test_equipment_type_import_updates_by_code(): void
    {
        $this->runImport(EquipmentTypeImporter::class, [
            ['code' => 'pump', 'name' => 'Pompa Centrifugal', 'status' => 'inactive'],
        ]);

        $this->assertSame(1, EquipmentType::where('code', 'pump')->count());

        $type = $this->pumpType->fresh();

        $this->assertSame('Pompa Centrifugal', $type->name);
        $this->assertFalse($type->status);
    }

    public function test_equipment_type_import_sets_fungsi(): void
    {
        $this->runImport(EquipmentTypeImporter::class, [
            ['code' => 'pump', 'name' => 'Pompa', 'fungsi' => 'MOS LTSA'],
        ]);

        $this->assertSame('MOS LTSA', $this->pumpType->fresh()->fungsi);
    }

    public function test_equipment_type_import_rejects_invalid_fungsi(): void
    {
        $this->expectException(ValidationException::class);

        $this->runImport(EquipmentTypeImporter::class, [
            ['code' => 'pump', 'name' => 'Pompa', 'fungsi' => 'Fungsi Tidak Ada'],
        ]);
    }

    public function test_activity_import_resolves_equipment_type_and_updates_composite_key(): void
    {
        $this->runImport(ActivityImporter::class, [
            [
                'equipment_type_id' => 'Pompa',
                'name' => 'Oil Change',
                'type' => 'Maintenance',
                'maintenance_classification' => 'Preventive',
                'interval' => 'Monthly',
                'answer_type' => 'Qualitative',
            ],
        ]);

        $activity = Activity::where('name', 'Oil Change')->first();

        $this->assertNotNull($activity);
        $this->assertSame($this->pumpType->id, $activity->equipment_type_id);
        $this->assertSame('maintenance', $activity->type);
        $this->assertSame('preventive', $activity->maintenance_classification);
        $this->assertSame('monthly', $activity->interval);
        $this->assertSame('qualitative', $activity->answer_type);

        $this->runImport(ActivityImporter::class, [
            [
                'equipment_type_id' => 'pump',
                'name' => 'Oil Change',
                'type' => 'maintenance',
                'maintenance_classification' => 'preventive',
                'interval' => 'weekly',
                'answer_type' => 'quantitative',
                'status' => 'nonaktif',
            ],
        ]);

        $this->assertSame(1, Activity::where('name', 'Oil Change')->count());

        $activity->refresh();

        $this->assertSame('weekly', $activity->interval);
        $this->assertSame('quantitative', $activity->answer_type);
        $this->assertFalse($activity->status);
    }

    public function test_manpower_import_resolves_area_and_updates_by_employee_number(): void
    {
        $housekeepingArea = HousekeepingArea::create([
            'company_id' => $this->company->id,
            'code' => 'TAMAN',
            'name' => 'Taman Kantor',
        ]);

        $this->runImport(HousekeepingManpowerImporter::class, [
            ['housekeeping_area_id' => 'Taman Kantor', 'name' => 'Budi', 'employee_number' => 'EMP-001', 'phone' => '0811', 'is_active' => 'aktif'],
            ['housekeeping_area_id' => 'TAMAN', 'name' => 'Siti', 'employee_number' => 'EMP-002', 'is_active' => 'inactive'],
        ]);

        $this->assertDatabaseHas('housekeeping_manpowers', [
            'name' => 'Budi',
            'employee_number' => 'EMP-001',
            'housekeeping_area_id' => $housekeepingArea->id,
        ]);
        $this->assertFalse((bool) HousekeepingManpower::where('employee_number', 'EMP-002')->value('is_active'));

        $this->runImport(HousekeepingManpowerImporter::class, [
            ['housekeeping_area_id' => 'Taman Kantor', 'name' => 'Budi Updated', 'employee_number' => 'EMP-001'],
        ]);

        $this->assertSame(1, HousekeepingManpower::where('employee_number', 'EMP-001')->count());
        $this->assertSame('Budi Updated', HousekeepingManpower::where('employee_number', 'EMP-001')->value('name'));
    }

    public function test_manpower_import_updates_by_name_when_employee_number_missing(): void
    {
        $housekeepingArea = HousekeepingArea::create([
            'company_id' => $this->company->id,
            'code' => 'PARKIR',
            'name' => 'Area Parkir',
        ]);

        HousekeepingManpower::create([
            'housekeeping_area_id' => $housekeepingArea->id,
            'name' => 'Andi',
            'phone' => '0811',
            'is_active' => true,
        ]);

        $this->runImport(HousekeepingManpowerImporter::class, [
            ['housekeeping_area_id' => 'Area Parkir', 'name' => 'Andi', 'phone' => '0899'],
        ]);

        $this->assertSame(1, HousekeepingManpower::where('name', 'Andi')->count());
        $this->assertSame('0899', HousekeepingManpower::where('name', 'Andi')->value('phone'));
    }

    public function test_housekeeping_area_import_auto_generates_code(): void
    {
        $this->runImport(HousekeepingAreaImporter::class, [
            ['company_id' => 'FT Tegal', 'name' => 'Taman Kantor', 'is_active' => 'aktif'],
            ['company_id' => 'FT Tegal', 'name' => 'Area Parkir', 'code' => 'parkir'],
        ]);

        $this->assertDatabaseHas('housekeeping_areas', [
            'company_id' => $this->company->id,
            'name' => 'Taman Kantor',
            'code' => 'taman-kantor',
        ]);
        $this->assertDatabaseHas('housekeeping_areas', [
            'company_id' => $this->company->id,
            'name' => 'Area Parkir',
            'code' => 'parkir',
        ]);
    }

    public function test_housekeeping_area_import_updates_existing_by_name(): void
    {
        HousekeepingArea::create([
            'company_id' => $this->company->id,
            'code' => 'taman-kantor',
            'name' => 'Taman Kantor',
        ]);

        $this->runImport(HousekeepingAreaImporter::class, [
            ['company_id' => 'FT Tegal', 'name' => 'Taman Kantor', 'description' => 'Diperbarui'],
        ]);

        $this->assertSame(1, HousekeepingArea::where('name', 'Taman Kantor')->count());
        $this->assertSame('Diperbarui', HousekeepingArea::where('name', 'Taman Kantor')->value('description'));
    }

    public function test_housekeeping_task_import_resolves_facility_by_name(): void
    {
        $area = HousekeepingArea::create([
            'company_id' => $this->company->id,
            'code' => 'taman',
            'name' => 'Taman Kantor',
        ]);
        $facility = HousekeepingFacility::create([
            'housekeeping_area_id' => $area->id,
            'name' => 'Selokan Depan',
        ]);

        $this->runImport(HousekeepingTaskImporter::class, [
            ['housekeeping_facility_id' => 'Selokan Depan', 'name' => 'Pembersihan Selokan', 'is_active' => 'aktif'],
        ]);

        $this->assertDatabaseHas('housekeeping_tasks', [
            'housekeeping_facility_id' => $facility->id,
            'name' => 'Pembersihan Selokan',
        ]);

        // Update (kunci: fasilitas + nama)
        $this->runImport(HousekeepingTaskImporter::class, [
            ['housekeeping_facility_id' => 'Selokan Depan', 'name' => 'Pembersihan Selokan', 'description' => 'Rutin'],
        ]);

        $this->assertSame(1, HousekeepingTask::where('name', 'Pembersihan Selokan')->count());
        $this->assertSame('Rutin', HousekeepingTask::where('name', 'Pembersihan Selokan')->value('description'));
    }

    public function test_hsse_equipment_type_import_creates_and_updates_by_code(): void
    {
        $this->runImport(HsseEquipmentTypeImporter::class, [
            ['code' => 'hidrant', 'name' => 'HIDRANT', 'description' => 'Bulanan', 'is_active' => '1'],
            ['code' => 'valve', 'name' => 'VALVE', 'is_active' => 'aktif'],
        ]);

        $this->assertSame(2, HsseEquipmentType::count());
        $this->assertDatabaseHas('hsse_equipment_types', [
            'code' => 'hidrant',
            'name' => 'HIDRANT',
            'description' => 'Bulanan',
        ]);

        // Import ulang memperbarui, bukan menduplikasi.
        $this->runImport(HsseEquipmentTypeImporter::class, [
            ['code' => 'hidrant', 'name' => 'HIDRANT UPDATE', 'is_active' => '0'],
        ]);

        $this->assertSame(2, HsseEquipmentType::count());
        $this->assertSame('HIDRANT UPDATE', HsseEquipmentType::where('code', 'hidrant')->value('name'));
        $this->assertFalse((bool) HsseEquipmentType::where('code', 'hidrant')->value('is_active'));
    }

    public function test_hsse_equipment_import_resolves_type_area_and_regu(): void
    {
        $reguA = Regu::create(['name' => 'Regu A']);

        $this->runImport(HsseEquipmentTypeImporter::class, [
            ['code' => 'hidrant', 'name' => 'HIDRANT'],
        ]);

        $type = HsseEquipmentType::where('code', 'hidrant')->firstOrFail();

        $this->runImport(HsseEquipmentImporter::class, [
            ['hsse_equipment_type_id' => 'hidrant', 'code' => 'No. 1', 'area_id' => 'Loading', 'regu_id' => 'Regu A', 'is_active' => '1'],
            ['hsse_equipment_type_id' => 'HIDRANT', 'code' => 'No. 2', 'area_id' => 'LOAD', 'regu_id' => 'Regu A'],
        ]);

        $this->assertSame(2, HsseEquipment::count());
        $this->assertDatabaseHas('hsse_equipment', [
            'hsse_equipment_type_id' => $type->id,
            'code' => 'No. 1',
            'area_id' => $this->area->id,
            'regu_id' => $reguA->id,
        ]);

        // Import ulang (kunci: tipe + kode) memperbarui, bukan menduplikasi.
        $this->runImport(HsseEquipmentImporter::class, [
            ['hsse_equipment_type_id' => 'hidrant', 'code' => 'No. 1', 'area_id' => 'Loading', 'regu_id' => 'Regu A', 'description' => 'Update'],
        ]);

        $this->assertSame(2, HsseEquipment::count());
        $this->assertSame('Update', HsseEquipment::where('code', 'No. 1')->value('description'));
    }

    public function test_hsse_checklist_item_import_resolves_type_and_updates_by_name(): void
    {
        $this->runImport(HsseEquipmentTypeImporter::class, [
            ['code' => 'hidrant', 'name' => 'HIDRANT'],
        ]);

        $type = HsseEquipmentType::where('code', 'hidrant')->firstOrFail();

        $this->runImport(HsseChecklistItemImporter::class, [
            [
                'hsse_equipment_type_id' => 'hidrant',
                'name' => 'KOROSI',
                'type' => 'visual_check',
                'answer_type' => 'qualitative',
                'is_active' => '1',
            ],
            [
                'hsse_equipment_type_id' => 'HIDRANT',
                'name' => 'TEKANAN',
                'type' => 'measurement',
                'answer_type' => 'Quantitative',
                'reference' => 'Standar internal',
                'optimum' => '4.5',
                'minimum' => '3.5',
                'maximum' => '5.5',
                'unit' => 'bar',
                'is_active' => 'aktif',
            ],
        ]);

        $this->assertSame(2, HsseChecklistItem::where('hsse_equipment_type_id', $type->id)->count());
        $this->assertDatabaseHas('hsse_checklist_items', [
            'hsse_equipment_type_id' => $type->id,
            'name' => 'TEKANAN',
            'type' => 'measurement',
            'answer_type' => 'quantitative',
            'unit' => 'bar',
        ]);

        // Import ulang (kunci: tipe equipment + nama) memperbarui, bukan menduplikasi.
        $this->runImport(HsseChecklistItemImporter::class, [
            [
                'hsse_equipment_type_id' => 'hidrant',
                'name' => 'KOROSI',
                'type' => 'inspection',
                'answer_type' => 'qualitative',
                'is_active' => '0',
            ],
        ]);

        $this->assertSame(2, HsseChecklistItem::where('hsse_equipment_type_id', $type->id)->count());
        $this->assertSame('inspection', HsseChecklistItem::where('name', 'KOROSI')->value('type'));
        $this->assertFalse((bool) HsseChecklistItem::where('name', 'KOROSI')->value('is_active'));
    }

    public function test_hsse_importers_have_example_columns(): void
    {
        foreach ([HsseEquipmentTypeImporter::class, HsseEquipmentImporter::class, HsseChecklistItemImporter::class] as $importer) {
            $columns = $importer::getColumns();
            $this->assertNotEmpty($columns);

            foreach ($columns as $column) {
                $this->assertNotNull(
                    $column->getExampleHeader() ?? null,
                    'Kolom '.$column->getName().' belum punya contoh untuk unduhan template.',
                );
            }
        }
    }

    public function test_importers_no_longer_use_mutate_before_create(): void
    {
        foreach ([AreaImporter::class, EquipmentImporter::class, EquipmentTypeImporter::class, ActivityImporter::class, HousekeepingManpowerImporter::class] as $importer) {
            $this->assertFalse(method_exists($importer, 'mutateBeforeCreate'));
        }
    }

    public function test_hsse_sample_csv_files_match_importer_columns(): void
    {
        $cases = [
            HsseEquipmentTypeImporter::class => storage_path('app/hsse_equipment_types_sample.csv'),
            HsseEquipmentImporter::class => storage_path('app/hsse_equipment_sample.csv'),
            HsseChecklistItemImporter::class => storage_path('app/hsse_checklist_items_sample.csv'),
        ];

        foreach ($cases as $importer => $path) {
            $this->assertFileExists($path, 'File contoh tidak ditemukan: '.$path);

            $handle = fopen($path, 'r');
            $header = fgetcsv($handle);
            fclose($handle);

            $columns = collect($importer::getColumns())->map(fn ($column) => $column->getName())->all();

            foreach ($columns as $column) {
                $this->assertContains($column, $header, 'Kolom '.$column.' tidak ada di '.basename($path));
            }
        }
    }
}
