<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'email' => 'petugas@example.com',
            'password' => Hash::make('password-lama'),
            'status' => true,
        ]);
    }

    public function test_login_page_shows_forgot_password_link(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Lupa password?')
            ->assertSee(route('password.request'), false);
    }

    public function test_forgot_password_page_renders(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Atur ulang password')
            ->assertSee('name="email"', false);
    }

    public function test_reset_password_page_has_password_visibility_toggles(): void
    {
        $this->get(route('password.reset', [
            'token' => 'dummy-token',
            'email' => $this->user->email,
        ]))
            ->assertOk()
            ->assertSee('data-target="password"', false)
            ->assertSee('data-target="password_confirmation"', false)
            ->assertSee('aria-label="Tampilkan password"', false);
    }

    public function test_reset_link_is_sent_to_active_user(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => $this->user->email])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($this->user, ResetPasswordNotification::class);
    }

    public function test_unknown_email_gets_generic_message_without_sending(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'tidak-ada@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_inactive_user_does_not_receive_reset_link(): void
    {
        Notification::fake();
        $this->user->update(['status' => false]);

        $this->post('/forgot-password', ['email' => $this->user->email])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        $this->user->createToken('android-token');
        $token = Password::broker()->createToken($this->user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $this->user->email,
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('password-baru', $this->user->fresh()->password));
        $this->assertSame(0, $this->user->tokens()->count());
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->post('/reset-password', [
            'token' => 'token-palsu',
            'email' => $this->user->email,
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password-lama', $this->user->fresh()->password));
    }

    public function test_reset_password_validates_confirmation(): void
    {
        $token = Password::broker()->createToken($this->user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $this->user->email,
            'password' => 'password-baru',
            'password_confirmation' => 'beda',
        ])->assertSessionHasErrors('password');
    }
}
