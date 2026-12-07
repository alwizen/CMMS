<?php

namespace Tests\Feature;

use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Models\Area;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuditLogResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_resource_is_registered_as_global_activity_log(): void
    {
        $this->assertTrue(AuditLogResource::shouldRegisterNavigation());
        $this->assertSame('Master Data', AuditLogResource::getNavigationGroup());
        $this->assertSame('Aktivitas Perubahan', AuditLogResource::getNavigationLabel());
        $this->assertSame('/admin/audit-logs', parse_url(AuditLogResource::getUrl('index'), PHP_URL_PATH));
    }

    public function test_index_page_renders_for_super_admin(): void
    {
        config(['app.env' => 'local']);

        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

        $company = Company::create(['code' => 'CO', 'name' => 'Demo']);
        $area = Area::create(['company_id' => $company->id, 'code' => 'AR', 'name' => 'Area']);
        $type = EquipmentType::create(['code' => 'pump', 'name' => 'Pompa']);

        $equipment = Equipment::create([
            'area_id' => $area->id,
            'equipment_type_id' => $type->id,
            'tag_number' => 'P-101',
        ]);

        $equipment->update(['tag_number' => 'P-202']);

        $this->actingAs($admin)->get('/admin/audit-logs')->assertSuccessful();
    }

    public function test_non_super_admin_cannot_view_resource(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->assertFalse(AuditLogResource::canViewAny());
    }
}
