<?php

namespace Tests\Feature;

use App\Filament\Resources\HousekeepingPlans\Pages\ViewHousekeepingPlan;
use App\Models\Company;
use App\Models\HousekeepingArea;
use App\Models\HousekeepingPlan;
use App\Models\HousekeepingPlanTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HousekeepingPlanReportPdfTest extends TestCase
{
    use RefreshDatabase;

    protected User $spv;

    protected HousekeepingPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'spv_gos', 'patra-jasa'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        Gate::before(fn () => true);

        $company = Company::create(['code' => 'HK', 'name' => 'HK Co']);
        $area = HousekeepingArea::create([
            'company_id' => $company->id,
            'code' => 'area',
            'name' => 'Area',
            'sla_days' => 2,
        ]);

        $this->spv = User::factory()->create(['status' => true]);
        $this->spv->assignRole('spv_gos');

        $this->plan = HousekeepingPlan::create([
            'housekeeping_area_id' => $area->id,
            'plan_date' => now(),
            'status' => 'In Progress',
            'created_by' => $this->spv->id,
        ]);

        HousekeepingPlanTask::create([
            'housekeeping_plan_id' => $this->plan->id,
            'name' => 'Sapu',
            'status' => 'Done',
        ]);
    }

    public function test_plan_page_shows_preview_and_download_actions(): void
    {
        $this->actingAs($this->spv);

        Livewire::test(ViewHousekeepingPlan::class, ['record' => $this->plan->getKey()])
            ->assertActionVisible('previewReport')
            ->assertActionVisible('downloadReport')
            ->assertActionDisabled('downloadReport')
            ->assertSee('Preview Laporan')
            ->assertSee('Download Laporan');
    }

    public function test_preview_is_allowed_before_approval_but_download_is_blocked(): void
    {
        $this->actingAs($this->spv);

        $this->get(route('housekeeping-plans.report.pdf', ['plan' => $this->plan]))
            ->assertStatus(422);

        $this->get(route('housekeeping-plans.report.pdf', ['plan' => $this->plan, 'preview' => 1]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_download_is_allowed_after_spv_gos_approval(): void
    {
        $this->actingAs($this->spv);

        $this->plan->update([
            'approval_status' => HousekeepingPlan::APPROVAL_APPROVED,
            'approved_by' => $this->spv->id,
            'approved_at' => now(),
        ]);

        $response = $this->get(route('housekeeping-plans.report.pdf', ['plan' => $this->plan]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringContainsString(
            '-area.pdf',
            (string) $response->headers->get('content-disposition'),
        );
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }
}
