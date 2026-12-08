<?php

namespace Tests\Feature;

use App\Filament\Resources\HsseChecklistItems\HsseChecklistItemResource;
use App\Filament\Resources\HsseChecklistItems\Pages\CreateHsseChecklistItem;
use App\Filament\Resources\HsseChecklistItems\Pages\EditHsseChecklistItem;
use App\Models\HsseChecklistItem;
use App\Models\HsseEquipmentType;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HsseChecklistItemResourceTest extends TestCase
{
    use RefreshDatabase;

    protected HsseEquipmentType $type;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn () => true);
        Role::findOrCreate('super_admin', 'web');

        $this->user = User::factory()->create(['status' => true]);
        $this->user->assignRole('super_admin');

        $this->type = HsseEquipmentType::create([
            'code' => 'hidrant',
            'name' => 'HIDRANT',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->user);
    }

    public function test_resource_is_registered_as_standalone_hsse_navigation_item(): void
    {
        $this->assertTrue(HsseChecklistItemResource::shouldRegisterNavigation());
        $this->assertSame('HSSE', HsseChecklistItemResource::getNavigationGroup());
        $this->assertSame('/admin/hsse-checklist-items', parse_url(HsseChecklistItemResource::getUrl('index'), PHP_URL_PATH));
    }

    public function test_index_and_edit_pages_render(): void
    {
        $item = HsseChecklistItem::create([
            'hsse_equipment_type_id' => $this->type->id,
            'name' => 'KOROSI',
            'type' => 'visual_check',
            'answer_type' => 'qualitative',
            'is_active' => true,
        ]);

        $this->get('/admin/hsse-checklist-items')->assertSuccessful();
        $this->get("/admin/hsse-checklist-items/{$item->id}/edit")->assertSuccessful();
    }

    public function test_create_page_stores_type_and_answer_fields(): void
    {
        Livewire::test(CreateHsseChecklistItem::class)
            ->fillForm([
                'hsse_equipment_type_id' => $this->type->id,
                'name' => 'TEKANAN',
                'type' => 'measurement',
                'answer_type' => 'quantitative',
                'reference' => 'Standar internal',
                'optimum' => 4.5,
                'minimum' => 3.5,
                'maximum' => 5.5,
                'unit' => 'bar',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('hsse_checklist_items', [
            'hsse_equipment_type_id' => $this->type->id,
            'name' => 'TEKANAN',
            'type' => 'measurement',
            'answer_type' => 'quantitative',
            'unit' => 'bar',
        ]);
    }

    public function test_edit_page_updates_answer_type(): void
    {
        $item = HsseChecklistItem::create([
            'hsse_equipment_type_id' => $this->type->id,
            'name' => 'BERAT',
            'type' => 'inspection',
            'answer_type' => 'qualitative',
            'is_active' => true,
        ]);

        Livewire::test(EditHsseChecklistItem::class, ['record' => $item->getKey()])
            ->fillForm([
                'answer_type' => 'quantitative',
                'unit' => 'kg',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $item->refresh();

        $this->assertSame('quantitative', $item->answer_type);
        $this->assertSame('kg', $item->unit);
    }
}
