<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/super-admin/users';

    public function test_guest_and_non_admins_cannot_manage_users(): void
    {
        $this->get(self::URL)->assertRedirect(route('login'));
        foreach (['user', 'contractor_admin', null, 'invalid'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(self::URL)->assertForbidden();
            $this->post(self::URL, ['role' => 'super_admin'])->assertForbidden();
            $this->patch(self::URL.'/999/password')->assertForbidden();
            $this->patch(self::URL.'/999')->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => 'super_admin', 'disabled_at' => now()]))
            ->get(self::URL)->assertForbidden();
    }

    public function test_admin_can_create_and_edit_accounts(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $contractor = Contractor::create(['company_name' => 'Example']);
        $this->get(self::URL)->assertOk();
        $form = ['name' => 'Example Account', 'email' => 'UPPER@example.test', 'role' => 'contractor_admin',
            'contractor_id' => $contractor->id, 'status' => 'active', 'password' => 'SecurePass!2026',
            'password_confirmation' => 'SecurePass!2026'];
        $this->post(self::URL, $form)->assertRedirect(self::URL)->assertSessionHasNoErrors();
        $user = User::where('email', 'upper@example.test')->sole();
        $this->assertTrue(Hash::check($form['password'], $user->password));
        $this->assertEquals($contractor->id, $user->contractor_id);
        $this->get(self::URL.'/'.$user->id)->assertOk()->assertSee($user->email)->assertDontSee($user->password);
        $this->post(self::URL, $form)->assertSessionHasErrors('email');
        $this->patch(self::URL.'/'.$user->id, array_replace($form, ['role' => 'user']))
            ->assertRedirect(self::URL)->assertSessionHasNoErrors();
        $this->assertNull($user->refresh()->contractor_id);
        $this->assertSame('user', $user->role);
        $this->get(self::URL.'?role=user&q=upper&status=active')->assertOk()
            ->assertViewHas('users', fn ($page) => $page->total() === 1);
    }

    public function test_self_protection_and_confirmed_password_reset(): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $target = User::factory()->create(['role' => 'user']);
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'target-login', 'user_id' => $target->id, 'payload' => '', 'last_activity' => now()->timestamp,
        ]);
        $this->actingAs($admin)->patch(self::URL.'/'.$admin->id.'/disable')->assertSessionHasErrors('account');
        $this->patch(self::URL.'/'.$admin->id, ['name' => $admin->name, 'email' => $admin->email,
            'role' => 'user', 'status' => 'active'])->assertSessionHasErrors('account');
        $request = ['password' => 'NewPassword!2026', 'password_confirmation' => 'NewPassword!2026'];
        $this->patch(self::URL.'/'.$target->id.'/password', $request)->assertSessionHasErrors('current_password');
        $oldToken = \Illuminate\Support\Facades\Password::broker()->createToken($target);
        $this->patch(self::URL.'/'.$target->id.'/password', $request + ['current_password' => 'password'])
            ->assertRedirect(self::URL)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check($request['password'], $target->refresh()->password));
        $this->assertFalse(\Illuminate\Support\Facades\Password::broker()->tokenExists($target, $oldToken));
        $this->assertNull($target->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'target-login']);
        $this->patch(self::URL.'/'.$target->id.'/disable')->assertSessionHasNoErrors();
        $this->assertNotNull($target->refresh()->disabled_at);
        $this->patch(self::URL.'/'.$target->id.'/enable')->assertSessionHasNoErrors();
        $this->assertNull($target->refresh()->disabled_at);

        $this->post('/logout');
        $this->post('/login', ['email' => $target->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $target->email, 'password' => $request['password']])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($target);
    }

    public function test_creation_rejects_invalid_input_and_confirms_privilege_grants(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $url = self::URL;
        $base = ['name' => 'New Account', 'email' => 'new@example.test', 'status' => 'active',
            'password' => 'SecurePass!2026', 'password_confirmation' => 'SecurePass!2026'];
        $this->post($url, $base + ['role' => 'invalid'])->assertSessionHasErrors('role');
        $this->post($url, array_replace($base, ['role' => 'user', 'password' => 'weak']))
            ->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password');
        $longPassword = str_repeat('a', 72).'A1!';
        $this->post($url, array_replace($base, ['role' => 'user', 'password' => $longPassword, 'password_confirmation' => $longPassword]))
            ->assertSessionHasErrors('password');
        $this->post($url, $base + ['role' => 'contractor_admin'])->assertSessionHasErrors('contractor_id');
        $contractor = Contractor::create(['company_name' => 'Unavailable', 'status' => 'inactive']);
        $this->post($url, $base + ['role' => 'contractor_admin', 'contractor_id' => $contractor->id])
            ->assertSessionHasErrors('contractor_id');
        $contractor->delete();
        $this->post($url, $base + ['role' => 'contractor_admin', 'contractor_id' => $contractor->id])
            ->assertSessionHasErrors('contractor_id');
        $this->post($url, $base + ['role' => 'super_admin'])->assertSessionHasErrors('confirm_super_admin');
        $this->post($url, $base + ['role' => 'super_admin', 'confirm_super_admin' => '1'])
            ->assertSessionHasNoErrors();
        $this->post($url, array_replace($base, ['role' => 'user', 'email' => 'regular@example.test', 'contractor_id' => $contractor->id]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'regular@example.test', 'role' => 'user', 'contractor_id' => null]);
    }

    public function test_disabled_account_cannot_login_or_reuse_an_authenticated_session(): void
    {
        $target = User::factory()->create(['role' => 'user', 'disabled_at' => now()]);
        $this->post('/login', ['email' => $target->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($target)->get('/dashboard')->assertForbidden();
        $target->forceFill(['disabled_at' => null])->save();
        \Illuminate\Support\Facades\Auth::logout();
        $this->post('/login', ['email' => $target->email, 'password' => 'password'])->assertSessionHasNoErrors();
        $this->get('/user/dashboard')->assertOk();
    }

    public function test_directory_filters_by_contractor_and_paginates(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $contractor = Contractor::create(['company_name' => 'Example', 'status' => 'active']);
        User::factory()->count(11)->create(['role' => 'contractor_admin', 'contractor_id' => $contractor->id, 'disabled_at' => now()]);
        $this->get(self::URL.'?role=contractor_admin&status=disabled&page=2&contractor='.$contractor->id)
            ->assertOk()->assertViewHas('users', fn ($page) => $page->total() === 11 && $page->count() === 1);
    }

    public function test_inactive_contractor_blocks_access_and_dependency_blocks_deletion(): void
    {
        $contractor = Contractor::create(['company_name' => 'Example', 'status' => 'inactive']);
        $user = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $contractor->id]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->actingAs($user)->get('/dashboard')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->delete('/super-admin/contractors/'.$contractor->id)->assertSessionHas('operationError');
        $this->assertNull($contractor->refresh()->deleted_at);
    }
}
