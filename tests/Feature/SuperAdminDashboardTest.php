<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SuperAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/super-admin/dashboard';

    public function test_authorization_columns_are_nullable_and_guarded(): void
    {
        $this->assertTrue(Schema::hasColumns('users', ['role', 'disabled_at']));
        $user = User::factory()->create(['role' => null])->refresh();
        $user->fill(['role' => 'super_admin', 'disabled_at' => now()])->save();
        $this->assertNull($user->refresh()->role);
        $this->assertNull($user->disabled_at);
    }

    public function test_guest_redirects_to_login(): void
    {
        $this->get(self::URL)->assertRedirect(route('login'));
    }

    public function test_only_active_super_admin_can_read_metrics(): void
    {
        foreach (['contractor_admin', 'user', null, 'SUPER_ADMIN', 'other'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(self::URL.'?role=super_admin')->assertForbidden();
        }
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->withSession([\App\Models\User::ACCESS_SESSION_KEY => null])
            ->actingAs($admin)->get(self::URL)->assertOk()
            ->assertViewHas('userCount', 6)->assertSee($admin->name)->assertSee('No devices registered yet');
        Auth::logout();
        $this->post('http://localhost/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(self::URL);
        $this->get(self::URL)->assertOk();
        User::whereKey($admin->id)->update(['disabled_at' => now()]);
        Auth::forgetGuards();
        $this->get(self::URL)->assertForbidden();
    }

    public function test_login_rechecks_privileges_and_logout_removes_access(): void
    {
        foreach (['user', 'super_admin'] as $role) {
            $account = User::factory()->create(['role' => $role]);
            $this->withSession(['url.intended' => url(self::URL).'?test=1'])
                ->post('http://localhost/login', ['email' => $account->email, 'password' => 'password'])
                ->assertRedirect($role === 'super_admin' ? self::URL : '/user/dashboard');
            $this->post('/logout');
            $this->get(self::URL)->assertRedirect(route('login'));
        }
    }

    public function test_registration_cannot_assign_privileges(): void
    {
        $this->post('/register', [
            'name' => 'Test Account', 'email' => 'privilege@example.test',
            'password' => 'password', 'password_confirmation' => 'password',
            'role' => 'super_admin', 'disabled_at' => now()->toDateTimeString(),
        ])->assertSessionHasNoErrors();
        $user = User::where('email', 'privilege@example.test')->firstOrFail();
        $this->assertNull($user->role);
        $this->assertNull($user->disabled_at);
        $this->get(self::URL)->assertForbidden();
    }

    public function test_non_admin_intended_dashboard_under_url_prefix_is_discarded(): void
    {
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost/inventory');
        $account = User::factory()->create(['role' => 'user']);
        $this->withSession(['url.intended' => route('super-admin.dashboard')])
            ->post('http://localhost/login', ['email' => $account->email, 'password' => 'password'])
            ->assertRedirect(route('user.dashboard'));
    }
    public function test_completed_two_factor_challenge_redirects_admin(): void
    {
        $admin = User::factory()->withTwoFactor()->create(['role' => 'super_admin']);
        $this->post('http://localhost/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->post('/two-factor-challenge', ['recovery_code' => 'recovery-code-1'])
            ->assertRedirect(self::URL);
    }
}
