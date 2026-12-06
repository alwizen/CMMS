<?php

namespace Tests\Feature;

use App\Filament\Resources\Equipment\Pages\ViewEquipment;
use App\Filament\Resources\RelationManagers\ActivityHistoryRelationManager;
use App\Models\Area;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class AuditLogRelationManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_modal_shows_diff_on_filament_table(): void
    {
        Gate::before(fn () => true);

        $this->actingAs(User::factory()->create());

        $company = Company::create(['code' => 'CO', 'name' => 'Demo']);
        $area = Area::create(['company_id' => $company->id, 'code' => 'AR', 'name' => 'Area']);
        $type = EquipmentType::create(['code' => 'pump', 'name' => 'Pompa']);

        $equipment = Equipment::create([
            'area_id' => $area->id,
            'equipment_type_id' => $type->id,
            'tag_number' => 'P-101',
        ]);

        $equipment->update(['tag_number' => 'P-202']);

        $log = $equipment->auditLogs()->first();

        Livewire::test(ActivityHistoryRelationManager::class, [
            'ownerRecord' => $equipment,
            'pageClass' => ViewEquipment::class,
        ])
            ->assertOk()
            ->mountTableAction('detail', $log)
            ->assertMountedActionModalSee('Detail Perubahan')
            ->assertMountedActionModalSee('fi-ta-table')
            ->assertMountedActionModalSee('Sebelum')
            ->assertMountedActionModalSee('Sesudah')
            ->assertMountedActionModalSee('P-101')
            ->assertMountedActionModalSee('P-202');
    }
}
