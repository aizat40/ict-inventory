<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\DeviceType;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractorProjectsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/contractor/projects';

    public function test_every_project_endpoint_requires_an_eligible_contractor_admin(): void
    {
        $account = $this->admin('Active Company');
        $project = $this->project($account, 'Example');
        $inactive = Contractor::create(['company_name' => 'Inactive Company', 'status' => 'inactive']);
        $archived = Contractor::create(['company_name' => 'Archived Company']);
        $archived->delete();
        $requests = [
            ['GET', self::URL], ['GET', self::URL.'/'.$project->id],
            ['POST', self::URL], ['DELETE', self::URL.'/'.$project->id],
        ];
        foreach ($requests as [$method, $url]) {
            $this->call($method, $url)->assertRedirect(route('login'));
        }
        foreach ([
            ['role' => 'super_admin'], ['role' => 'user'], ['role' => null], ['role' => 'pending'],
            ['role' => 'contractor_admin'],
            ['role' => 'contractor_admin', 'contractor_id' => $account->contractor_id, 'disabled_at' => now()],
            ['role' => 'contractor_admin', 'contractor_id' => $inactive->id],
            ['role' => 'contractor_admin', 'contractor_id' => $archived->id],
        ] as $attributes) {
            $this->switchTo(User::factory()->create($attributes));
            foreach ($requests as [$method, $url]) {
                $this->call($method, $url)->assertForbidden();
            }
        }

        $this->switchTo($account)->get(self::URL)->assertOk();
    }

    public function test_directory_scopes_projects_options_counts_and_pagination_to_the_current_company(): void
    {
        $first = $this->admin('First Company');
        $second = $this->admin('Second Company');
        $foreign = $this->project($second, 'Foreign tender', 'Foreign Agency');
        $this->device($second, $foreign, 'FOREIGN');
        foreach (range(1, 11) as $number) {
            $own = $this->project($first, "Local tender $number", 'Local Agency');
        }
        $this->device($first, $own, 'LIVE');
        $this->device($first, $own, 'ARCHIVED')->delete();
        $archived = $this->project($first, 'Archived tender', 'Archived Agency');
        $this->device($first, $archived, 'ARCHIVED-PROJECT');
        $archived->delete();

        $query = '?q=Local&agency=Local+Agency&sort=oldest';
        $this->switchTo($first)->get(self::URL.$query.'&contractor_id='.$second->contractor_id)
            ->assertOk()->assertViewHas('totals', ['projects' => 11, 'agencies' => 1, 'devices' => 1])
            ->assertViewHas('projects', function ($page) {
                parse_str(parse_url($page->nextPageUrl(), PHP_URL_QUERY), $query);

                return $page->count() === 10 && $page->total() === 11
                    && $query === ['q' => 'Local', 'agency' => 'Local Agency', 'sort' => 'oldest', 'page' => '2'];
            })
            ->assertDontSee('Foreign Agency')->assertDontSee('Archived Agency');
        $this->get(self::URL.$query.'&page=2')->assertViewHas('projects', fn ($page) => $page->count() === 1)
            ->assertSee('Local tender 11')->assertDontSee('Foreign tender');
        $this->get(self::URL.'?q=Foreign')->assertViewHas('projects', fn ($page) => $page->total() === 0);
        $this->get(self::URL.'?q[]=Foreign&sort[]=title')->assertOk();
        $this->get(self::URL.'/'.$foreign->id)->assertNotFound();
        $this->delete(self::URL.'/'.$foreign->id)->assertNotFound();
        $this->assertNotSoftDeleted($foreign);
        $this->get(self::URL.'/'.$own->id)->assertOk()->assertSee('Local tender 11')->assertDontSee($first->email)
            ->assertDontSee('Edit Project')->assertDontSee('Recipient fixture');

        $this->switchTo($second)->get(self::URL)->assertOk()
            ->assertViewHas('totals', ['projects' => 1, 'agencies' => 1, 'devices' => 1])
            ->assertSee('Foreign tender')->assertDontSee('Local Agency');
    }

    public function test_creation_validates_and_records_server_derived_ownership_and_creator(): void
    {
        $first = $this->admin('First Company');
        $second = $this->admin('Second Company');
        $this->switchTo($first)->from(self::URL.'?mode=add')->post(self::URL)
            ->assertSessionHasErrors(['project_title', 'contract_number', 'agency']);
        $title = str_repeat('Long procurement title ', 100).'Complete ending';
        $fields = ['project_title' => $title, 'contract_number' => '0007/A-01', 'agency' => 'Test Agency'];
        $this->post(self::URL, $fields + ['contractor_id' => $second->contractor_id, 'created_by' => $second->id])
            ->assertRedirect(self::URL)->assertSessionHas('notice');
        $project = Project::sole();
        $this->assertSame($fields, $project->only(array_keys($fields)));
        $this->assertEquals($first->contractor_id, $project->contractor_id);
        $this->assertEquals($first->id, $project->created_by);
        $this->post(self::URL, array_replace($fields, ['contract_number' => '0007/a-01']))
            ->assertSessionHasErrors('contract_number');
        $this->get(self::URL.'/'.$project->id)->assertSee($title)->assertSee($first->name);
        $this->get('/contractor/dashboard')->assertViewHas('projectCount', 1)->assertSee('0007/A-01');

        $super = User::factory()->create(['role' => 'super_admin']);
        $this->switchTo($super)->get('/super-admin/projects/'.$project->id)->assertOk()->assertSee('First Company')->assertSee('0007/A-01');
        $this->get('/super-admin/dashboard')->assertOk()->assertViewHas('projectCount', 1)->assertSee('0007/A-01');
        $this->get('/super-admin/contractors/'.$first->contractor_id)->assertOk()
            ->assertViewHas('selectedProjects', 1)->assertSee('First Company');
        $this->patch('/super-admin/projects/'.$project->id, array_replace($fields, [
            'project_title' => 'Updated by Super Admin', 'contractor_id' => $first->contractor_id,
        ]))->assertRedirect('/super-admin/projects');
        $this->assertSame('Updated by Super Admin', $project->fresh()->project_title);

        $project->delete();
        $this->switchTo($first)->post(self::URL, $fields)->assertSessionHasErrors('contract_number');
        $this->switchTo($second)->post(self::URL, $fields)->assertSessionHas('notice');
    }

    public function test_invalid_field_types_return_to_the_form_with_validation_errors(): void
    {
        $admin = $this->admin('Test Company');
        $fields = ['project_title' => ['Invalid'], 'contract_number' => ['Invalid'], 'agency' => ['Invalid']];

        $this->switchTo($admin)->followingRedirects()->post(self::URL, $fields)
            ->assertOk()->assertSee('Add Project')->assertSee('Review the highlighted fields');

        $super = User::factory()->create(['role' => 'super_admin']);
        $this->switchTo($super)->followingRedirects()
            ->from('/super-admin/projects?mode=add')
            ->post('/super-admin/projects', $fields + ['contractor_id' => $admin->contractor_id])
            ->assertOk()->assertSee('Add Project')->assertSee('Review the highlighted fields');
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_deletion_protects_active_and_archived_hardware_and_access_assignments(): void
    {
        $admin = $this->admin('Test Company');
        $active = $this->project($admin, 'Active hardware');
        $archived = $this->project($admin, 'Archived hardware');
        $assigned = $this->project($admin, 'Assigned project');
        $eligible = $this->project($admin, 'Eligible project');
        $this->device($admin, $active, 'ACTIVE');
        $this->device($admin, $archived, 'ARCHIVED')->delete();
        $regular = User::factory()->create(['role' => 'user']);
        $assigned->assignedUsers()->attach($regular->id, ['assigned_by' => $admin->id]);
        $this->switchTo($admin)->get(self::URL.'/'.$assigned->id.'?mode=delete')->assertSee('Assigned project')->assertDontSee($regular->name);

        foreach ([$active, $archived, $assigned] as $project) {
            $url = self::URL.'/'.$project->id;
            $this->from($url.'?mode=delete')->delete($url)->assertSessionHas('operationError');
            $this->assertNotSoftDeleted($project);
        }
        $this->assertDatabaseCount('devices', 2);
        $this->assertDatabaseCount('user_project_access', 1);
        $this->delete(self::URL.'/'.$eligible->id)->assertRedirect(self::URL)->assertSessionHas('notice');
        $this->assertSoftDeleted($eligible);
        $this->get(self::URL.'/'.$eligible->id)->assertNotFound();
        $this->get(self::URL)->assertDontSee('Eligible project');
        $this->get('/contractor/dashboard')->assertViewHas('projectCount', 3)->assertDontSee('Eligible project');

        $super = User::factory()->create(['role' => 'super_admin']);
        $this->switchTo($super)->get('/super-admin/dashboard')->assertViewHas('projectCount', 3);
        $this->get('/super-admin/contractors/'.$admin->contractor_id)->assertViewHas('selectedProjects', 3);
    }

    public function test_project_creator_cannot_remove_their_account_while_attribution_is_retained(): void
    {
        $admin = $this->admin('Test Company');
        $this->project($admin, 'Archived attribution')->delete();

        $this->switchTo($admin);
        \Livewire\Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'password')->call('deleteUser')->assertHasErrors('password');
        $this->assertNotNull($admin->fresh());
    }

    public function test_contractor_cannot_update_own_or_foreign_projects_by_any_registered_action(): void
    {
        $admin = $this->admin('Test Company');
        $other = $this->admin('Other Company');
        foreach ([$this->project($admin, 'Own'), $this->project($other, 'Foreign')] as $project) {
            $fields = ['project_title' => 'Tampered', 'contractor_id' => $other->contractor_id];
            $url = self::URL.'/'.$project->id;
            $this->switchTo($admin)->patch($url, $fields)->assertMethodNotAllowed();
            $this->put($url, $fields)->assertMethodNotAllowed();
            $this->post($url, ['_method' => 'PATCH'] + $fields)->assertMethodNotAllowed();
            $this->patch('/super-admin/projects/'.$project->id, $fields)->assertForbidden();
            $this->assertEquals($project->only('project_title', 'contractor_id'), $project->fresh()->only('project_title', 'contractor_id'));
        }
    }

    private function switchTo(User $account): static
    {
        return $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($account);
    }

    private function admin(string $name): User
    {
        return User::factory()->create([
            'role' => 'contractor_admin',
            'contractor_id' => Contractor::create(['company_name' => $name])->id,
        ]);
    }

    private function project(User $account, string $title, string $agency = 'Agency fixture'): Project
    {
        return Project::forceCreate([
            'contractor_id' => $account->contractor_id, 'created_by' => $account->id,
            'project_title' => $title, 'contract_number' => $title, 'agency' => $agency,
        ]);
    }

    private function device(User $account, Project $project, string $serial): Device
    {
        $model = DeviceModel::first();
        if ($model === null) {
            $this->seed(\Database\Seeders\DeviceTypeSeeder::class);
            $model = DeviceType::firstOrFail()->models()->create(['brand' => 'Fixture', 'model_name' => 'Test Model']);
        }

        return Device::forceCreate([
            'project_id' => $project->id, 'device_model_id' => $model->id, 'created_by' => $account->id,
            'department' => 'ICT', 'recipient_name' => 'Recipient fixture', 'contact_number' => '0000',
            'serial_number' => $serial, 'running_number' => $serial,
        ]);
    }
}
