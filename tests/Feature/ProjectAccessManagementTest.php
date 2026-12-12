<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Device;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectAccessManagementTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/super-admin/project-access';

    public function test_admin_endpoints_deny_other_roles(): void
    {
        $this->get(self::URL)->assertRedirect(route('login'));
        foreach (['user', 'contractor_admin', null, 'invalid'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(self::URL)->assertForbidden();
            $this->get(self::URL.'/1/projects')->assertForbidden();
            $this->patch(self::URL.'/1')->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => 'super_admin', 'disabled_at' => now()]))
            ->get(self::URL)->assertForbidden();
    }

    public function test_atomic_deltas_preserve_hidden_assignments_and_reject_stale_writes(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($admin);
        $first = $this->project('First');
        $other = $this->project('Other');
        $revision = $this->get(self::URL.'?user='.$user->id)->assertOk()->viewData('revision');

        $this->patchJson(self::URL.'/'.$user->id, ['revision' => $revision, 'grant' => [$first->id, 999]])
            ->assertUnprocessable();
        $this->assertDatabaseCount('user_project_access', 0);
        $next = $this->patchJson(self::URL.'/'.$user->id, ['revision' => $revision, 'grant' => [$first->id], 'assigned_by' => $user->id])
            ->assertOk()->json('revision');

        $original = DB::table('user_project_access')->first();
        $this->assertEquals($admin->id, $original->assigned_by);
        $this->patchJson(self::URL.'/'.$user->id, ['revision' => $revision, 'grant' => [$other->id]])->assertConflict();
        $final = $this->patchJson(self::URL.'/'.$user->id, ['revision' => $next, 'grant' => [$other->id]])
            ->assertOk()->json('revision');
        $this->assertEquals($original, DB::table('user_project_access')->where('project_id', $first->id)->first());
        $this->assertSame(2, Project::visibleTo($user)->count());
        $this->patchJson(self::URL.'/'.$user->id, ['revision' => $final, 'revoke' => [$first->id]])->assertOk();
        $this->assertFalse(Project::visibleTo($user)->whereKey($first)->exists());
        $this->assertTrue(Project::visibleTo($user)->whereKey($other)->exists());
    }

    public function test_effective_access_respects_status_and_role_changes(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $project = $this->project('Example');
        $this->actingAs($admin);
        $this->assertSame(0, Project::visibleTo($user)->count());
        $this->assertSame(0, Device::visibleTo($user)->count());
        $user->assignedProjects()->attach($project->id, ['assigned_by' => $admin->id]);
        $this->assertSame(1, Project::visibleTo($user)->count());
        $project->contractor->update(['status' => 'inactive']);
        $this->assertSame(0, Project::visibleTo($user)->count());
        $this->assertDatabaseCount('user_project_access', 1);
        $this->get('/super-admin/projects/'.$project->id)->assertOk()->assertSee('Assigned Regular Users');
        $this->delete('/super-admin/projects/'.$project->id)->assertSessionHas('operationError');
        $this->get('/super-admin/users/'.$user->id)->assertOk()->assertSee('Manage Project Access');
        $this->patch('/super-admin/users/'.$user->id, [
            'name' => $user->name, 'email' => $user->email, 'status' => 'active', 'role' => 'super_admin',
            'confirm_super_admin' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('user_project_access', 0);
    }

    public function test_disabled_users_and_ineligible_projects_reject_grants(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $disabled = User::factory()->create(['role' => 'user', 'disabled_at' => now()]);
        $regular = User::factory()->create(['role' => 'user']);
        $this->actingAs($admin);
        $project = $this->project('Active');
        $disabledRevision = $this->get(self::URL.'?user='.$disabled->id)->assertOk()->viewData('revision');
        $this->patchJson(self::URL.'/'.$disabled->id, ['revision' => $disabledRevision, 'grant' => [$project->id]])
            ->assertUnprocessable();
        $this->patchJson(self::URL.'/'.$admin->id, ['revision' => $disabledRevision, 'grant' => [$project->id]])
            ->assertNotFound();
        $revision = $this->get(self::URL.'?user='.$regular->id)->assertOk()->viewData('revision');
        $project->contractor->update(['status' => 'inactive']);
        $this->patchJson(self::URL.'/'.$regular->id, ['revision' => $revision, 'grant' => [$project->id]])
            ->assertUnprocessable();
        $project->delete();
        $this->patchJson(self::URL.'/'.$regular->id, ['revision' => $revision, 'grant' => [$project->id]])
            ->assertUnprocessable();
        $this->assertDatabaseCount('user_project_access', 0);
    }

    public function test_device_read_queries_follow_live_project_assignments(): void
    {
        $this->seed([\Database\Seeders\DeviceTypeSeeder::class, \Database\Seeders\DeviceModelSeeder::class]);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $regular = User::factory()->create(['role' => 'user']);
        $first = $this->project('First');
        $second = $this->project('Second');
        foreach ([$first, $second] as $project) {
            Device::forceCreate(['project_id' => $project->id, 'device_model_id' => \App\Models\DeviceModel::firstOrFail()->id,
                'created_by' => $admin->id, 'department' => 'ICT', 'recipient_name' => 'Test Recipient',
                'contact_number' => '0123456789', 'serial_number' => 'TEST-'.$project->id, 'running_number' => '001']);
        }

        $this->assertSame(0, Device::visibleTo($regular)->count());
        $regular->assignedProjects()->attach($first->id, ['assigned_by' => $admin->id]);
        $this->assertSame($first->id, Device::visibleTo($regular)->sole()->project_id);
        $this->assertSame(2, Device::visibleTo($admin)->count());
        $regular->assignedProjects()->detach($first->id);
        $this->assertSame(0, Device::visibleTo($regular)->count());
        $this->assertDatabaseCount('devices', 2);
    }

    public function test_save_rechecks_actor_role_against_database(): void
    {
        $actor = User::factory()->create(['role' => 'super_admin']);
        $regular = User::factory()->create(['role' => 'user']);
        $project = $this->project('Test');
        $this->actingAs($actor);
        $revision = $this->get(self::URL.'?user='.$regular->id)->assertOk()->viewData('revision');
        User::whereKey($actor->id)->update(['role' => 'user']);

        $this->patchJson(self::URL.'/'.$regular->id, ['revision' => $revision, 'grant' => [$project->id]])
            ->assertForbidden();
        $this->assertDatabaseCount('user_project_access', 0);
    }

    private function project(string $name): Project
    {
        $contractor = Contractor::create(['company_name' => $name.' company']);
        return Project::create(['contractor_id' => $contractor->id, 'project_title' => $name, 'contract_number' => '001', 'agency' => 'Agency']);
    }
}
