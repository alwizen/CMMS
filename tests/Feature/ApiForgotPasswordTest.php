<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ApiForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'email' => 'petugas@example.com',
            'status' => true,
        ]);
    }

    public function test_active_user_receives_reset_link(): void
    {
        Notification::fake();

        $this->postJson('/api/forgot-password', ['email' => $this->user->email])
            ->assertOk()
            ->assertJsonPath('success', true);

        Notification::assertSentTo($this->user, ResetPasswordNotification::class);
    }

    public function test_unknown_email_gets_generic_response(): void
    {
        Notification::fake();

        $this->postJson('/api/forgot-password', ['email' => 'tidak-ada@example.com'])
            ->assertOk()
            ->assertJsonPath('success', true);

        Notification::assertNothingSent();
    }

    public function test_inactive_user_does_not_receive_reset_link(): void
    {
        Notification::fake();
        $this->user->update(['status' => false]);

        $this->postJson('/api/forgot-password', ['email' => $this->user->email])
            ->assertOk()
            ->assertJsonPath('success', true);

        Notification::assertNothingSent();
    }

    public function test_email_must_be_valid(): void
    {
        $this->postJson('/api/forgot-password', ['email' => 'bukan-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }
}
