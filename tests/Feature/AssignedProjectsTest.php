<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignedProjectsTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_details_and_filters_recheck_effective_assignments(): void
    {
        $this->get('/user/projects')->assertRedirect('/login');
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $own = $this->project('Authorized');
        $other = $this->project('Private');
        $own->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);
        $this->actingAs($admin)->get('/user/projects')->assertForbidden();
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($user);
        $this->get('/user/projects?user_id='.$admin->id)->assertOk()->assertSee('Authorized Contractor')->assertDontSee('Private');
        $this->get('/user/projects?q=Authorized+Contractor')->assertOk()->assertSee('1 project found');
        $this->get('/user/projects?contractor='.$other->contractor_id)->assertOk()->assertSee('No projects match');
        $this->get('/user/projects/'.$other->id)->assertNotFound();
        $this->get('/user/projects/'.$own->id)->assertOk()->assertSee('View project and register assets')->assertSee('Register Asset')->assertSee('Printer Colour');
        $this->patch('/user/projects/'.$own->id)->assertMethodNotAllowed();
        $this->post('/contractor/projects')->assertForbidden();
        $this->get('/user/dashboard')->assertSee('View All Projects');
        $own->assignedUsers()->detach($user->id);
        $this->get('/user/projects/'.$own->id)->assertNotFound();
        $this->get('/user/projects')->assertOk()->assertSee('No projects are currently assigned to your account.')->assertDontSee('Authorized Contractor');
    }

    public function test_pagination_and_hardware_totals_exclude_unassigned_and_archived_records(): void
    {
        $this->seed(\Database\Seeders\DeviceTypeSeeder::class);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $own = $this->project('Authorized');
        $own->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);
        foreach (range(1, 11) as $number) {
            $project = Project::create([
                'project_title' => "Record $number", 'agency' => $own->agency,
                'contractor_id' => $own->contractor_id, 'contract_number' => "TEST-$number",
            ]);
            $project->assignedUsers()->attach($number === 11 ? $other->id : $user->id, ['assigned_by' => $admin->id]);
        }
        foreach (\App\Models\DeviceType::all() as $type) {
            $model = $type->models()->create(['brand' => 'Test', 'model_name' => "Type $type->id"]);
            \App\Models\Device::forceCreate([
                'project_id' => $own->id, 'device_model_id' => $model->id, 'created_by' => $admin->id,
                'department' => 'Fixture', 'recipient_name' => 'Private Person', 'contact_number' => '00000001',
                'running_number' => "R-$type->id", 'serial_number' => "S-$type->id",
            ]);
        }
        $archived = $own->devices()->firstOrFail()->replicate();
        $archived->running_number = 'ARCHIVED';
        $archived->save();
        $archived->delete();
        $this->actingAs($user)->get('/user/projects?sort=devices')->assertOk()
            ->assertViewHas('deviceCount', 7)
            ->assertViewHas('projects', fn ($page) => $page->count() === 10 && $page->total() === 11 && $page->first()->is($own))
            ->assertDontSee('Record 11')->assertSee('sort=devices');
        $this->get('/user/projects?sort=devices&page=2')
            ->assertViewHas('projects', fn ($page) => $page->count() === 1);
        $this->get('/user/projects/'.$own->id)->assertOk()
            ->assertViewHas('groups', ['Laptops' => 2, 'PCs' => 2, 'Printers' => 2, 'Projectors' => 1])
            ->assertViewHas('counts', fn ($counts) => count($counts) === 7 && array_sum($counts) === 7)
            ->assertDontSee('Private Person')->assertDontSee('00000001');
        $own->contractor()->update(['status' => 'inactive']);
        $this->get('/user/projects/'.$own->id)->assertNotFound();
        $this->get('/user/projects')->assertViewHas('deviceCount', 0);
    }

    private function project(string $name): Project
    {
        return Project::create([
            'contractor_id' => Contractor::create(['company_name' => $name.' Contractor'])->id,
            'project_title' => $name.' Project', 'agency' => $name.' Agency', 'contract_number' => '0001',
        ]);
    }
}
