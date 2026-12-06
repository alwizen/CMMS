<?php

namespace Tests\Feature;

use App\Filament\Resources\HsseEquipments\HsseEquipmentResource;
use App\Filament\Resources\HsseEquipments\Pages\ListHsseEquipments;
use App\Models\Area;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\HsseEquipment;
use App\Models\HsseEquipmentType;
use App\Models\User;
use App\Support\HsseMaintenanceEquipmentImporter;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HsseEquipmentImportFromMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected Area $area;

    protected EquipmentType $mosType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'code' => 'FT-TGL',
            'name' => 'FT Tegal',
        ]);

        $this->area = Area::create([
            'company_id' => $this->company->id,
            'code' => 'LOAD',
            'name' => 'Loading',
        ]);

        $this->mosType = EquipmentType::create([
            'code' => 'PUMP',
            'name' => 'Pump',
            'fungsi' => 'MOS LTSA',
            'description' => 'Pompa distribusi',
            'status' => true,
        ]);
    }

    private function makeEquipment(string $tagNumber, string $status = 'active'): Equipment
    {
        return Equipment::create([
            'area_id' => $this->area->id,
            'tag_number' => $tagNumber,
            'description' => 'Desc '.$tagNumber,
            'equipment_type_id' => $this->mosType->id,
            'status' => $status,
            'criticality' => 'medium',
        ]);
    }

    public function test_imports_selected_equipment_type_and_equipment_into_hsse(): void
    {
        $pump1 = $this->makeEquipment('P-101');
        $pump2 = $this->makeEquipment('P-102', 'inactive');
        $this->makeEquipment('P-103');

        $result = app(HsseMaintenanceEquipmentImporter::class)->import($this->mosType, [$pump1->id, $pump2->id]);

        $this->assertSame(2, $result['created']);
        $this->assertSame(0, $result['updated']);

        $hsseType = HsseEquipmentType::where('code', 'PUMP')->firstOrFail();
        $this->assertSame('Pump', $hsseType->name);
        $this->assertSame('Pompa distribusi', $hsseType->description);
        $this->assertTrue($hsseType->is_active);

        $this->assertDatabaseHas('hsse_equipment', [
            'hsse_equipment_type_id' => $hsseType->id,
            'code' => 'P-101',
            'area_id' => $this->area->id,
            'description' => 'Desc P-101',
            'is_active' => true,
            'regu_id' => null,
        ]);

        $this->assertFalse((bool) HsseEquipment::where('code', 'P-102')->value('is_active'));
        $this->assertDatabaseMissing('hsse_equipment', ['code' => 'P-103']);
    }

    public function test_reimport_updates_without_duplicating(): void
    {
        $pump1 = $this->makeEquipment('P-101');

        $importer = app(HsseMaintenanceEquipmentImporter::class);

        $importer->import($this->mosType, [$pump1->id]);

        $pump1->update(['description' => 'Updated desc', 'status' => 'inactive']);
        $this->mosType->update(['name' => 'Pump Updated', 'status' => false]);

        $result = $importer->import($this->mosType->fresh(), [$pump1->id]);

        $this->assertSame(0, $result['created']);
        $this->assertSame(1, $result['updated']);
        $this->assertSame(1, HsseEquipmentType::count());
        $this->assertSame(1, HsseEquipment::count());

        $this->assertSame('Pump Updated', HsseEquipmentType::where('code', 'PUMP')->value('name'));
        $this->assertFalse((bool) HsseEquipmentType::where('code', 'PUMP')->value('is_active'));
        $this->assertSame('Updated desc', HsseEquipment::where('code', 'P-101')->value('description'));
        $this->assertFalse((bool) HsseEquipment::where('code', 'P-101')->value('is_active'));
    }

    public function test_import_action_is_available_on_list_page(): void
    {
        Gate::before(fn () => true);
        Role::findOrCreate('super_admin', 'web');

        $user = User::factory()->create(['status' => true]);
        $user->assignRole('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($user);

        Livewire::test(ListHsseEquipments::class)
            ->assertOk()
            ->assertActionVisible('importFromMaintenance');
    }

    public function test_hsse_equipment_resource_uses_a_clean_url(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertStringEndsWith('/admin/hsse-equipments', HsseEquipmentResource::getUrl());
    }
}
