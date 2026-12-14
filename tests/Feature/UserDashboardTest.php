<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_signs_in_and_sees_the_empty_dashboard(): void
    {
        $this->get('/user/dashboard')->assertRedirect('/login');
        $user = User::factory()->create(['role' => 'user']);
        $this->withSession(['url.intended' => url('/super-admin/dashboard')])
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/user/dashboard');
        $this->get('/user/dashboard')->assertOk()->assertViewHas('projectCount', 0)
            ->assertViewHas('deviceCount', 0)->assertSee('No projects are currently assigned to your account.');
        $this->get('/dashboard')->assertRedirect('/user/dashboard');
        $this->post('/logout');
        $this->get('/user/dashboard')->assertRedirect('/login');
    }

    public function test_effective_assignments_scope_projects_devices_and_revocation(): void
    {
        $this->seed([\Database\Seeders\DeviceTypeSeeder::class, \Database\Seeders\DeviceModelSeeder::class]);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $model = DeviceModel::where('model_name', 'Latitude 5430')->firstOrFail();
        foreach (['Visible One', 'Visible Two', 'Unassigned Secret', 'Inactive Secret'] as $index => $title) {
            $company = Contractor::create(['company_name' => 'Fixture Company '.$index, 'status' => $index === 3 ? 'inactive' : 'active']);
            $project = Project::create(['contractor_id' => $company->id, 'project_title' => $title, 'agency' => 'Fixture', 'contract_number' => '0001']);
            if ($index !== 2) {
                $project->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);
            }
            Device::forceCreate([
                'project_id' => $project->id, 'device_model_id' => $model->id, 'created_by' => $admin->id,
                'department' => 'Fixture', 'recipient_name' => 'Sensitive recipient', 'contact_number' => '012345678',
                'running_number' => '0001', 'serial_number' => $title,
            ]);
            if ($index === 0) {
                $first = $project;
            }
        }
        $this->actingAs($user)->get('/user/dashboard?user_id='.$admin->id.'&project_id='.$project->id)
            ->assertOk()->assertViewHas('projectCount', 2)->assertViewHas('deviceCount', 2)
            ->assertViewHas('deviceGroups', ['Laptops' => 2, 'PCs' => 0, 'Printers' => 0, 'Projectors' => 0])
            ->assertSee('Visible One')->assertSee('Visible Two')->assertDontSee('Unassigned Secret')
            ->assertDontSee('Inactive Secret')->assertDontSee('Sensitive recipient')->assertDontSee('012345678');
        $other = User::factory()->create(['role' => 'user']);
        $first->assignedUsers()->attach($other->id, ['assigned_by' => $admin->id]);
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($other)
            ->get('/user/dashboard')->assertViewHas('projectCount', 1)->assertDontSee('Visible Two');
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($user);
        $first->assignedUsers()->detach($user->id);
        $this->get('/user/dashboard')->assertOk()->assertViewHas('deviceCount', 1)->assertDontSee('Visible One');
        $this->post('/contractor/projects')->assertForbidden();
        $this->post('/super-admin/devices')->assertForbidden();
        $first->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);
        $this->get('/user/dashboard')->assertViewHas('deviceCount', 2);
        $first->devices()->firstOrFail()->delete();
        $this->get('/user/dashboard')->assertViewHas('projectCount', 2)->assertViewHas('deviceCount', 1);
        $first->delete();
        $this->get('/user/dashboard')->assertViewHas('projectCount', 1)->assertDontSee('Visible One');
        $user->forceFill(['disabled_at' => now()])->save();
        $this->get('/user/dashboard')->assertForbidden();
    }

    public function test_every_catalog_type_contributes_to_its_hardware_group(): void
    {
        $this->seed(\Database\Seeders\DeviceTypeSeeder::class);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $company = Contractor::create(['company_name' => 'Catalog fixture']);
        $project = Project::create([
            'contractor_id' => $company->id, 'project_title' => 'Catalog project',
            'agency' => 'Fixture', 'contract_number' => '001',
        ]);
        $project->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);
        foreach (\App\Models\DeviceType::all() as $type) {
            $model = $type->models()->create(['brand' => 'Test', 'model_name' => 'Fixture '.$type->id]);
            Device::forceCreate([
                'project_id' => $project->id, 'device_model_id' => $model->id, 'created_by' => $admin->id,
                'department' => 'Fixture', 'recipient_name' => 'Fixture', 'contact_number' => '12345',
                'running_number' => '00'.$type->id, 'serial_number' => '100'.$type->id,
            ]);
        }
        $this->actingAs($user)->getJson('/user/dashboard')->assertOk()
            ->assertViewHas('deviceCount', 7)
            ->assertViewHas('deviceGroups', ['Laptops' => 2, 'PCs' => 2, 'Printers' => 2, 'Projectors' => 1])
            ->assertViewHas('recentDevices', fn ($devices) => $devices->count() === 5);
    }

    public function test_only_active_accounts_with_the_regular_role_are_allowed(): void
    {
        $contractor = Contractor::create(['company_name' => 'Active fixture']);
        foreach ([
            ['role' => null], ['role' => 'invalid'], ['role' => 'super_admin'],
            ['role' => 'contractor_admin', 'contractor_id' => $contractor->id],
            ['role' => 'user', 'disabled_at' => now()],
        ] as $attributes) {
            $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs(User::factory()->create($attributes))
                ->get('/user/dashboard')->assertForbidden();
        }
    }
}
