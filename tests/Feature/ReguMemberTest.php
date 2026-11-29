<?php

namespace Tests\Feature;

use App\Filament\Resources\Regus\Pages\EditRegu;
use App\Filament\Resources\Regus\RelationManagers\UsersRelationManager;
use App\Models\Regu;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReguMemberTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        Gate::before(fn () => true);
        Role::findOrCreate('super_admin', 'web');

        $user = User::factory()->create(['status' => true]);
        $user->assignRole('super_admin');

        return $user;
    }

    public function test_admin_can_add_member_to_regu(): void
    {
        $regu = Regu::create(['name' => 'Regu A']);
        $member = User::factory()->create(['status' => true, 'regu_id' => null]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->makeAdmin());

        Livewire::test(UsersRelationManager::class, [
            'ownerRecord' => $regu,
            'pageClass' => EditRegu::class,
        ])
            ->callTableAction('addMember', data: ['user_ids' => [$member->id]])
            ->assertHasNoTableActionErrors();

        $this->assertSame($regu->id, $member->fresh()->regu_id);
    }

    public function test_admin_can_remove_member_from_regu(): void
    {
        $regu = Regu::create(['name' => 'Regu B']);
        $member = User::factory()->create(['status' => true, 'regu_id' => $regu->id]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->makeAdmin());

        Livewire::test(UsersRelationManager::class, [
            'ownerRecord' => $regu,
            'pageClass' => EditRegu::class,
        ])
            ->callTableAction('removeMember', $member)
            ->assertHasNoTableActionErrors();

        $this->assertNull($member->fresh()->regu_id);
    }

    public function test_relation_manager_does_not_use_attach_on_has_many(): void
    {
        $regu = Regu::create(['name' => 'Regu C']);
        $member = User::factory()->create(['status' => true, 'regu_id' => null]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->makeAdmin());

        // Regresi: sebelumnya AttachAction melempar BadMethodCallException
        // (HasMany::getRelatedKeyName). Memastikan halaman tabel tetap render.
        Livewire::test(UsersRelationManager::class, [
            'ownerRecord' => $regu,
            'pageClass' => EditRegu::class,
        ])
            ->assertOk()
            ->assertTableActionVisible('addMember');

        $this->assertNull($member->fresh()->regu_id);
    }
}
