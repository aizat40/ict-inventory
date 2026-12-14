<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    private const DIRECTORY_URL = '/super-admin/projects';

    private function admin(): User
    {
        return User::factory()->create(['role' => 'super_admin']);
    }

    private function contractor(string $name = 'Ariz Digital Sdn Bhd', string $status = 'active'): Contractor
    {
        return Contractor::create(['company_name' => $name, 'status' => $status]);
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(self::DIRECTORY_URL)->assertRedirect(route('login'));
        $this->post(self::DIRECTORY_URL, [])->assertRedirect(route('login'));
    }

    public function test_unauthorized_accounts_are_denied_at_every_endpoint(): void
    {
        $url = self::DIRECTORY_URL;
        $contractor = $this->contractor();
        $project = Project::create([
            'contractor_id' => $contractor->id, 'project_title' => 'Guarded project',
            'contract_number' => 'CN-001', 'agency' => 'Agency A',
        ]);

        foreach ([
            ['role' => 'contractor_admin'],
            ['role' => 'user'],
            ['role' => null],
            ['role' => 'invalid'],
            ['role' => 'super_admin', 'disabled_at' => now()],
        ] as $attributes) {
            $this->actingAs(User::factory()->create($attributes));
            foreach ([
                ['GET', $url], ['GET', "$url/{$project->id}"], ['POST', $url],
                ['PUT', "$url/{$project->id}"], ['PATCH', "$url/{$project->id}"], ['DELETE', "$url/{$project->id}"],
            ] as [$method, $uri]) {
                $this->call($method, $uri, [
                    'contractor_id' => $contractor->id, 'project_title' => 'Unauthorized',
                    'contract_number' => 'CN-002', 'agency' => 'Agency B',
                ])->assertForbidden();
            }
        }

        $this->assertSame(1, Project::count());
        $this->assertNull(Project::sole()->deleted_at);
    }

    public function test_super_admin_cannot_be_created_without_contractor(): void
    {
        $this->actingAs($this->admin())
            ->post(self::DIRECTORY_URL, ['project_title' => 'No contractor', 'contract_number' => 'X', 'agency' => 'Y'])
            ->assertSessionHasErrors('contractor_id');
    }

    public function test_admin_registers_a_project_with_system_fields_derived_server_side(): void
    {
        $admin = $this->admin();
        $contractor = $this->contractor();
        $this->actingAs($admin);

        $this->get(self::DIRECTORY_URL)->assertOk()->assertSee('No projects registered yet');

        $longTitle = 'Perkhidmatan '.str_repeat('Sokongan Teknikal ', 200).'ICT';
        $this->post(self::DIRECTORY_URL, [
            'contractor_id' => $contractor->id,
            'project_title' => "  $longTitle  ",
            'contract_number' => '  JKR/IP/2026/000123  ',
            'agency' => '  Jabatan   Teknologi  Maklumat ',
            'created_by' => 9999,
            'created_at' => '2000-01-01 00:00:00',
        ])->assertRedirect(self::DIRECTORY_URL)->assertSessionHasNoErrors();

        $project = Project::sole();
        $this->assertSame($admin->id, $project->created_by);
        $this->assertSame($longTitle, $project->project_title);
        $this->assertSame('JKR/IP/2026/000123', $project->contract_number);
        $this->assertSame('Jabatan Teknologi Maklumat', $project->agency);
        $this->assertNotSame('2000-01-01 00:00:00', $project->created_at->toDateTimeString());

        $this->get(self::DIRECTORY_URL)->assertOk()->assertSee('JKR/IP/2026/000123')
            ->assertSee('Ariz Digital Sdn Bhd')->assertSee('Jabatan Teknologi Maklumat')
            ->assertViewHas('totals', fn (array $totals) => $totals['projects'] === 1 && $totals['contractors'] === 1 && $totals['agencies'] === 1 && $totals['devices'] === 0);
    }

    public function test_required_fields_and_contractor_eligibility_are_enforced(): void
    {
        $this->actingAs($this->admin());
        $inactive = $this->contractor('Inactive Contractor', 'inactive');
        $deleted = $this->contractor('Deleted Contractor');
        $deleted->delete();

        $this->post(self::DIRECTORY_URL, [])->assertSessionHasErrors(['contractor_id', 'project_title', 'contract_number', 'agency']);
        $this->post(self::DIRECTORY_URL, [
            'contractor_id' => 99999, 'project_title' => 'Invalid', 'contract_number' => 'C-1', 'agency' => 'A',
        ])->assertSessionHasErrors('contractor_id');
        foreach ([$inactive, $deleted] as $contractor) {
            $this->post(self::DIRECTORY_URL, [
                'contractor_id' => $contractor->id, 'project_title' => 'Ineligible',
                'contract_number' => 'C-1', 'agency' => 'A',
            ])->assertSessionHasErrors('contractor_id');
        }
        $this->post(self::DIRECTORY_URL, [
            'contractor_id' => $this->contractor()->id, 'project_title' => str_repeat('a', 5001),
            'contract_number' => str_repeat('1', 151), 'agency' => str_repeat('b', 256),
        ])->assertSessionHasErrors(['project_title', 'contract_number', 'agency']);
        $this->assertSame(0, Project::count());
    }

    public function test_contract_number_is_unique_per_contractor_including_deleted_records(): void
    {
        $this->actingAs($this->admin());
        $first = $this->contractor('First Contractor');
        $second = $this->contractor('Second Contractor');

        $payload = ['contractor_id' => $first->id, 'project_title' => 'Road upgrade', 'contract_number' => 'ABC/001', 'agency' => 'JKR'];
        $this->post(self::DIRECTORY_URL, $payload)->assertSessionHasNoErrors();
        $this->post(self::DIRECTORY_URL, ['contract_number' => 'abc/001'] + $payload)
            ->assertSessionHasErrors('contract_number');
        $this->post(self::DIRECTORY_URL, ['contractor_id' => $second->id] + $payload)->assertSessionHasNoErrors();
        $this->assertSame(2, Project::count());
        $this->assertSame(3, Project::query()->where('contract_number', 'ABC/001')->count() + 1);

        Project::query()->where('contractor_id', $first->id)->firstOrFail()->delete();
        $this->post(self::DIRECTORY_URL, $payload)->assertSessionHasErrors('contract_number');
    }

    public function test_update_keeps_values_and_requires_ownership_confirmation(): void
    {
        $this->actingAs($this->admin());
        $owner = $this->contractor('Owner Contractor');
        $other = $this->contractor('Other Contractor');
        $project = Project::create([
            'contractor_id' => $owner->id, 'project_title' => 'Original title',
            'contract_number' => 'CN-1', 'agency' => 'Original Agency',
        ]);

        $this->get(self::DIRECTORY_URL."/{$project->id}")->assertOk()->assertSee('Original title');
        $this->patch(self::DIRECTORY_URL."/{$project->id}", [
            'contractor_id' => $owner->id, 'project_title' => 'Updated title',
            'contract_number' => 'CN-1', 'agency' => 'Updated Agency',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Updated title', $project->refresh()->project_title);
        $this->assertSame('Updated Agency', $project->agency);

        $this->patch(self::DIRECTORY_URL."/{$project->id}", [
            'contractor_id' => $other->id, 'project_title' => 'Updated title',
            'contract_number' => 'CN-1', 'agency' => 'Updated Agency',
        ])->assertSessionHasErrors('confirm_ownership_change');
        $this->assertSame($owner->id, $project->refresh()->contractor_id);

        $this->patch(self::DIRECTORY_URL."/{$project->id}", [
            'contractor_id' => $other->id, 'project_title' => 'Updated title',
            'contract_number' => 'CN-1', 'agency' => 'Updated Agency', 'confirm_ownership_change' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame($other->id, $project->refresh()->contractor_id);

        $this->patch(self::DIRECTORY_URL."/{$project->id}", [
            'contractor_id' => $this->contractor('Inactive Target', 'inactive')->id,
            'project_title' => 'Updated title', 'contract_number' => 'CN-1', 'agency' => 'Updated Agency',
            'confirm_ownership_change' => '1',
        ])->assertSessionHasErrors('contractor_id');
    }

    public function test_soft_delete_is_blocked_when_dependent_records_exist(): void
    {
        $this->actingAs($this->admin());
        $contractor = $this->contractor();
        $project = Project::create([
            'contractor_id' => $contractor->id, 'project_title' => 'With devices',
            'contract_number' => 'CN-9', 'agency' => 'Agency',
        ]);
        $other = Project::create([
            'contractor_id' => $contractor->id, 'project_title' => 'Free project',
            'contract_number' => 'CN-10', 'agency' => 'Agency',
        ]);

        $this->seed([\Database\Seeders\DeviceTypeSeeder::class, \Database\Seeders\DeviceModelSeeder::class]);
        \App\Models\Device::forceCreate([
            'project_id' => $project->id, 'device_model_id' => \App\Models\DeviceModel::firstOrFail()->id,
            'created_by' => auth()->id(), 'department' => 'ICT', 'recipient_name' => 'Example Recipient',
            'contact_number' => '0123456789', 'serial_number' => 'S-1', 'running_number' => '001',
        ]);

        $this->delete(self::DIRECTORY_URL."/{$project->id}")->assertSessionHas('operationError');
        $this->assertNull($project->refresh()->deleted_at);

        $this->patch(self::DIRECTORY_URL."/{$project->id}", [
            'contractor_id' => $this->contractor('Transfer Target')->id,
            'project_title' => 'With devices', 'contract_number' => 'CN-9', 'agency' => 'Agency',
            'confirm_ownership_change' => '1',
        ])->assertSessionHasErrors('contractor_id');
        $this->assertSame($contractor->id, $project->refresh()->contractor_id);

        $this->delete(self::DIRECTORY_URL."/{$other->id}")->assertRedirect(self::DIRECTORY_URL);
        $this->assertSoftDeleted($other);
        $this->get(self::DIRECTORY_URL)->assertDontSee('Free project');
        $this->get(self::DIRECTORY_URL."/{$other->id}")->assertNotFound();
    }

    public function test_search_filters_sorting_and_pagination(): void
    {
        $this->actingAs($this->admin());
        $alpha = $this->contractor('Alpha Supply Sdn Bhd');
        $beta = $this->contractor('Beta Supply Sdn Bhd');
        foreach (range(1, 9) as $number) {
            Project::create([
                'contractor_id' => $alpha->id, 'project_title' => "Alpha project $number",
                'contract_number' => "ALP-$number", 'agency' => 'Jabatan A',
            ]);
        }
        Project::create(['contractor_id' => $beta->id, 'project_title' => 'Beta project', 'contract_number' => 'BET-1', 'agency' => 'Jabatan B']);

        $this->get(self::DIRECTORY_URL.'?q=Alpha')->assertOk()
            ->assertViewHas('projects', fn ($page) => $page->total() === 9 && $page->count() === 9)
            ->assertDontSee('Beta project');
        $this->get(self::DIRECTORY_URL.'?contractor='.$beta->id)->assertOk()
            ->assertViewHas('projects', fn ($page) => $page->total() === 1 && $page->first()->contract_number === 'BET-1');
        $this->get(self::DIRECTORY_URL.'?q=Jabatan+B')->assertOk()
            ->assertViewHas('projects', fn ($page) => $page->total() === 1);
        $this->get(self::DIRECTORY_URL.'?q=ALP-3')->assertOk()
            ->assertViewHas('projects', fn ($page) => $page->total() === 1);
        $this->get(self::DIRECTORY_URL.'?agency=Jabatan+B')->assertOk()
            ->assertViewHas('projects', fn ($page) => $page->total() === 1);
        $this->get(self::DIRECTORY_URL.'?page=2')->assertOk()
            ->assertViewHas('projects', fn ($page) => $page->total() === 10 && $page->count() === 0);
        $this->get(self::DIRECTORY_URL.'?sort=title')->assertOk()
            ->assertViewHas('projects', fn ($page) => $page->first()->project_title === 'Alpha project 1');
        $this->get(self::DIRECTORY_URL.'?sort=contract')->assertOk()
            ->assertViewHas('projects', fn ($page) => $page->first()->contract_number === 'ALP-1');
        $this->get(self::DIRECTORY_URL.'?q[]=x&contractor[]=1')->assertOk()->assertViewHas('term', '');
    }

    public function test_agency_dropdown_uses_first_active_label_and_filters_normalized_values(): void
    {
        $this->actingAs($this->admin())->get(self::DIRECTORY_URL)
            ->assertOk()->assertViewHas('agencyOptions', fn ($options) => $options->isEmpty());

        $owner = $this->contractor();
        foreach ([
            ['Archived', 'AGENCY A', '2026-01-01'],
            ['First active', '  Agency A  ', '2026-01-02'],
            ['Same timestamp', 'agency a', '2026-01-02'],
            ['Later active', 'AGENCY A', '2026-01-03'],
            ['Other project', 'Agency B', '2026-01-04'],
        ] as [$title, $agency, $created]) {
            $project = Project::forceCreate([
                'contractor_id' => $owner->id, 'project_title' => $title, 'contract_number' => $title,
                'agency' => $agency, 'created_at' => $created,
            ]);
            if ($title === 'Archived') {
                $project->delete();
            }
        }

        $this->get(self::DIRECTORY_URL.'?agency=Agency+A')
            ->assertOk()
            ->assertViewHas('agencyOptions', fn ($options) => $options->all() === ['Agency A', 'Agency B'])
            ->assertViewHas('projects', fn ($projects) => $projects->total() === 3);
    }

    public function test_contractor_and_dashboard_integrations_use_actual_counts(): void
    {
        $this->actingAs($this->admin());
        $contractor = $this->contractor('Integration Contractor');
        Project::create(['contractor_id' => $contractor->id, 'project_title' => 'One', 'contract_number' => 'A-1', 'agency' => 'Agency']);
        Project::create(['contractor_id' => $contractor->id, 'project_title' => 'Two', 'contract_number' => 'A-2', 'agency' => 'Agency']);

        $this->get('/super-admin/dashboard')->assertOk()
            ->assertViewHas('projectCount', 2)
            ->assertViewHas('recentProjects', fn ($projects) => $projects->count() === 2 && $projects->first()->project_title === 'Two')
            ->assertSee('Two');
        $this->get('/super-admin/contractors')->assertOk()->assertSee('Integration Contractor');
        $this->assertSame(2, Contractor::withCount('projects')->findOrFail($contractor->id)->projects_count);

        $this->delete('/super-admin/contractors/'.$contractor->id)->assertSessionHas('operationError');
        $this->assertNull($contractor->refresh()->deleted_at);
    }

    public function test_project_view_renders_zero_when_no_devices_exist(): void
    {
        $this->actingAs($this->admin());
        $contractor = $this->contractor();
        $project = Project::create(['contractor_id' => $contractor->id, 'project_title' => 'No inventory', 'contract_number' => 'N-1', 'agency' => 'Agency']);
        $this->get(self::DIRECTORY_URL."/{$project->id}")->assertOk()
            ->assertViewHas('totals', fn (array $totals) => $totals['devices'] === 0)
            ->assertSee('Contractor information');
    }
}
