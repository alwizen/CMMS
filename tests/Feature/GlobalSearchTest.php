<?php

namespace Tests\Feature;

use App\Filament\Resources\Documents\DocumentResource;
use App\Filament\Resources\Equipment\EquipmentResource;
use App\Models\Area;
use App\Models\Company;
use App\Models\Document;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_resource_is_globally_searchable(): void
    {
        foreach (['admin', 'app'] as $panelId) {
            Filament::setCurrentPanel(Filament::getPanel($panelId));

            $resources = Filament::getPanel($panelId)->getResources();

            $this->assertNotEmpty($resources, "No resources registered for panel {$panelId}");

            foreach ($resources as $resource) {
                $this->assertNotSame([], $resource::getGloballySearchableAttributes(), "Missing searchable attributes for {$resource}");
                $this->assertNotNull($resource::getRecordTitleAttribute(), "Missing record title attribute for {$resource}");
            }
        }
    }

    public function test_global_search_finds_records_by_own_and_related_attributes(): void
    {
        Gate::before(fn () => true);
        Role::findOrCreate('super_admin', 'web');

        $user = User::factory()->create(['status' => true]);
        $user->assignRole('super_admin');
        $this->actingAs($user);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $company = Company::create(['code' => 'FT-TGL', 'name' => 'FT Tegal']);
        $area = Area::create([
            'company_id' => $company->id,
            'code' => 'LOAD',
            'name' => 'Loading',
        ]);
        $type = EquipmentType::create(['code' => 'PUMP', 'name' => 'Pump']);
        $equipment = Equipment::create([
            'area_id' => $area->id,
            'tag_number' => 'P-101',
            'description' => 'Pompa transfer',
            'equipment_type_id' => $type->id,
            'status' => 'active',
            'criticality' => 'medium',
        ]);

        Document::create([
            'document_number' => 'DOC-001',
            'title' => 'Sertifikat Kalibrasi Pompa',
            'document_type' => 'certificate',
            'equipment_id' => $equipment->id,
        ]);

        $equipmentResults = EquipmentResource::getGlobalSearchResults('P-101');

        $this->assertCount(1, $equipmentResults);
        $this->assertSame('P-101', $equipmentResults->first()->title);
        $this->assertSame('Pump', $equipmentResults->first()->details['Tipe'] ?? null);
        $this->assertSame('Loading', $equipmentResults->first()->details['Area'] ?? null);

        // Pencarian lewat atribut relasi (area.name).
        $this->assertCount(1, EquipmentResource::getGlobalSearchResults('Loading'));

        $documentResults = DocumentResource::getGlobalSearchResults('Kalibrasi');

        $this->assertCount(1, $documentResults);
        $this->assertSame('Sertifikat Kalibrasi Pompa', $documentResults->first()->title);
        $this->assertSame('P-101', $documentResults->first()->details['Equipment'] ?? null);
    }
}
