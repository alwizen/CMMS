<?php

namespace Tests\Feature;

use App\Filament\Resources\HsseEquipmentTypes\Pages\EditHsseEquipmentType;
use App\Filament\Resources\HsseEquipmentTypes\RelationManagers\ChecklistItemsRelationManager;
use App\Models\HsseEquipmentType;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HsseChecklistRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_checklist_relation_manager_visible_on_edit_page(): void
    {
        Gate::before(fn () => true);
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create(['status' => true]);
        $user->assignRole('super_admin');

        $type = HsseEquipmentType::create([
            'code' => 'smoke-detector',
            'name' => 'SMOKE DETECTOR',
            'sort_order' => 4,
            'is_active' => true,
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($user);

        Livewire::test(EditHsseEquipmentType::class, ['record' => $type->getKey()])
            ->assertOk()
            ->assertSeeLivewire(ChecklistItemsRelationManager::class)
            ->assertSee('Item Checklist');
    }

    public function test_checklist_relation_manager_exposes_crud_actions(): void
    {
        Gate::before(fn () => true);
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create(['status' => true]);
        $user->assignRole('super_admin');

        $type = HsseEquipmentType::create([
            'code' => 'hidrant',
            'name' => 'HIDRANT',
            'is_active' => true,
        ]);

        $item = $type->checklistItems()->create([
            'name' => 'KOROSI',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($user);

        Livewire::test(ChecklistItemsRelationManager::class, [
            'ownerRecord' => $type,
            'pageClass' => EditHsseEquipmentType::class,
        ])
            ->assertOk()
            ->assertTableHeaderActionsExistInOrder(['create'])
            ->assertTableActionVisible('edit', $item)
            ->assertTableActionVisible('delete', $item)
            ->callTableAction('create', data: [
                'name' => 'CAT',
                'is_active' => true,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('hsse_checklist_items', [
            'hsse_equipment_type_id' => $type->id,
            'name' => 'CAT',
        ]);
    }
}
