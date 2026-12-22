<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
        ]);
        Artisan::call('migrate', [
            '--force' => true,
            '--path' => [
                'database/migrations/0001_01_01_000000_create_users_table.php',
                'database/migrations/2026_12_11_000000_add_google_id_to_users_table.php',
                'database/migrations/2026_12_12_000000_add_role_to_users_table.php',
                'database/migrations/2026_12_12_000001_create_admin_settings_tables.php',
            ],
        ]);
    }

    public function test_registration_verification_and_login(): void
    {
        Notification::fake();
        $this->post(route('daftar.proses'), [
            'name' => 'Pengguna Demo',
            'email' => 'demo@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'demo@example.com')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertGuest();
        $this->assertTrue(Hash::check('password123', $user->password));

        $this->post(route('masuk.proses'), ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect(route('verification.notice'));
        $this->assertGuest();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        $this->get($url)->assertOk()->assertSee('Email telah terverifikasi')->assertSee(route('masuk'));
        $this->assertGuest();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->post(route('masuk.proses'), ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect(route('unggah'));
        $this->assertAuthenticatedAs($user);
        $this->post(route('keluar'))->assertRedirect(route('unggah'));
        $this->assertGuest();
    }

    public function test_guest_can_upload_but_cannot_view_history(): void
    {
        $this->get(route('unggah'))->assertOk();
        $this->get(route('riwayat'))->assertRedirect(route('masuk'));
    }

    public function test_cookie_sessions_are_revoked_when_the_user_logs_out(): void
    {
        config(['session.driver' => 'cookie']);
        $user = User::create(['name' => 'Demo', 'email' => 'cookie@example.com', 'password' => 'password123']);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->post(route('masuk.proses'), ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect(route('unggah'));
        $token = $user->fresh()->getRememberToken();
        $this->assertNotEmpty($token);
        $hash = hash('sha256', $token);
        $this->post(route('keluar'))->assertRedirect(route('unggah'));
        $this->assertNotSame($token, $user->fresh()->getRememberToken());

        $this->actingAs($user->fresh())->withSession(['account_session_hash' => $hash])
            ->get(route('riwayat'))->assertRedirect(route('masuk'));
    }

    public function test_invalid_signature_cannot_verify_email(): void
    {
        $user = User::create(['name' => 'Demo', 'email' => 'demo@example.com', 'password' => 'password123']);
        $this->get(route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_missing_smtp_configuration_does_not_claim_email_was_sent(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.username' => null]);
        Notification::fake();
        $this->post(route('daftar.proses'), [
            'name' => 'Demo',
            'email' => 'demo@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'))->assertSessionHasErrors('email');
        $user = User::where('email', 'demo@example.com')->firstOrFail();
        Notification::assertNothingSent();
        $this->get(route('verification.notice'))->assertOk();
        $this->post(route('verification.send'))->assertSessionHasErrors('email');
        $this->assertFalse($user->hasVerifiedEmail());
    }

    public function test_google_creates_a_verified_account(): void
    {
        $this->mockGoogle('google-123', 'google@example.com');
        $this->get(route('google.callback'))->assertRedirect(route('unggah'));
        $user = User::where('google_id', 'google-123')->firstOrFail();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_does_not_link_an_unverified_local_account(): void
    {
        $user = User::create(['name' => 'Demo', 'email' => 'google@example.com', 'password' => 'password123']);
        $this->mockGoogle('google-123', 'google@example.com');
        $this->get(route('google.callback'))->assertRedirect(route('masuk'));
        $this->assertNull($user->fresh()->google_id);
        $this->assertGuest();
    }

    private function mockGoogle(string $id, string $email): void
    {
        config([
            'services.google.client_id' => 'test',
            'services.google.client_secret' => 'test',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
        $identity = new class($id, $email) {
            public array $user = ['email_verified' => true];

            public function __construct(private string $id, private string $email) {}
            public function getId(): string { return $this->id; }
            public function getEmail(): string { return $this->email; }
            public function getName(): string { return 'Google Demo'; }
        };
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($identity);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }
}
