<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Area $area;

    protected EquipmentType $type;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $company = Company::create(['code' => 'CO', 'name' => 'Demo']);
        $this->area = Area::create(['company_id' => $company->id, 'code' => 'AR', 'name' => 'Area']);
        $this->type = EquipmentType::create(['code' => 'pump', 'name' => 'Pompa']);
    }

    protected function makeEquipment(array $attributes = []): Equipment
    {
        return Equipment::create(array_merge([
            'area_id' => $this->area->id,
            'equipment_type_id' => $this->type->id,
            'tag_number' => 'P-101',
        ], $attributes));
    }

    public function test_create_is_logged_with_actor_and_values(): void
    {
        $equipment = $this->makeEquipment();

        $log = $equipment->auditLogs()->first();

        $this->assertNotNull($log);
        $this->assertSame('created', $log->event);
        $this->assertSame($this->user->id, $log->user_id);
        $this->assertSame($this->user->name, $log->user_name);
        $this->assertContains('tag_number', $log->changed_fields);
        $this->assertSame('P-101', $log->new_values['tag_number']);
    }

    public function test_update_is_logged_with_diff(): void
    {
        $equipment = $this->makeEquipment();
        $equipment->update(['tag_number' => 'P-202']);

        $log = $equipment->auditLogs()->first();

        $this->assertSame('updated', $log->event);
        $this->assertContains('tag_number', $log->changed_fields);
        $this->assertSame('P-101', $log->old_values['tag_number']);
        $this->assertSame('P-202', $log->new_values['tag_number']);
    }

    public function test_save_without_changes_does_not_create_log(): void
    {
        $equipment = $this->makeEquipment();
        $before = $equipment->auditLogs()->count();

        $equipment->save();

        $this->assertSame($before, $equipment->auditLogs()->count());
    }

    public function test_soft_delete_restore_and_force_delete_are_logged(): void
    {
        $equipment = $this->makeEquipment();

        $equipment->delete();
        $this->assertSame('deleted', $equipment->auditLogs()->first()->event);

        $equipment->restore();
        $this->assertSame('restored', $equipment->auditLogs()->first()->event);

        $equipment->forceDelete();
        $this->assertSame('force_deleted', $equipment->auditLogs()->first()->event);
    }

    public function test_log_is_scoped_to_record(): void
    {
        $first = $this->makeEquipment(['tag_number' => 'P-1']);
        $second = $this->makeEquipment(['tag_number' => 'P-2']);

        $this->assertSame(1, $first->auditLogs()->count());
        $this->assertSame(1, $second->auditLogs()->count());
        $this->assertSame(2, AuditLog::query()->where('event', 'created')->count());
    }
}
