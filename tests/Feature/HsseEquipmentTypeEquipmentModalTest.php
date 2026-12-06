<?php

namespace Tests\Feature;

use App\Filament\Resources\HsseEquipmentTypes\Pages\ListHsseEquipmentTypes;
use App\Filament\Resources\HsseEquipmentTypes\RelationManagers\HsseEquipmentRelationManager;
use App\Models\HsseEquipment;
use App\Models\HsseEquipmentType;
use App\Models\Regu;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HsseEquipmentTypeEquipmentModalTest extends TestCase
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
        $type = HsseEquipmentType::create(['code' => 'hidrant', 'name' => 'HIDRANT']);
        $otherType = HsseEquipmentType::create(['code' => 'valve', 'name' => 'VALVE']);

        $equipment = HsseEquipment::create([
            'hsse_equipment_type_id' => $type->id,
            'code' => 'No. 1',
        ]);

        $otherEquipment = HsseEquipment::create([
            'hsse_equipment_type_id' => $otherType->id,
            'code' => 'No. 2',
        ]);

        Livewire::test(HsseEquipmentRelationManager::class, [
            'ownerRecord' => $type,
            'pageClass' => ListHsseEquipmentTypes::class,
        ])
            ->assertOk()
            ->assertCanSeeTableRecords([$equipment])
            ->assertCanNotSeeTableRecords([$otherEquipment]);
    }

    public function test_hsse_equipment_type_table_exposes_the_modal_action(): void
    {
        $type = HsseEquipmentType::create(['code' => 'hidrant', 'name' => 'HIDRANT']);

        Livewire::test(ListHsseEquipmentTypes::class)
            ->assertOk()
            ->assertTableActionVisible('equipment-relation-manager', $type);
    }

    public function test_set_regu_select_column_updates_equipment_in_the_modal(): void
    {
        $type = HsseEquipmentType::create(['code' => 'hidrant', 'name' => 'HIDRANT']);
        $regu = Regu::create(['name' => 'Regu A', 'is_active' => true]);

        $equipment = HsseEquipment::create([
            'hsse_equipment_type_id' => $type->id,
            'code' => 'No. 1',
        ]);

        Livewire::test(HsseEquipmentRelationManager::class, [
            'ownerRecord' => $type,
            'pageClass' => ListHsseEquipmentTypes::class,
        ])
            ->call('updateTableColumnState', 'regu_id', (string) $equipment->getKey(), $regu->id);

        $this->assertSame($regu->id, $equipment->fresh()->regu_id);
    }
}
