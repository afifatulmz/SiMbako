<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Farmer;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class GoogleOAuthLinkingTest extends TestCase
{
    use RefreshDatabase;

    public function test_preregistered_farmer_is_auto_linked_and_activated_on_google_login(): void
    {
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
}
