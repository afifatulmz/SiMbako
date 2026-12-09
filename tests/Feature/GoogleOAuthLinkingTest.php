<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Farmer;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Mockery;
use Tests\TestCase;

class GoogleOAuthLinkingTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_or_invalid_google_oauth_credentials_redirects_back_with_warning(): void
    {
        config([
            'services.google.client_id' => 'dummy-client-id',
            'services.google.client_secret' => 'Gdummy-client-secret',
        ]);

        $this->get(route('auth.google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oauth');

        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $this->get(route('auth.google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oauth');
    }

    public function test_preregistered_farmer_is_auto_linked_and_activated_on_google_login(): void
    {
        config([
            'services.google.client_id' => '123456789-testclient.apps.googleusercontent.com',
            'services.google.client_secret' => 'GOCSPX-testsecret123456',
        ]);

        $district = District::create(['name' => 'Ambulu']);
        $warehouse = Warehouse::create(['code' => 'GDG-01', 'name' => 'Gudang Ambulu', 'district_id' => $district->id]);

        $farmer = Farmer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => null,
            'district_id' => $district->id,
            'code' => 'PTN-AUTO-01',
            'full_name' => 'Hendra Wijaya',
            'email' => 'hendra.petani@gmail.com',
            'status' => 'aktif',
        ]);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-uid-123');
        $socialiteUser->shouldReceive('getEmail')->andReturn('hendra.petani@gmail.com');
        $socialiteUser->shouldReceive('getName')->andReturn('Hendra Wijaya');
        $socialiteUser->shouldReceive('getRaw')->andReturn(['email_verified' => true]);

        $provider = Mockery::mock();
        $provider->shouldReceive('enablePKCE')->once()->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'hendra.petani@gmail.com')->firstOrFail();
        $this->assertSame('petani', $user->role);
        $this->assertSame('aktif', $user->status);
        $this->assertSame('google-uid-123', $user->google_id);
        $this->assertSame($warehouse->id, $user->warehouse_id);

        $farmer->refresh();
        $this->assertSame($user->id, $farmer->user_id);
    }

    public function test_unregistered_google_user_gets_pending_status_and_is_blocked_from_operational_routes(): void
    {
        config([
            'services.google.client_id' => '123456789-testclient.apps.googleusercontent.com',
            'services.google.client_secret' => 'GOCSPX-testsecret123456',
        ]);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-uid-new');
        $socialiteUser->shouldReceive('getEmail')->andReturn('orang.baru@gmail.com');
        $socialiteUser->shouldReceive('getName')->andReturn('Pengguna Baru');
        $socialiteUser->shouldReceive('getRaw')->andReturn(['email_verified' => true]);

        $provider = Mockery::mock();
        $provider->shouldReceive('enablePKCE')->once()->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));
        $response->assertRedirect(route('pending-approval'));

        $user = User::where('email', 'orang.baru@gmail.com')->firstOrFail();
        $this->assertSame('menunggu_persetujuan', $user->status);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('pending-approval'));
        $this->actingAs($user)->get(route('farmers.index'))->assertRedirect(route('pending-approval'));
    }

    public function test_local_testing_panel_and_quick_login_work_only_in_local_environment(): void
    {
        $operator = User::create([
            'name' => 'Admin Operator',
            'email' => 'op-local@simbako.id',
            'role' => 'admin_operator',
            'status' => 'aktif',
        ]);

        $this->post(route('login.demo'), ['user_id' => $operator->id])->assertNotFound();

        app()->detectEnvironment(fn () => 'local');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Login Pengujian Lokal')
            ->assertSee('admin_operator');

        $this->withSession(['_token' => 'local-test-token'])
            ->post(route('login.demo'), [
                '_token' => 'local-test-token',
                'user_id' => $operator->id,
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($operator);
    }

    public function test_google_callback_with_error_parameter_redirects_with_clear_message(): void
    {
        config([
            'services.google.client_id' => '123456789-testclient.apps.googleusercontent.com',
            'services.google.client_secret' => 'GOCSPX-testsecret123456',
        ]);

        $this->get(route('auth.google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oauth');
    }

    public function test_google_callback_with_invalid_state_logs_and_redirects_with_error(): void
    {
        config([
            'services.google.client_id' => '123456789-testclient.apps.googleusercontent.com',
            'services.google.client_secret' => 'GOCSPX-testsecret123456',
        ]);

        $provider = Mockery::mock();
        $provider->shouldReceive('enablePKCE')->once()->andReturnSelf();
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oauth');
    }

    public function test_pending_google_user_is_activated_when_matching_active_farmer_is_registered(): void
    {
        config([
            'services.google.client_id' => '123456789-testclient.apps.googleusercontent.com',
            'services.google.client_secret' => 'GOCSPX-testsecret123456',
        ]);

        $district = District::create(['name' => 'Ambulu']);
        $warehouse = Warehouse::create(['code' => 'GDG-ACT', 'name' => 'Gudang Aktif', 'district_id' => $district->id]);

        $pendingUser = User::create([
            'name' => 'Petani Pending',
            'email' => 'pending.petani@gmail.com',
            'google_id' => 'google-uid-pending',
            'role' => 'petani',
            'status' => 'menunggu_persetujuan',
        ]);

        $farmer = Farmer::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => null,
            'district_id' => $district->id,
            'code' => 'PTN-ACT-01',
            'full_name' => 'Petani Aktif',
            'email' => 'pending.petani@gmail.com',
            'status' => 'aktif',
        ]);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-uid-pending');
        $socialiteUser->shouldReceive('getEmail')->andReturn('pending.petani@gmail.com');
        $socialiteUser->shouldReceive('getName')->andReturn('Petani Pending');
        $socialiteUser->shouldReceive('getRaw')->andReturn(['email_verified' => true]);

        $provider = Mockery::mock();
        $provider->shouldReceive('enablePKCE')->once()->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $pendingUser->refresh();
        $farmer->refresh();
        $this->assertSame('aktif', $pendingUser->status);
        $this->assertSame($warehouse->id, $pendingUser->warehouse_id);
        $this->assertSame($pendingUser->id, $farmer->user_id);
    }
}
