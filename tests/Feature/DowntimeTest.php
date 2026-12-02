<?php

namespace Tests\Feature;

use App\Filament\Pages\DowntimeReport;
use App\Filament\Widgets\StatsOverviewWidget;
use App\Models\Area;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceRequest;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\Downtime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class DowntimeTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Equipment $equipment;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
        Gate::before(fn (): bool => true);

        $this->user = User::factory()->create();

        $company = Company::create(['code' => 'CO', 'name' => 'Demo Company']);
        $area = Area::create(['company_id' => $company->id, 'code' => 'AR', 'name' => 'Demo Area']);
        $type = EquipmentType::create(['code' => 'pompa', 'name' => 'Pompa']);

        $this->equipment = Equipment::create([
            'area_id' => $area->id,
            'equipment_type_id' => $type->id,
            'tag_number' => 'P-101',
        ]);
    }

    protected function makeRequest(array $attributes = []): MaintenanceRequest
    {
        return MaintenanceRequest::create(array_merge([
            'equipment_id' => $this->equipment->id,
            'reported_by' => $this->user->id,
            'operation_status' => 'Faulty',
            'description' => 'Pompa berhenti beroperasi',
            'damage_date' => today()->subDay()->toDateString(),
            'damage_time' => '08:00:00',
            'status' => MaintenanceRequest::STATUSES['In Progress'],
            'downtime_allowed' => true,
            'downtime_estimated_minutes' => 120,
            'approved_by' => $this->user->id,
            'approved_at' => today()->subDay()->setTime(8, 0),
        ], $attributes));
    }

    protected function makeWorkOrder(MaintenanceRequest $request, array $attributes = []): WorkOrder
    {
        return WorkOrder::create(array_merge([
            'equipment_id' => $this->equipment->id,
            'maintenance_request_id' => $request->id,
            'issued_by' => $this->user->id,
            'classification' => 'Corrective',
            'start_at' => today()->setTime(9, 0),
            'finish_at' => today()->setTime(10, 0),
            'status' => WorkOrder::STATUSES['Completed'],
        ], $attributes));
    }

    public function test_request_downtime_is_calculated_from_approval_to_work_order_finish(): void
    {
        $request = $this->makeRequest();
        $this->makeWorkOrder($request);

        $request->refresh()->load('workOrders');

        $this->assertTrue($request->isUnplannedDowntime());
        $this->assertSame(today()->subDay()->setTime(8, 0)->toDateTimeString(), $request->downtimeStart()->toDateTimeString());
        $this->assertSame(26 * 60, $request->downtimeMinutes());
        $this->assertFalse($request->downtimeOngoing());
    }

    public function test_operation_status_does_not_affect_downtime(): void
    {
        foreach (['Running', 'Stopped', 'Standby', 'Faulty'] as $operationStatus) {
            $request = $this->makeRequest(['operation_status' => $operationStatus]);
            $this->makeWorkOrder($request);

            $request->refresh()->load('workOrders');

            $this->assertTrue($request->isUnplannedDowntime());
            $this->assertSame(26 * 60, $request->downtimeMinutes());
        }
    }

    public function test_request_without_downtime_approval_has_no_downtime(): void
    {
        $request = $this->makeRequest(['downtime_allowed' => false, 'downtime_estimated_minutes' => null]);
        $this->makeWorkOrder($request);

        $request->refresh()->load('workOrders');

        $this->assertFalse($request->isUnplannedDowntime());
        $this->assertNull($request->downtimeStart());
        $this->assertNull($request->downtimeEnd());
        $this->assertNull($request->downtimeMinutes());
    }

    public function test_rejected_request_has_no_downtime(): void
    {
        $request = $this->makeRequest(['status' => MaintenanceRequest::STATUSES['Rejected']]);

        $request->refresh()->load('workOrders');

        $this->assertFalse($request->isUnplannedDowntime());
        $this->assertNull($request->downtimeMinutes());
    }

    public function test_ongoing_request_uses_current_time_as_downtime_end(): void
    {
        $request = $this->makeRequest(['status' => MaintenanceRequest::STATUSES['Approved']]);

        $request->refresh()->load('workOrders');

        $this->assertTrue($request->downtimeOngoing());
        $this->assertNotNull($request->downtimeEnd());
        $this->assertGreaterThan(0, $request->downtimeMinutes());
    }

    public function test_downtime_page_only_lists_requests_with_downtime_allowed(): void
    {
        $withDowntime = $this->makeRequest(['description' => 'Pompa downtime']);
        $this->makeWorkOrder($withDowntime);

        $withoutDowntime = $this->makeRequest([
            'description' => 'Pompa tanpa downtime',
            'downtime_allowed' => false,
            'downtime_estimated_minutes' => null,
        ]);
        $this->makeWorkOrder($withoutDowntime);

        $this->actingAs($this->user);

        Livewire::test(DowntimeReport::class)
            ->assertOk()
            ->assertSee('Pompa downtime')
            ->assertDontSee('Pompa tanpa downtime');
    }

    public function test_maintenance_history_downtime_follows_request_approval(): void
    {
        $request = $this->makeRequest();
        $workOrder = $this->makeWorkOrder($request);

        $history = MaintenanceHistory::create([
            'equipment_id' => $this->equipment->id,
            'work_order_id' => $workOrder->id,
            'work_order_number' => $workOrder->work_order_number,
            'classification' => 'Corrective',
            'description' => 'Perbaikan pompa',
            'maintenance_date' => today()->setTime(10, 0),
            'performed_by' => $this->user->id,
            'status' => 'Completed',
        ]);

        $history->load('workOrder.maintenanceRequest');

        $this->assertSame(26 * 60, $history->downtimeMinutes());
        $this->assertSame('26 jam', Downtime::formatMinutes($history->downtimeMinutes()));

        $noDowntimeRequest = $this->makeRequest([
            'downtime_allowed' => false,
            'downtime_estimated_minutes' => null,
        ]);
        $noDowntimeWorkOrder = $this->makeWorkOrder($noDowntimeRequest);

        $noDowntimeHistory = MaintenanceHistory::create([
            'equipment_id' => $this->equipment->id,
            'work_order_id' => $noDowntimeWorkOrder->id,
            'work_order_number' => $noDowntimeWorkOrder->work_order_number,
            'classification' => 'Corrective',
            'description' => 'Perbaikan tanpa downtime',
            'maintenance_date' => today()->setTime(10, 0),
            'performed_by' => $this->user->id,
            'status' => 'Completed',
        ]);

        $noDowntimeHistory->load('workOrder.maintenanceRequest');

        $this->assertNull($noDowntimeHistory->downtimeMinutes());
    }

    public function test_downtime_page_renders_with_summary_and_table(): void
    {
        $request = $this->makeRequest(['description' => 'Kebocoran seal pompa']);
        $this->makeWorkOrder($request);

        $this->actingAs($this->user);

        Livewire::test(DowntimeReport::class)
            ->assertOk()
            ->assertSee('Total Downtime')
            ->assertSee('Kebocoran seal pompa')
            ->assertSee('26,0 jam')
            ->assertSee('26 jam');
    }

    public function test_dashboard_shows_unplanned_downtime_stat(): void
    {
        $request = $this->makeRequest();
        $this->makeWorkOrder($request);

        $this->actingAs($this->user);

        Livewire::test(StatsOverviewWidget::class)
            ->assertSee('Unplanned Downtime')
            ->assertSee('26,0 jam');
    }
}
