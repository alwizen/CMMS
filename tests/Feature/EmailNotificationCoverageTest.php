<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Area;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\HousekeepingArea;
use App\Models\HousekeepingFacility;
use App\Models\HousekeepingPlan;
use App\Models\HousekeepingRequest;
use App\Models\HousekeepingTask;
use App\Models\HsseChecklistItem;
use App\Models\HsseEquipment;
use App\Models\HsseEquipmentType;
use App\Models\MaintenanceRequest;
use App\Models\Regu;
use App\Models\Setting;
use App\Models\User;
use App\Models\WorkOrder;
use App\Notifications\EquipmentDowntimeNotification;
use App\Notifications\HousekeepingPlanAssignedNotification;
use App\Notifications\HsseMonthlyInspectionCreatedNotification;
use App\Notifications\WorkOrderBatchCreatedNotification;
use App\Notifications\WorkOrderCreatedNotification;
use App\Support\HousekeepingPlanGenerator;
use App\Support\HsseMonthlyInspectionGenerator;
use App\Support\WorkOrderSettings;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmailNotificationCoverageTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_new_work_order_notifies_active_users_of_its_fungsi(): void
    {
        Notification::fake();
        Setting::flushCache();

        $company = Company::create(['code' => 'CO', 'name' => 'Demo Company']);
        $area = Area::create(['company_id' => $company->id, 'code' => 'AR', 'name' => 'Demo Area']);
        $type = EquipmentType::create(['code' => 'MOV', 'name' => 'MOV', 'fungsi' => 'MOS LTSA']);
        $equipment = Equipment::create([
            'area_id' => $area->id,
            'equipment_type_id' => $type->id,
            'tag_number' => 'MOV-1',
        ]);

        $petugas = User::factory()->create(['status' => true, 'fungsi' => 'MOS LTSA']);
        $lainFungsi = User::factory()->create(['status' => true, 'fungsi' => 'MOS PM REBORN']);
        $nonaktif = User::factory()->create(['status' => false, 'fungsi' => 'MOS LTSA']);

        WorkOrder::create([
            'equipment_id' => $equipment->id,
            'issued_by' => $petugas->id,
            'fungsi' => 'MOS LTSA',
            'classification' => 'Preventive',
            'start_at' => now(),
            'status' => WorkOrder::STATUSES['Pending'],
        ]);

        Notification::assertSentTo($petugas, WorkOrderCreatedNotification::class);
        Notification::assertNotSentTo($lainFungsi, WorkOrderCreatedNotification::class);
        Notification::assertNotSentTo($nonaktif, WorkOrderCreatedNotification::class);
    }

    public function test_scheduled_generation_sends_one_batch_summary_not_per_work_order(): void
    {
        Notification::fake();
        Setting::flushCache();
        Carbon::setTestNow(Carbon::parse('2026-11-16 08:00:00'));

        Role::findOrCreate('mos', 'web');

        $petugas = User::factory()->create(['status' => true, 'fungsi' => 'MOS LTSA']);

        $company = Company::create(['code' => 'CO', 'name' => 'Demo Company']);
        $area = Area::create(['company_id' => $company->id, 'code' => 'AR', 'name' => 'Demo Area']);
        $type = EquipmentType::create(['code' => 'pump', 'name' => 'Pump', 'fungsi' => 'MOS LTSA', 'status' => true]);
        $equipment = Equipment::create([
            'area_id' => $area->id,
            'equipment_type_id' => $type->id,
            'tag_number' => 'P-101',
        ]);

        Activity::create([
            'equipment_type_id' => $type->id,
            'name' => 'Cek Harian',
            'type' => 'maintenance',
            'maintenance_classification' => 'preventive',
            'interval' => 'daily',
            'answer_type' => 'qualitative',
            'status' => true,
        ]);

        Setting::setMany([
            WorkOrderSettings::AUTO_GENERATE => true,
            WorkOrderSettings::LEAD_DAYS => 0,
            WorkOrderSettings::BACKFILL_DAYS => 0,
            WorkOrderSettings::START_TIME => '08:00',
            WorkOrderSettings::SKIP_WEEKEND => false,
        ]);

        $this->artisan('work-orders:generate-scheduled')->assertSuccessful();

        $this->assertGreaterThan(0, WorkOrder::count());
        Notification::assertSentTo($petugas, WorkOrderBatchCreatedNotification::class);
        Notification::assertNotSentTo($petugas, WorkOrderCreatedNotification::class);
    }

    public function test_housekeeping_plan_notifies_assigned_patra_jasa(): void
    {
        Notification::fake();

        $company = Company::create(['code' => 'HK', 'name' => 'HK Co']);
        $area = HousekeepingArea::create([
            'company_id' => $company->id,
            'code' => 'taman',
            'name' => 'Taman Kantor',
            'is_active' => true,
        ]);
        $facility = HousekeepingFacility::create([
            'housekeeping_area_id' => $area->id,
            'code' => 'gazebo',
            'name' => 'Gazebo',
            'is_active' => true,
        ]);
        HousekeepingTask::create([
            'housekeeping_facility_id' => $facility->id,
            'name' => 'Sapu Daun',
            'is_active' => true,
        ]);

        $petugas = User::factory()->create(['status' => true]);
        $bukanPetugas = User::factory()->create(['status' => true]);

        $request = HousekeepingRequest::create([
            'housekeeping_area_id' => $area->id,
            'request_date' => today()->toDateString(),
            'description' => 'Area perlu dibersihkan',
            'status' => HousekeepingRequest::STATUSES['Open'],
        ]);

        app(HousekeepingPlanGenerator::class)->generateFromRequest(
            request: $request,
            userIds: [$petugas->id],
        );

        $this->assertSame(1, HousekeepingPlan::count());
        Notification::assertSentTo($petugas, HousekeepingPlanAssignedNotification::class);
        Notification::assertNotSentTo($bukanPetugas, HousekeepingPlanAssignedNotification::class);
    }

    public function test_generated_plan_notifies_area_supervisor_and_assigns_them(): void
    {
        Notification::fake();
        Role::findOrCreate('patra-jasa', 'web');

        $company = Company::create(['code' => 'HK', 'name' => 'HK Co']);

        $pj = User::factory()->create(['status' => true]);
        $pj->assignRole('patra-jasa');

        $bukanPj = User::factory()->create(['status' => true]);

        $area = HousekeepingArea::create([
            'company_id' => $company->id,
            'supervisor_id' => $pj->id,
            'code' => 'taman',
            'name' => 'Taman Kantor',
            'is_active' => true,
        ]);
        $facility = HousekeepingFacility::create([
            'housekeeping_area_id' => $area->id,
            'code' => 'gazebo',
            'name' => 'Gazebo',
            'is_active' => true,
        ]);
        HousekeepingTask::create([
            'housekeeping_facility_id' => $facility->id,
            'name' => 'Sapu Daun',
            'is_active' => true,
        ]);

        $result = app(HousekeepingPlanGenerator::class)->generate(
            areaIds: [$area->id],
            planDate: today()->toDateString(),
        );

        $this->assertSame(1, $result['created']);

        $plan = $result['plans'][0];

        $this->assertTrue($plan->users()->whereKey($pj->id)->exists());
        Notification::assertSentTo($pj, HousekeepingPlanAssignedNotification::class);
        Notification::assertNotSentTo($bukanPj, HousekeepingPlanAssignedNotification::class);
    }

    public function test_downtime_approval_notifies_all_users_except_patra_jasa(): void
    {
        Notification::fake();
        Role::findOrCreate('patra-jasa', 'web');

        $company = Company::create(['code' => 'CO', 'name' => 'Demo Company']);
        $area = Area::create(['company_id' => $company->id, 'code' => 'AR', 'name' => 'Demo Area']);
        $type = EquipmentType::create(['code' => 'pump', 'name' => 'Pompa']);
        $equipment = Equipment::create([
            'area_id' => $area->id,
            'equipment_type_id' => $type->id,
            'tag_number' => 'P-101',
        ]);

        $reporter = User::factory()->create(['status' => true]);
        $other = User::factory()->create(['status' => true]);
        $patraJasa = User::factory()->create(['status' => true]);
        $patraJasa->assignRole('patra-jasa');

        $request = MaintenanceRequest::create([
            'equipment_id' => $equipment->id,
            'reported_by' => $reporter->id,
            'operation_status' => 'Running',
            'description' => 'Pompa perlu perbaikan',
            'damage_date' => today()->toDateString(),
            'status' => MaintenanceRequest::STATUSES['Open'],
        ]);

        $request->update([
            'status' => MaintenanceRequest::STATUSES['Approved'],
            'approved_by' => $reporter->id,
            'approved_at' => now(),
            'downtime_allowed' => true,
            'downtime_estimated_minutes' => 120,
        ]);

        foreach ([$reporter, $other] as $recipient) {
            Notification::assertSentTo($recipient, EquipmentDowntimeNotification::class);
        }

        Notification::assertNotSentTo($patraJasa, EquipmentDowntimeNotification::class);
    }

    public function test_hsse_monthly_generation_notifies_hsse_team(): void
    {
        Notification::fake();
        Setting::flushCache();

        foreach (['super_admin', 'hsse'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $regu = Regu::create(['name' => 'Regu A']);
        $company = Company::create(['code' => 'CO', 'name' => 'Demo']);
        $area = Area::create(['company_id' => $company->id, 'code' => 'AR', 'name' => 'Area']);

        $type = HsseEquipmentType::create([
            'code' => 'hidrant',
            'name' => 'HIDRANT',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        HsseChecklistItem::create([
            'hsse_equipment_type_id' => $type->id,
            'name' => 'KOROSI',
            'sort_order' => 0,
            'is_active' => true,
        ]);
        HsseEquipment::create([
            'hsse_equipment_type_id' => $type->id,
            'area_id' => $area->id,
            'regu_id' => $regu->id,
            'code' => 'No. 1',
            'is_active' => true,
        ]);

        $petugasHsse = User::factory()->create(['status' => true]);
        $petugasHsse->assignRole('hsse');

        app(HsseMonthlyInspectionGenerator::class)->generate(now()->format('Y-m'));

        Notification::assertSentTo($petugasHsse, HsseMonthlyInspectionCreatedNotification::class);
    }
}
