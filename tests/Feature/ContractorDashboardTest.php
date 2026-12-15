<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\DeviceType;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ContractorDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/contractor/dashboard';

    public function test_two_pc_variants_with_noncanonical_keys_fill_only_the_pc_segment(): void
    {
        $company = Contractor::create(['company_name' => 'Two PC Fixture']);
        $admin = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $company->id]);
        $project = Project::create(['contractor_id' => $company->id, 'project_title' => 'PC Project', 'contract_number' => 'PC-2', 'agency' => 'Fixture']);
        foreach (['PC Low End', 'PC High End'] as $i => $name) {
            $type = DeviceType::forceCreate(['name' => $name, 'catalog_key' => 'imported-pc-'.$i, 'requires_computer_specs' => true]);
            $model = $type->models()->create(['brand' => 'Fixture', 'model_name' => $name]);
            $this->device($admin, $project, $model, 'PC-'.$i);
        }

        $this->actingAs($admin)->get(self::URL)->assertOk()
            ->assertViewHas('deviceCount', 2)
            ->assertViewHas('deviceGroups', ['Laptops' => 0, 'PCs' => 2, 'Printers' => 0, 'Projectors' => 0])
            ->assertSee('conic-gradient(#008069 0% 100%)', false);

        $other = DeviceType::forceCreate(['name' => 'Other Hardware Fixture', 'catalog_key' => 'other-hardware-fixture', 'requires_computer_specs' => false]);
        $this->device($admin, $project, $other->models()->create(['brand' => 'Fixture', 'model_name' => 'Other']), 'OTHER');
        $this->get(self::URL)->assertOk()->assertViewHas('deviceCount', 3)
            ->assertViewHas('deviceGroups', ['Laptops' => 0, 'PCs' => 2, 'Printers' => 0, 'Projectors' => 0, 'Uncategorized' => 1]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(self::URL)->assertRedirect(route('login'));
    }

    public function test_only_eligible_contractor_admin_accounts_can_access_dashboard(): void
    {
        $active = Contractor::create(['company_name' => 'Active company']);
        $inactive = Contractor::create(['company_name' => 'Inactive company', 'status' => 'inactive']);
        $deleted = Contractor::create(['company_name' => 'Archived company']);
        $deleted->delete();
        foreach ([
            ['role' => 'super_admin'], ['role' => 'user'], ['role' => null], ['role' => 'invalid'],
            ['role' => 'contractor_admin'],
            ['role' => 'contractor_admin', 'contractor_id' => $active->id, 'disabled_at' => now()],
            ['role' => 'contractor_admin', 'contractor_id' => $inactive->id],
            ['role' => 'contractor_admin', 'contractor_id' => $deleted->id],
        ] as $attributes) {
            $this->withSession([User::ACCESS_SESSION_KEY => null])
                ->actingAs(User::factory()->create($attributes))->get(self::URL)->assertForbidden();
        }
    }

    public function test_two_contractors_only_receive_their_own_eligible_projects_and_devices(): void
    {
        $this->seed(\Database\Seeders\DeviceTypeSeeder::class);
        $first = Contractor::create(['company_name' => 'First Company']);
        $second = Contractor::create(['company_name' => 'Second Company']);
        $firstAdmin = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $first->id]);
        $secondAdmin = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $second->id]);
        $otherProject = Project::create(['contractor_id' => $second->id, 'project_title' => 'Other Project', 'contract_number' => 'T2', 'agency' => 'Other Agency']);
        $project = Project::create(['contractor_id' => $first->id, 'project_title' => 'First Project', 'contract_number' => 'T1', 'agency' => 'First Agency']);
        foreach (DeviceType::orderBy('id')->get() as $type) {
            $model = $type->models()->create(['brand' => 'Sample', 'model_name' => 'Model '.$type->id]);
            $this->device($firstAdmin, $project, $model, 'FIRST-'.$type->id);
        }

        $model = DeviceModel::firstOrFail();
        $this->device($secondAdmin, $otherProject, $model, 'OTHER-SERIAL');
        $this->device($firstAdmin, $project, $model, 'ARCHIVED-SERIAL')->delete();
        $archivedProject = Project::create(['contractor_id' => $first->id, 'project_title' => 'Archived Project', 'contract_number' => 'T3', 'agency' => 'First Agency']);
        $this->device($firstAdmin, $archivedProject, $model, 'ARCHIVED-PROJECT-SERIAL');
        $archivedProject->delete();

        $this->actingAs($firstAdmin)->get(self::URL.'?contractor_id='.$second->id)
            ->assertOk()->assertViewHas('projectCount', 1)->assertViewHas('deviceCount', 7)
            ->assertViewHas('deviceGroups', ['Laptops' => 2, 'PCs' => 2, 'Printers' => 2, 'Projectors' => 1])
            ->assertViewHas('projects', fn ($items) => $items->pluck('id')->all() === [$project->id])
            ->assertSee('First Company')->assertSee('First Project')->assertDontSee('Other Project')
            ->assertDontSee('Other Company')->assertDontSee('OTHER-SERIAL')
            ->assertDontSee('ARCHIVED-SERIAL')->assertDontSee('ARCHIVED-PROJECT-SERIAL')
            ->assertDontSee('Recipient sample')->assertDontSee('0123456789')
            ->assertDontSee('/super-admin/users');
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($secondAdmin)->getJson(self::URL.'?contractor_id='.$first->id)
            ->assertOk()->assertViewHas('projectCount', 1)->assertViewHas('deviceCount', 1)
            ->assertSee('OTHER-SERIAL')->assertDontSee('First Project')->assertDontSee('FIRST-');

        $empty = Contractor::create(['company_name' => 'Empty Company']);
        $emptyAdmin = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $empty->id]);
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($emptyAdmin)->get(self::URL)
            ->assertOk()->assertViewHas('projectCount', 0)->assertViewHas('deviceCount', 0)
            ->assertSee('No projects have been registered for your company yet.')
            ->assertDontSee('First Project')->assertDontSee('Other Project');
    }

    public function test_sign_in_and_account_changes_follow_current_contractor(): void
    {
        $first = Contractor::create(['company_name' => 'Original company']);
        $second = Contractor::create(['company_name' => 'New company']);
        $account = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $first->id]);
        $this->withSession(['url.intended' => route('super-admin.users.index')])
            ->post('/login', ['email' => $account->email, 'password' => 'password'])->assertRedirect(self::URL);
        $this->get(self::URL)->assertOk()->assertSee('Original company')->assertViewHas('deviceCount', 0);
        $account->forceFill(['contractor_id' => $second->id])->save();
        Auth::forgetGuards();
        $this->get(self::URL)->assertRedirect(route('login'));
        $this->post('/login', ['email' => $account->email, 'password' => 'password'])->assertRedirect(self::URL);
        $this->get(self::URL)->assertOk()->assertSee('New company')->assertDontSee('Original company');
        $account->forceFill(['disabled_at' => now()])->save();
        Auth::forgetGuards();
        $this->get(self::URL)->assertForbidden();
        $account->forceFill(['disabled_at' => null])->save();
        $second->update(['status' => 'inactive']);
        Auth::forgetGuards();
        $this->get(self::URL)->assertForbidden();
        $second->update(['status' => 'active']);
        $this->post('/logout');
        $this->get(self::URL)->assertRedirect(route('login'));
        $this->post('/login', ['email' => $account->email, 'password' => 'password'])->assertRedirect(self::URL);
        $this->get(self::URL)->assertOk()->assertSee('New company')->assertDontSee('Original company');
    }

    public function test_regular_user_cannot_be_redirected_into_contractor_workspace(): void
    {
        $regular = User::factory()->create(['role' => 'user']);
        $this->withSession(['url.intended' => url(self::URL).'?contractor_id=1'])
            ->post('/login', ['email' => $regular->email, 'password' => 'password'])->assertRedirect('/user/dashboard');
    }

    public function test_existing_contractor_session_uses_the_contractor_workspace(): void
    {
        $contractor = Contractor::create(['company_name' => 'Company']);
        $account = User::factory()->unverified()->create(['role' => 'contractor_admin', 'contractor_id' => $contractor->id]);
        $this->actingAs($account)->get('/login')->assertRedirect(self::URL);
        $this->get('/dashboard')->assertRedirect(self::URL);
    }

    private function device(User $admin, Project $project, DeviceModel $model, string $serial): Device
    {
        return Device::forceCreate([
            'project_id' => $project->id, 'device_model_id' => $model->id, 'created_by' => $admin->id,
            'department' => 'ICT', 'recipient_name' => 'Recipient sample', 'contact_number' => '0123456789',
            'serial_number' => $serial, 'running_number' => $serial,
        ]);
    }
}
