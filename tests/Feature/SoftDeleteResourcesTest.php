<?php

namespace Tests\Feature;

use App\Filament\Resources\EquipmentTypes\EquipmentTypeResource;
use App\Filament\Support\SoftDeleteActions;
use App\Models\EquipmentType;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SoftDeleteResourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_record_is_soft_deleted_and_reachable_through_route_binding(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $type = EquipmentType::create(['code' => 'pompa', 'name' => 'Pompa']);

        $type->delete();

        $this->assertSoftDeleted('equipment_types', ['id' => $type->id]);

        // Edit page bisa membuka record yang sudah di-soft-delete.
        $this->assertNotNull(
            EquipmentTypeResource::getRecordRouteBindingEloquentQuery()->whereKey($type->id)->first()
        );

        $type->restore();
        $this->assertNotSoftDeleted('equipment_types', ['id' => $type->id]);

        $type->forceDelete();
        $this->assertDatabaseMissing('equipment_types', ['id' => $type->id]);
    }

    public function test_restore_and_force_delete_are_reserved_for_super_admin(): void
    {
        Role::findOrCreate('super_admin', 'web');

        $superAdmin = User::factory()->create(['status' => true]);
        $superAdmin->assignRole('super_admin');

        $regular = User::factory()->create(['status' => true]);

        $this->actingAs($superAdmin);
        $this->assertTrue(SoftDeleteActions::isSuperAdmin());

        $this->actingAs($regular);
        $this->assertFalse(SoftDeleteActions::isSuperAdmin());
    }
}
