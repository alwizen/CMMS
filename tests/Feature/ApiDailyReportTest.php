<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\HousekeepingArea;
use App\Models\HousekeepingFacility;
use App\Models\HousekeepingPlan;
use App\Models\HousekeepingPlanTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApiDailyReportTest extends TestCase
{
    use RefreshDatabase;

    protected HousekeepingArea $area;

    protected HousekeepingPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'spv_mos', 'spv_gos', 'spv_hsse', 'pengawas', 'mos', 'patra-jasa'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $company = Company::create(['code' => 'HK', 'name' => 'HK Co']);

        $this->area = HousekeepingArea::create([
            'company_id' => $company->id,
            'code' => 'penerimaan',
            'name' => 'Penerimaan',
            'sla_days' => 14,
            'kpi_class' => 'outdoor',
        ]);

        $this->plan = HousekeepingPlan::create([
            'housekeeping_area_id' => $this->area->id,
            'plan_date' => '2026-11-18',
            'status' => 'In Progress',
        ]);

        HousekeepingPlanTask::create([
            'housekeeping_plan_id' => $this->plan->id,
            'name' => 'Sapu Daun',
            'status' => 'Pending',
        ]);

        // Approval diberikan setelah checklist dibuat: mengubah pekerjaan
        // membatalkan approval sebelumnya (butuh review ulang).
        $this->plan->update([
            'approval_status' => HousekeepingPlan::APPROVAL_APPROVED,
            'approved_at' => now(),
        ]);
    }

    protected function makeUser(string $role): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole($role);

        return $user;
    }

    /**
     * Patra-jasa yang ditugaskan ke plan pada tanggal laporan.
     */
    protected function petugasAssignedToPlan(): User
    {
        $user = $this->makeUser('patra-jasa');
        $this->plan->users()->attach($user->id);

        return $user;
    }

    public function test_petugas_housekeeping_can_download_daily_report(): void
    {
        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        $response = $this->get('/api/reports/daily-housekeeping?date=2026-11-18');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition', 'attachment; filename="laporan-harian-housekeeping-20261118-penerimaan.pdf"');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_daily_report_filename_uses_semua_area_for_multiple_areas(): void
    {
        $otherArea = HousekeepingArea::create([
            'company_id' => $this->area->company_id,
            'code' => 'gudang',
            'name' => 'Gudang',
        ]);
        $otherPlan = HousekeepingPlan::create([
            'housekeeping_area_id' => $otherArea->id,
            'plan_date' => '2026-11-18',
            'status' => 'In Progress',
        ]);
        HousekeepingPlanTask::create([
            'housekeeping_plan_id' => $otherPlan->id,
            'name' => 'Bersih Gudang',
            'status' => 'Pending',
        ]);
        $otherPlan->update([
            'approval_status' => HousekeepingPlan::APPROVAL_APPROVED,
            'approved_at' => now(),
        ]);

        $user = $this->petugasAssignedToPlan();
        $otherPlan->users()->attach($user->id);

        Sanctum::actingAs($user, ['*']);

        $response = $this->get('/api/reports/daily-housekeeping?date=2026-11-18');

        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename="laporan-harian-housekeeping-20261118-semua-area.pdf"');
    }

    public function test_full_access_roles_can_download_daily_report(): void
    {
        foreach (['super_admin', 'spv_gos', 'pengawas'] as $role) {
            Sanctum::actingAs($this->makeUser($role), ['*']);

            $this->get('/api/reports/daily-housekeeping?date=2026-11-18')
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_other_roles_are_forbidden(): void
    {
        Sanctum::actingAs($this->makeUser('mos'), ['*']);

        $this->get('/api/reports/daily-housekeeping?date=2026-11-18')
            ->assertForbidden();
    }

    public function test_inactive_user_is_forbidden(): void
    {
        $user = $this->makeUser('patra-jasa');
        $user->update(['status' => false]);

        Sanctum::actingAs($user, ['*']);

        $this->get('/api/reports/daily-housekeeping?date=2026-11-18')
            ->assertForbidden();
    }

    public function test_report_is_blocked_while_work_awaits_spv_review(): void
    {
        // Pekerjaan berjalan tetapi belum direview/disetujui SPV GOS.
        HousekeepingPlan::query()->update([
            'status' => 'In Progress',
            'approval_status' => HousekeepingPlan::APPROVAL_PENDING,
            'approved_at' => null,
        ]);

        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        $this->getJson('/api/reports/daily-housekeeping?date=2026-11-18')
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['message', 'data' => ['pending_plans']]);
    }

    public function test_report_is_allowed_after_spv_gos_approval(): void
    {
        // Approval SPV GOS adalah trigger laporan harian.
        HousekeepingPlan::query()->update([
            'status' => 'In Progress',
            'approval_status' => HousekeepingPlan::APPROVAL_APPROVED,
            'approved_at' => now(),
        ]);

        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        $this->getJson('/api/reports/daily-housekeeping?date=2026-11-18')->assertOk();
    }

    public function test_report_is_blocked_when_plan_is_rejected(): void
    {
        HousekeepingPlan::query()->update([
            'approval_status' => HousekeepingPlan::APPROVAL_REJECTED,
            'approved_at' => now(),
        ]);

        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        $this->getJson('/api/reports/daily-housekeeping?date=2026-11-18')
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['data' => ['rejected_plans']]);
    }

    public function test_completed_plan_from_another_date_does_not_block_report(): void
    {
        // Plan yang sudah selesai pada tanggal lain tidak muncul di laporan
        // tanggal ini, jadi approval-nya tidak relevan.
        HousekeepingPlan::create([
            'housekeeping_area_id' => $this->area->id,
            'plan_date' => '2026-11-10',
            'status' => 'Completed',
        ]);

        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        $this->getJson('/api/reports/daily-housekeeping?date=2026-11-18')->assertOk();
    }

    public function test_unapproved_running_plan_from_another_date_is_excluded_not_blocking(): void
    {
        // Plan lain yang masih berjalan tetapi belum disetujui SPV GOS tidak
        // menahan laporan: plan tersebut hanya dilewati. Plan yang sudah
        // disetujui tetap bisa dilaporkan.
        HousekeepingPlan::create([
            'housekeeping_area_id' => $this->area->id,
            'plan_date' => '2026-11-10',
            'status' => 'In Progress',
        ]);

        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        $this->getJson('/api/reports/daily-housekeeping?date=2026-11-18')->assertOk();
    }

    public function test_report_is_blocked_when_no_plan_is_approved_yet(): void
    {
        HousekeepingPlan::query()->update([
            'approval_status' => HousekeepingPlan::APPROVAL_PENDING,
            'approved_at' => null,
        ]);

        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        $this->getJson('/api/reports/daily-housekeeping?date=2026-11-18')
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_plans_endpoint_lists_only_visible_plans(): void
    {
        $otherArea = HousekeepingArea::create([
            'company_id' => $this->area->company_id,
            'code' => 'gudang',
            'name' => 'Gudang',
        ]);
        $otherPlan = HousekeepingPlan::create([
            'housekeeping_area_id' => $otherArea->id,
            'plan_date' => '2026-11-18',
            'status' => 'In Progress',
        ]);
        HousekeepingPlanTask::create([
            'housekeeping_plan_id' => $otherPlan->id,
            'name' => 'Bersih Gudang',
            'status' => 'Pending',
        ]);
        $otherPlan->update([
            'approval_status' => HousekeepingPlan::APPROVAL_APPROVED,
            'approved_at' => now(),
        ]);

        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        $response = $this->getJson('/api/reports/daily-housekeeping/plans?date=2026-11-18')
            ->assertOk()
            ->assertJsonPath('success', true);

        $ids = collect($response->json('data'))->pluck('id')->all();

        $this->assertSame([$this->plan->id], $ids);
    }

    public function test_report_can_be_limited_to_selected_plan(): void
    {
        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        $this->get('/api/reports/daily-housekeeping?date=2026-11-18&plan_ids[]='.$this->plan->id)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_selecting_plan_not_owned_is_forbidden(): void
    {
        $otherArea = HousekeepingArea::create([
            'company_id' => $this->area->company_id,
            'code' => 'lain',
            'name' => 'Area Lain',
        ]);
        $otherPlan = HousekeepingPlan::create([
            'housekeeping_area_id' => $otherArea->id,
            'plan_date' => '2026-11-18',
            'status' => 'In Progress',
        ]);
        $otherPlan->update([
            'approval_status' => HousekeepingPlan::APPROVAL_APPROVED,
            'approved_at' => now(),
        ]);

        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        $this->get('/api/reports/daily-housekeeping?date=2026-11-18&plan_ids[]='.$otherPlan->id)
            ->assertForbidden();
    }

    public function test_requires_authentication(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/reports/daily-housekeeping')->assertUnauthorized();
    }

    public function test_report_accepts_work_status_filter(): void
    {
        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        foreach (['all', 'done', 'done_and_in_progress'] as $workStatus) {
            $this->get('/api/reports/daily-housekeeping?date=2026-11-18&work_status='.$workStatus)
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }
    }

    /**
     * Pasang foto before pada task pertama plan + fasilitas, lalu setujui plan.
     */
    protected function attachPhotosToTask(string $facilityName = 'Lobby'): HousekeepingPlanTask
    {
        $facility = HousekeepingFacility::create([
            'housekeeping_area_id' => $this->area->id,
            'code' => strtolower(str_replace(' ', '-', $facilityName)),
            'name' => $facilityName,
            'is_active' => true,
        ]);

        $image = imagecreatetruecolor(320, 240);
        imagefilledrectangle($image, 0, 0, 320, 240, imagecolorallocate($image, 10, 100, 50));
        ob_start();
        imagejpeg($image);
        $bytes = ob_get_clean();
        imagedestroy($image);

        $path = 'housekeeping/plan-tasks/before/photo-grid-'.uniqid().'.jpg';
        Storage::disk('public')->put($path, $bytes);

        $task = $this->plan->tasks()->first();
        $task->update([
            'housekeeping_facility_id' => $facility->id,
            'photo_before' => [$path],
        ]);

        // Mengubah task membatalkan approval; setujui ulang.
        HousekeepingPlan::query()->update([
            'approval_status' => HousekeepingPlan::APPROVAL_APPROVED,
            'approved_at' => now(),
        ]);

        return $task;
    }

    public function test_petugas_can_download_facility_photo_grid(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('Ekstensi GD tidak tersedia.');
        }

        $task = $this->attachPhotosToTask('Lobby');

        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        $response = $this->get(
            '/api/housekeeping-plans/'.$this->plan->id.'/photos/grid?task_ids[]='.$task->id.'&label=Lobby'
        );

        $response->assertOk();
        $response->assertHeader('content-type', 'image/jpeg');
        $this->assertStringContainsString('attachment; filename="foto-grid-', (string) $response->headers->get('content-disposition'));
        $this->assertSame("\xFF\xD8\xFF", substr($response->getContent(), 0, 3));
    }

    public function test_photo_grid_can_include_all_plan_tasks(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('Ekstensi GD tidak tersedia.');
        }

        $this->attachPhotosToTask('Lobby');

        Sanctum::actingAs($this->petugasAssignedToPlan(), ['*']);

        $response = $this->get('/api/housekeeping-plans/'.$this->plan->id.'/photos/grid');

        $response->assertOk();
        $response->assertHeader('content-type', 'image/jpeg');
        $this->assertSame("\xFF\xD8\xFF", substr($response->getContent(), 0, 3));
    }

    public function test_photo_grid_forbidden_for_unassigned_user(): void
    {
        Sanctum::actingAs($this->makeUser('patra-jasa'), ['*']);

        $this->getJson('/api/housekeeping-plans/'.$this->plan->id.'/photos/grid')->assertForbidden();
    }

    public function test_photo_grid_forbidden_for_other_roles(): void
    {
        Sanctum::actingAs($this->makeUser('mos'), ['*']);

        $this->getJson('/api/housekeeping-plans/'.$this->plan->id.'/photos/grid')->assertForbidden();
    }
}
