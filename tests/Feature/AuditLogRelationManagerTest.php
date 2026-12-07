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

    public function test_history_table_shows_before_after_and_ip_without_detail_action(): void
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
            ->assertTableColumnExists('old_values')
            ->assertTableColumnExists('new_values')
            ->assertTableColumnExists('ip_address')
            ->assertTableColumnStateSet('old_values', ['P-101'], record: $log)
            ->assertTableColumnStateSet('new_values', ['P-202'], record: $log)
            ->assertTableActionDoesNotExist('detail', record: $log);
    }
}
