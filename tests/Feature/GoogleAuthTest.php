<?php

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

final class GoogleAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        $schema = 'google_test_'.bin2hex(random_bytes(8));
        DB::statement("CREATE SCHEMA $schema");
        DB::statement("SET LOCAL search_path TO $schema");
        DB::unprepared(file_get_contents(database_path('store.sql')));
        (require database_path('migrations/2026_12_15_000004_add_two_factor_authentication.php'))->up();
        (require database_path('migrations/2026_12_15_000005_add_midtrans_payments.php'))->up();
        (require database_path('migrations/2026_12_15_000006_add_order_public_ids.php'))->up();
        config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret', 'services.google.redirect' => 'http://localhost/auth/google/callback']);
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_google_user_is_customer_and_must_complete_profile_before_checkout(): void
    {
        Socialite::fake('google', GoogleUser::fake(['id' => 'google-100', 'email' => 'New@Example.test', 'name' => 'New Customer']));

        $this->withSession(['cart' => [['item' => 'Paket Villa', 'quantity' => 2]]])
            ->post('/orders', ['item' => 'Paket Villa', 'quantity' => 2, 'fulfillment' => 'pickup'])
            ->assertRedirect(route('login'));
        $this->assertSame('Paket Villa', session('pending_order.item'));

        $response = $this->get('/auth/google/callback');

        $user = User::where('google_id', 'google-100')->sole();
        $this->assertFalse($user->is_admin);
        $this->assertSame('new@example.test', $user->email);
        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('profile.edit'));
        $this->assertSame([['item' => 'Paket Villa', 'quantity' => 2]], session('cart'));
        $this->assertSame(2, session('pending_order.quantity'));

        $this->post('/orders', ['item' => 'Paket Villa', 'quantity' => 2, 'fulfillment' => 'pickup'])->assertRedirect(route('profile.edit'));
        $this->assertDatabaseCount('orders', 0);

        $this->put('/profile', ['name' => 'New Customer', 'phone' => '08123456789', 'primary_address' => 'Jl. Mawar 1'])
            ->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertSee('Paket Villa')->assertSee('value="2"', false);
        $this->post('/orders', ['item' => 'Paket Villa', 'quantity' => 2, 'fulfillment' => 'pickup'])->assertRedirect();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_google_email_does_not_link_or_promote_existing_admin(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'admin-test-passphrase']);
        $admin->forceFill(['is_admin' => true])->save();
        Socialite::fake('google', GoogleUser::fake(['id' => 'google-admin', 'email' => 'ADMIN@example.test']));

        $this->get('/auth/google/callback')->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNull($admin->fresh()->google_id);
        $this->assertTrue($admin->fresh()->is_admin);
    }

    public function test_google_identity_already_linked_to_admin_can_open_filament_panel(): void
    {
        $admin = User::create([
            'name' => 'Google Admin',
            'email' => 'google-admin@example.test',
            'password' => 'admin-test-passphrase',
            'google_id' => 'linked-google-admin',
        ]);
        $admin->forceFill(['is_admin' => true])->save();
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'linked-google-admin',
            'email' => 'google-admin@example.test',
            'name' => 'Google Admin',
        ]));

        $this->get('/auth/google/callback')->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertTrue($admin->fresh()->is_admin);
        $this->get('/admin')->assertOk()->assertSee('Pesanan Terbaru')->assertSee('Jadwal Produksi Hari Ini');
    }

    public function test_google_redirect_uses_configured_provider(): void
    {
        $this->get('/auth/google/redirect')->assertRedirect();
    }

    public function test_admin_google_login_challenges_account_with_two_factor(): void
    {
        $admin = User::create([
            'name' => 'Google Admin', 'email' => 'google-admin@example.test',
            'password' => 'admin-test-passphrase', 'google_id' => 'linked-google-admin',
        ]);
        $totp = new \PragmaRX\Google2FA\Google2FA;
        $secret = $totp->generateSecretKey();
        $admin->forceFill(['is_admin' => true, 'two_factor_secret' => $secret])->save();
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'linked-google-admin', 'email' => 'google-admin@example.test', 'name' => 'Google Admin',
        ]));

        $this->get('/admin/auth/google/redirect')->assertRedirect();
        $this->get('/auth/google/callback')->assertRedirect(route('two-factor.show'));
        $this->assertGuest('admin');
        $this->post(route('two-factor.verify'), ['code' => $totp->getCurrentOtp($secret)])
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
    }

    public function test_filament_login_uses_dapurvilla_brand_and_google_login(): void
    {
        $this->get('/admin/login')->assertRedirect(route('login'));
        $this->get('/admin/sign-in')->assertRedirect(route('login'));

        $this->get('/login')->assertOk()
            ->assertSee('Masuk ke Dapur Villa')
            ->assertSee('Lanjutkan dengan Google')
            ->assertSee('/auth/google/redirect')
            ->assertSee('/images/dapur-villa/logo.png');
    }

    public function test_password_registration_creates_a_customer_and_opens_profile_completion(): void
    {
        $this->post('/register', [
            'name' => 'Local Customer',
            'email' => 'local-customer@example.test',
            'password' => 'a-strong-test-passphrase',
            'password_confirmation' => 'a-strong-test-passphrase',
        ])->assertRedirect(route('profile.edit'));

        $user = User::where('email', 'local-customer@example.test')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->is_admin);
    }

    public function test_callback_without_matching_oauth_state_is_rejected(): void
    {
        $this->get('/auth/google/callback?code=attacker-code')->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }
}
