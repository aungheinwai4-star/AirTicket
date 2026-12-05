<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_registration_otp_flow_creates_a_normal_user_who_lands_on_home_after_login(): void
    {
        config([
            'services.recaptcha.site_key' => null,
            'services.recaptcha.secret_key' => null,
        ]);
        $registrationService = \Mockery::mock(RegistrationService::class);
        $registrationService->shouldReceive('storeWebPendingRegistration')
            ->once()
            ->with([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password',
            ]);
        $registrationService->shouldReceive('verifyWebCode')
            ->once()
            ->with('test@example.com', '123456')
            ->andReturnUsing(function (string $email, string $code): ?User {
                if ($code !== '123456') {
                    return null;
                }

                return User::factory()->create([
                    'email' => $email,
                    'password' => Hash::make('password'),
                ]);
            });
        $this->app->instance(RegistrationService::class, $registrationService);

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
            'role' => 'super-admin',
            'roles' => ['super-admin'],
            'permissions' => ['manage system permissions'],
        ])
            ->assertRedirect(route('register.otp'))
            ->assertSessionHas('pending_registration_email', 'test@example.com');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);

        $this->withSession(['pending_registration_email' => 'test@example.com'])
            ->post(route('register.otp.verify'), ['otp' => '123456'])
            ->assertRedirect(route('login'));

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertFalse($user->hasAnyRole());

        $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ])->assertRedirect(route('home', absolute: false));

        $this->assertAuthenticatedAs($user);
    }
}
