<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\User;
use App\Models\WorkOrder;
use App\Notifications\OverdueWorkOrderNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OverdueWorkOrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected Equipment $equipment;

    protected User $coordinator;

    protected User $supervisor;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-06 08:00:00'));

        Role::findOrCreate('spv_mos', 'web');

        $this->coordinator = User::factory()->create([
            'status' => true,
            'fungsi' => 'MOS LTSA',
        ]);

        $this->supervisor = User::factory()->create(['status' => true]);
        $this->supervisor->assignRole('spv_mos');

        $company = Company::create(['code' => 'CO', 'name' => 'Demo']);
        $area = Area::create(['company_id' => $company->id, 'code' => 'AR', 'name' => 'Area']);
        $type = EquipmentType::create(['code' => 'pump', 'name' => 'Pompa']);

        $this->equipment = Equipment::create([
            'area_id' => $area->id,
            'equipment_type_id' => $type->id,
            'tag_number' => 'P-101',
        ]);
    }

    protected function makeWorkOrder(array $attributes = []): WorkOrder
    {
        return WorkOrder::create(array_merge([
            'equipment_id' => $this->equipment->id,
            'issued_by' => $this->coordinator->id,
            'technician_coordinator_id' => $this->coordinator->id,
            'fungsi' => 'MOS LTSA',
            'classification' => 'Preventive',
            'start_at' => now()->subDays(3),
            'expired_at' => now()->subDay(),
            'status' => WorkOrder::STATUSES['Pending'],
        ], $attributes));
    }

    public function test_overdue_reminder_sent_to_coordinator_not_supervisor(): void
    {
        Notification::fake();

        $workOrder = $this->makeWorkOrder();

        $this->artisan('work-orders:notify-overdue')->assertSuccessful();

        Notification::assertSentTo($this->coordinator, OverdueWorkOrderNotification::class);
        Notification::assertNotSentTo($this->supervisor, OverdueWorkOrderNotification::class);
        $this->assertNotNull($workOrder->fresh()->overdue_notified_at);
    }

    public function test_escalation_adds_supervisor_after_threshold(): void
    {
        Notification::fake();

        $this->makeWorkOrder(['expired_at' => now()->subDays(4)]);

        $this->artisan('work-orders:notify-overdue')->assertSuccessful();

        Notification::assertSentTo($this->coordinator, OverdueWorkOrderNotification::class);
        Notification::assertSentTo($this->supervisor, OverdueWorkOrderNotification::class);
    }

    public function test_second_run_does_not_duplicate_notification(): void
    {
        Notification::fake();

        $this->makeWorkOrder();

        $this->artisan('work-orders:notify-overdue')->assertSuccessful();
        $this->artisan('work-orders:notify-overdue')->assertSuccessful();

        Notification::assertSentToTimes($this->coordinator, OverdueWorkOrderNotification::class, 1);
    }

    public function test_closed_or_not_expired_work_orders_are_skipped(): void
    {
        Notification::fake();

        $this->makeWorkOrder(['status' => WorkOrder::STATUSES['Completed']]);
        $this->makeWorkOrder(['expired_at' => now()->addDay()]);

        $this->artisan('work-orders:notify-overdue')->assertSuccessful();

        Notification::assertNotSentTo($this->coordinator, OverdueWorkOrderNotification::class);
    }

    public function test_dry_run_does_not_send_or_touch_record(): void
    {
        Notification::fake();

        $workOrder = $this->makeWorkOrder();

        $this->artisan('work-orders:notify-overdue', ['--dry-run' => true])->assertSuccessful();

        Notification::assertNotSentTo($this->coordinator, OverdueWorkOrderNotification::class);
        $this->assertNull($workOrder->fresh()->overdue_notified_at);
    }
}
