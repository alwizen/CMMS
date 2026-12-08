<?php

namespace Tests\Feature;

use App\Filament\App\Resources\HsseMonthlyInspections\Pages\ListHsseMonthlyInspections as AppListInspections;
use App\Filament\App\Resources\HsseMonthlyInspections\Pages\ViewHsseMonthlyInspection as AppViewInspection;
use App\Filament\App\Resources\HsseMonthlyInspections\RelationManagers\ItemsRelationManager as AppItemsRelationManager;
use App\Filament\Pages\HsseDashboard;
use App\Models\Area;
use App\Models\Company;
use App\Models\HsseChecklistItem;
use App\Models\HsseEquipment;
use App\Models\HsseEquipmentType;
use App\Models\HsseInspectionItem;
use App\Models\HsseMonthlyInspection;
use App\Models\Regu;
use App\Models\Setting;
use App\Models\User;
use App\Support\HsseMonthlyInspectionGenerator;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HsseMonthlyInspectionTest extends TestCase
{
    use RefreshDatabase;

    protected Regu $reguA;

    protected Regu $reguB;

    protected HsseEquipmentType $type;

    protected HsseEquipment $equipmentA;

    protected HsseEquipment $equipmentB;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::flushCache();

        foreach (['super_admin', 'spv_hsse', 'ftm', 'pengawas', 'hsse', 'spv_mos'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $this->reguA = Regu::create(['name' => 'Regu A']);
        $this->reguB = Regu::create(['name' => 'Regu B']);

        $company = Company::create(['code' => 'CO', 'name' => 'Demo']);
        $area = Area::create(['company_id' => $company->id, 'code' => 'AR', 'name' => 'Area']);

        $this->type = HsseEquipmentType::create([
            'code' => 'hidrant',
            'name' => 'HIDRANT',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        foreach (['RETAKAN', 'KOROSI', 'CAT'] as $i => $name) {
            HsseChecklistItem::create([
                'hsse_equipment_type_id' => $this->type->id,
                'name' => $name,
                'sort_order' => $i,
                'is_active' => true,
            ]);
        }

        $this->equipmentA = HsseEquipment::create([
            'hsse_equipment_type_id' => $this->type->id,
            'area_id' => $area->id,
            'regu_id' => $this->reguA->id,
            'code' => 'No. 1',
            'is_active' => true,
        ]);

        $this->equipmentB = HsseEquipment::create([
            'hsse_equipment_type_id' => $this->type->id,
            'area_id' => $area->id,
            'regu_id' => $this->reguB->id,
            'code' => 'No. 2',
            'is_active' => true,
        ]);
    }

    protected function makeUser(string $role, ?Regu $regu = null): User
    {
        $user = User::factory()->create(['status' => true, 'regu_id' => $regu?->id]);
        $user->assignRole($role);

        return $user;
    }

    protected function generate(): HsseMonthlyInspection
    {
        $result = app(HsseMonthlyInspectionGenerator::class)->generate(now()->format('Y-m'));

        return $result['inspection'];
    }

    public function test_generator_creates_inspection_with_all_items(): void
    {
        $inspection = $this->generate();

        $this->assertNotNull($inspection);
        $this->assertStringStartsWith('HSSE-', $inspection->inspection_number);
        // 2 equipment × 3 checklist item.
        $this->assertSame(6, $inspection->items()->count());
    }

    public function test_generator_is_idempotent_per_period(): void
    {
        $first = $this->generate();
        $second = $this->generate();

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, HsseMonthlyInspection::query()->count());
    }

    public function test_regu_member_can_fill_item_via_api(): void
    {
        $inspection = $this->generate();
        $memberA = $this->makeUser('hsse', $this->reguA);

        $item = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->where('hsse_equipment_id', $this->equipmentA->id)
            ->firstOrFail();

        Sanctum::actingAs($memberA, ['*']);

        $this->putJson("/api/hsse/inspections/{$inspection->id}/items/{$item->id}", [
            'as_found' => '1',
            'as_left' => '1',
            'note' => 'Baik',
        ])
            ->assertOk()
            ->assertJsonPath('data.as_found', '1')
            ->assertJsonPath('data.as_left', '1');

        $this->assertSame('1', $item->fresh()->as_found);
        $this->assertTrue($item->fresh()->executed);
    }

    public function test_non_member_cannot_fill_item_of_other_regu(): void
    {
        $inspection = $this->generate();
        $memberA = $this->makeUser('hsse', $this->reguA);

        $itemB = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->where('hsse_equipment_id', $this->equipmentB->id)
            ->firstOrFail();

        Sanctum::actingAs($memberA, ['*']);

        $this->putJson("/api/hsse/inspections/{$inspection->id}/items/{$itemB->id}", [
            'as_found' => '1',
            'as_left' => '1',
        ])->assertForbidden();

        $this->assertNull($itemB->fresh()->as_found);
    }

    public function test_scale_values_are_validated(): void
    {
        $inspection = $this->generate();
        $memberA = $this->makeUser('hsse', $this->reguA);

        $item = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->where('hsse_equipment_id', $this->equipmentA->id)
            ->firstOrFail();

        Sanctum::actingAs($memberA, ['*']);

        $this->putJson("/api/hsse/inspections/{$inspection->id}/items/{$item->id}", [
            'as_found' => '2',
            'as_left' => '9',
        ])->assertStatus(422)->assertJsonValidationErrors(['as_found', 'as_left']);
    }

    public function test_quantitative_item_accepts_numeric_answer_via_api(): void
    {
        $this->type->checklistItems()->where('name', 'KOROSI')->update([
            'answer_type' => 'quantitative',
            'unit' => 'mm',
            'minimum' => 1,
            'maximum' => 5,
        ]);

        $inspection = $this->generate();
        $memberA = $this->makeUser('hsse', $this->reguA);

        $item = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->where('hsse_equipment_id', $this->equipmentA->id)
            ->whereHas('checklistItem', fn ($q) => $q->where('name', 'KOROSI'))
            ->firstOrFail();

        Sanctum::actingAs($memberA, ['*']);

        $this->putJson("/api/hsse/inspections/{$inspection->id}/items/{$item->id}", [
            'as_found' => '4.5',
            'as_left' => '6.2',
            'note' => 'Di luar ambang',
        ])
            ->assertOk()
            ->assertJsonPath('data.answer_type', 'quantitative')
            ->assertJsonPath('data.is_quantitative', true)
            ->assertJsonPath('data.as_left', '6.2')
            ->assertJsonPath('data.is_abnormal', true)
            ->assertJsonPath('data.checklist_item.unit', 'mm');

        $item->refresh();
        $this->assertSame('4.5', $item->as_found);
        $this->assertSame('6.2', $item->as_left);
        $this->assertTrue($item->executed);

        // Nilai non-angka ditolak untuk item kuantitatif.
        $this->putJson("/api/hsse/inspections/{$inspection->id}/items/{$item->id}", [
            'as_found' => 'abc',
        ])->assertStatus(422)->assertJsonValidationErrors(['as_found']);
    }

    public function test_hsse_member_only_sees_items_of_own_regu(): void
    {
        $inspection = $this->generate();
        $memberA = $this->makeUser('hsse', $this->reguA);

        Sanctum::actingAs($memberA, ['*']);

        $response = $this->getJson("/api/hsse/inspections/{$inspection->id}")->assertOk();

        $equipmentIds = collect($response->json('data.items'))->pluck('equipment.id')->unique()->values()->all();

        $this->assertSame([$this->equipmentA->id], $equipmentIds);
    }

    public function test_approval_chain_spv_then_ftm_gates_final_pdf(): void
    {
        $inspection = $this->generate();
        $spv = $this->makeUser('spv_hsse');
        $ftm = $this->makeUser('ftm');

        // Final PDF ditolak sebelum disetujui FTM.
        $this->actingAs($spv);
        $this->get(route('hsse-inspections.report.pdf', $inspection))->assertStatus(422);

        // Preview tetap boleh.
        $this->get(route('hsse-inspections.report.pdf', ['inspection' => $inspection, 'preview' => 1]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Approve SPV.
        $this->actingAs($spv);
        $inspection->update([
            'approval_status' => HsseMonthlyInspection::APPROVAL_APPROVED,
            'approved_by' => $spv->id,
            'approved_at' => now(),
        ]);

        // Belum final -> download masih ditolak.
        $this->get(route('hsse-inspections.report.pdf', $inspection))->assertStatus(422);

        // Approve FTM.
        $this->actingAs($ftm);
        $inspection->update([
            'final_approval_status' => HsseMonthlyInspection::APPROVAL_APPROVED,
            'final_approved_by' => $ftm->id,
            'final_approved_at' => now(),
        ]);

        $response = $this->get(route('hsse-inspections.report.pdf', $inspection));
        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_index_exposes_regu_and_current_period_meta(): void
    {
        $this->generate();
        $memberA = $this->makeUser('hsse', $this->reguA);

        Sanctum::actingAs($memberA, ['*']);

        $this->getJson('/api/hsse/inspections')
            ->assertOk()
            ->assertJsonPath('meta.current_period', now()->format('Y-m'))
            ->assertJsonPath('meta.regu.id', $this->reguA->id)
            ->assertJsonPath('meta.regu.name', 'Regu A');
    }

    public function test_index_meta_regu_is_null_when_user_has_no_regu(): void
    {
        $this->generate();
        $member = $this->makeUser('hsse', null);

        Sanctum::actingAs($member, ['*']);

        $this->getJson('/api/hsse/inspections')
            ->assertOk()
            ->assertJsonPath('meta.regu', null)
            ->assertJsonPath('meta.total', 0);
    }

    public function test_show_exposes_period_flags_for_future_period(): void
    {
        $future = now()->addMonth()->format('Y-m');
        $inspection = app(HsseMonthlyInspectionGenerator::class)->generate($future)['inspection'];

        $spv = $this->makeUser('spv_hsse');
        Sanctum::actingAs($spv, ['*']);

        $this->getJson("/api/hsse/inspections/{$inspection->id}")
            ->assertOk()
            ->assertJsonPath('data.is_current_period', false)
            ->assertJsonPath('data.is_future_period', true)
            ->assertJsonPath('data.is_fillable', false);
    }

    public function test_show_exposes_period_flags_for_current_period(): void
    {
        $inspection = $this->generate();

        $spv = $this->makeUser('spv_hsse');
        Sanctum::actingAs($spv, ['*']);

        $this->getJson("/api/hsse/inspections/{$inspection->id}")
            ->assertOk()
            ->assertJsonPath('data.is_current_period', true)
            ->assertJsonPath('data.is_future_period', false)
            ->assertJsonPath('data.is_fillable', true);
    }

    public function test_item_cannot_be_filled_when_period_is_future(): void
    {
        $future = now()->addMonth()->format('Y-m');
        $inspection = app(HsseMonthlyInspectionGenerator::class)->generate($future)['inspection'];

        $memberA = $this->makeUser('hsse', $this->reguA);

        $item = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->where('hsse_equipment_id', $this->equipmentA->id)
            ->firstOrFail();

        Sanctum::actingAs($memberA, ['*']);

        $this->putJson("/api/hsse/inspections/{$inspection->id}/items/{$item->id}", [
            'as_found' => '1',
            'as_left' => '1',
        ])->assertForbidden();

        $this->assertNull($item->fresh()->as_found);
    }

    public function test_item_cannot_be_filled_when_period_is_past(): void
    {
        $past = now()->subMonth()->format('Y-m');
        $inspection = app(HsseMonthlyInspectionGenerator::class)->generate($past)['inspection'];

        $memberA = $this->makeUser('hsse', $this->reguA);

        $item = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->where('hsse_equipment_id', $this->equipmentA->id)
            ->firstOrFail();

        Sanctum::actingAs($memberA, ['*']);

        $this->putJson("/api/hsse/inspections/{$inspection->id}/items/{$item->id}", [
            'as_found' => '1',
            'as_left' => '1',
        ])->assertForbidden();
    }

    public function test_member_can_upload_and_delete_item_photo(): void
    {
        $inspection = $this->generate();
        $memberA = $this->makeUser('hsse', $this->reguA);

        $item = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->where('hsse_equipment_id', $this->equipmentA->id)
            ->firstOrFail();

        Sanctum::actingAs($memberA, ['*']);

        Storage::fake('public');
        config(['media.disk' => 'local']);

        $file = UploadedFile::fake()->image('foto.jpg', 800, 600);

        $response = $this->postJson(
            "/api/hsse/inspections/{$inspection->id}/items/{$item->id}/photos",
            ['photos' => [$file]],
        )->assertOk();

        $photos = $response->json('data.photos');
        $this->assertCount(1, $photos);

        $stored = $item->fresh()->photos;
        $this->assertCount(1, $stored);
        Storage::disk('public')->assertExists($stored[0]);

        $this->deleteJson(
            "/api/hsse/inspections/{$inspection->id}/items/{$item->id}/photos",
            ['path' => $stored[0]],
        )->assertOk();

        $this->assertCount(0, $item->fresh()->photos);
    }

    public function test_item_becomes_read_only_after_final_approval(): void
    {
        $inspection = $this->generate();
        $memberA = $this->makeUser('hsse', $this->reguA);

        $inspection->update([
            'final_approval_status' => HsseMonthlyInspection::APPROVAL_APPROVED,
            'final_approved_at' => now(),
        ]);

        $item = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->where('hsse_equipment_id', $this->equipmentA->id)
            ->firstOrFail();

        Sanctum::actingAs($memberA, ['*']);

        $this->putJson("/api/hsse/inspections/{$inspection->id}/items/{$item->id}", [
            'as_found' => '1',
            'as_left' => '1',
        ])->assertForbidden();
    }

    public function test_index_returns_progress_without_items_payload(): void
    {
        $inspection = $this->generate();

        HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->limit(3)
            ->get()
            ->each(fn (HsseInspectionItem $item) => $item->update(['as_found' => '1', 'as_left' => '4']));

        $spv = $this->makeUser('spv_hsse');
        Sanctum::actingAs($spv, ['*']);

        $this->getJson('/api/hsse/inspections')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.total_items', 6)
            ->assertJsonPath('data.0.filled_items', 3)
            ->assertJsonPath('data.0.progress_percent', 50)
            ->assertJsonMissingPath('data.0.items');
    }

    public function test_hsse_dashboard_access_is_limited_to_hsse_roles(): void
    {
        $this->actingAs($this->makeUser('spv_hsse'));
        $this->assertTrue(HsseDashboard::canAccess());

        $this->actingAs($this->makeUser('ftm'));
        $this->assertTrue(HsseDashboard::canAccess());

        $this->actingAs($this->makeUser('spv_mos'));
        $this->assertFalse(HsseDashboard::canAccess());
    }

    public function test_app_panel_lists_inspections_for_regu_member(): void
    {
        $inspection = $this->generate();
        $memberA = $this->makeUser('hsse', $this->reguA);

        Filament::setCurrentPanel(Filament::getPanel('app'));

        $this->actingAs($memberA);

        Livewire::test(AppListInspections::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$inspection]);
    }

    public function test_app_panel_view_page_renders_items_relation_manager(): void
    {
        $inspection = $this->generate();
        $memberA = $this->makeUser('hsse', $this->reguA);

        Filament::setCurrentPanel(Filament::getPanel('app'));
        $this->actingAs($memberA);

        $item = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->where('hsse_equipment_id', $this->equipmentA->id)
            ->firstOrFail();

        Livewire::test(AppViewInspection::class, ['record' => $inspection->id])
            ->assertOk()
            ->assertSeeLivewire(AppItemsRelationManager::class);

        $otherReguItem = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->where('hsse_equipment_id', $this->equipmentB->id)
            ->firstOrFail();

        Livewire::test(AppItemsRelationManager::class, [
            'ownerRecord' => $inspection,
            'pageClass' => AppViewInspection::class,
        ])
            ->assertOk()
            ->assertCanSeeTableRecords([$item])
            ->assertCanNotSeeTableRecords([$otherReguItem]);
    }

    public function test_app_panel_can_fill_quantitative_item_with_numeric_value(): void
    {
        $this->type->checklistItems()->where('name', 'KOROSI')->update([
            'answer_type' => 'quantitative',
            'unit' => 'mm',
            'minimum' => 1,
            'maximum' => 5,
        ]);

        $inspection = $this->generate();
        $memberA = $this->makeUser('hsse', $this->reguA);

        Filament::setCurrentPanel(Filament::getPanel('app'));
        $this->actingAs($memberA);

        $item = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->where('hsse_equipment_id', $this->equipmentA->id)
            ->whereHas('checklistItem', fn ($q) => $q->where('name', 'KOROSI'))
            ->firstOrFail();

        Livewire::test(AppItemsRelationManager::class, [
            'ownerRecord' => $inspection,
            'pageClass' => AppViewInspection::class,
        ])
            ->callTableAction('edit', $item, data: [
                'as_found' => '4.5',
                'as_left' => '6.2',
                'photos' => [],
            ])
            ->assertHasNoTableActionErrors();

        $item->refresh();
        $this->assertSame('4.5', $item->as_found);
        $this->assertSame('6.2', $item->as_left);
        $this->assertTrue($item->executed);
    }

    public function test_progress_counts_only_fully_filled_items(): void
    {
        $inspection = $this->generate();

        HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->limit(2)
            ->get()
            ->each(fn (HsseInspectionItem $item) => $item->update(['as_found' => '1', 'as_left' => '1']));

        $this->assertSame(2, $inspection->fresh()->filledItemsCount());
        $this->assertSame(6, $inspection->fresh()->totalItemsCount());
        $this->assertSame(33, $inspection->fresh()->progressPercent());
    }
}
