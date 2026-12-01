<?php

namespace Tests\Feature;

use App\Filament\Resources\EquipmentTypes\Pages\ListEquipmentTypes;
use App\Filament\Resources\EquipmentTypes\RelationManagers\EquipmentRelationManager;
use App\Models\Area;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EquipmentTypeEquipmentModalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn () => true);
        Role::findOrCreate('super_admin', 'web');

        $user = User::factory()->create(['status' => true]);
        $user->assignRole('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($user);
    }

    public function test_relation_manager_lists_only_equipment_of_the_type(): void
    {
        $company = Company::create(['code' => 'CO', 'name' => 'Demo Company']);
        $area = Area::create(['company_id' => $company->id, 'code' => 'AR', 'name' => 'Demo Area']);

        $type = EquipmentType::create(['code' => 'MOV', 'name' => 'MOV']);
        $otherType = EquipmentType::create(['code' => 'PMP', 'name' => 'PMP']);

        $equipment = Equipment::create([
            'area_id' => $area->id,
            'equipment_type_id' => $type->id,
            'tag_number' => 'MOV-TGL-502B',
        ]);

        $otherEquipment = Equipment::create([
            'area_id' => $area->id,
            'equipment_type_id' => $otherType->id,
            'tag_number' => 'PMP-TGL-001A',
        ]);

        Livewire::test(EquipmentRelationManager::class, [
            'ownerRecord' => $type,
            'pageClass' => ListEquipmentTypes::class,
        ])
            ->assertOk()
            ->assertCanSeeTableRecords([$equipment])
            ->assertCanNotSeeTableRecords([$otherEquipment]);
    }

    public function test_equipment_type_table_exposes_the_modal_action(): void
    {
        $type = EquipmentType::create(['code' => 'MOV', 'name' => 'MOV']);

        Livewire::test(ListEquipmentTypes::class)
            ->assertOk()
            ->assertTableActionVisible('equipment-relation-manager', $type);
    }
}
