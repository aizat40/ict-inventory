<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\User;
use Database\Seeders\ContractorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractorManagementTest extends TestCase
{
    use RefreshDatabase;

    private const DIRECTORY_URL = '/super-admin/contractors';

    public function test_guest_is_redirected(): void
    {
        $this->get(self::DIRECTORY_URL)->assertRedirect(route('login'));
    }

    public function test_unauthorized_accounts_are_denied_at_every_endpoint(): void
    {
        $url = self::DIRECTORY_URL;
        foreach ([
            ['role' => 'contractor_admin'],
            ['role' => 'user'],
            ['role' => null],
            ['role' => 'invalid'],
            ['role' => 'super_admin', 'disabled_at' => now()],
        ] as $attributes) {
            $this->actingAs(User::factory()->create($attributes));
            foreach ([['GET', $url], ['GET', "$url/1"], ['POST', $url], ['PUT', "$url/1"], ['PATCH', "$url/1"], ['DELETE', "$url/1"]] as [$method, $uri]) {
                $this->call($method, $uri, ['role' => 'super_admin'])->assertForbidden();
            }
        }
    }

    public function test_admin_can_manage_a_contractor_without_reusing_deleted_identity(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $url = self::DIRECTORY_URL;
        $this->get($url)->assertOk()->assertSee('No contractors registered');
        $this->post($url, [
            'company_name' => ' Example  Company ',
            'registration_number' => 'REG-01', 'contact_number' => '0123456789',
            'status' => 'active',
        ])->assertRedirect($url)->assertSessionHasNoErrors();
        $contractor = Contractor::sole();
        $this->assertSame('Example Company', $contractor->company_name);
        $this->assertSame('0123456789', $contractor->contact_number);
        $this->get("$url/{$contractor->id}")->assertOk()->assertSee('REG-01');
        $this->patch("$url/{$contractor->id}", [
            'company_name' => 'Example Company', 'registration_number' => 'REG-01',
            'status' => 'inactive',
        ])->assertSessionHasNoErrors();
        $this->assertSame('inactive', $contractor->refresh()->status);
        $this->get('/super-admin/dashboard')->assertViewHas('contractorCount', 1);
        $this->delete("$url/{$contractor->id}")->assertRedirect($url);
        $this->assertSoftDeleted($contractor);
        $this->get("$url/{$contractor->id}")->assertNotFound();
        $this->get($url)->assertDontSee('Example Company');
        $this->post($url, ['company_name' => 'example COMPANY', 'status' => 'active'])
            ->assertSessionHasErrors('company_name');
        $this->post($url, ['company_name' => 'Another', 'registration_number' => 'reg-01', 'status' => 'active'])
            ->assertSessionHasErrors('registration_number');
        $this->get('/super-admin/dashboard')->assertViewHas('contractorCount', 0);
    }

    public function test_validation_preserves_input(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $this->from(self::DIRECTORY_URL.'?mode=add')->post(self::DIRECTORY_URL, [
            'email' => 'invalid', 'status' => 'unknown', 'contact_number' => 'letters',
        ])->assertRedirect(self::DIRECTORY_URL.'?mode=add')
            ->assertSessionHasErrors(['company_name', 'email', 'status', 'contact_number'])
            ->assertSessionHasInput('email', 'invalid');
    }

    public function test_directory_search_filter_pagination_and_totals(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        foreach (range(1, 11) as $number) {
            Contractor::create(['company_name' => "Company $number", 'status' => 'active']);
        }
        Contractor::create(['company_name' => 'Hidden by status', 'status' => 'inactive']);
        $this->get(self::DIRECTORY_URL.'?q=Company&status=active&page=2')->assertOk()
            ->assertViewHas('contractors', fn ($page) => $page->total() === 11 && $page->count() === 1)
            ->assertViewHas('totals', ['total' => 12, 'active' => 11, 'inactive' => 1])
            ->assertDontSee('Hidden by status');
    }

    public function test_failed_writes_log_only_static_context(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        \Illuminate\Support\Facades\Log::spy();
        \Illuminate\Support\Facades\DB::statement("CREATE TRIGGER reject_contractor BEFORE INSERT ON contractors BEGIN SELECT RAISE(ABORT, 'write failed'); END");
        $this->from(self::DIRECTORY_URL.'?mode=add')->post(self::DIRECTORY_URL, [
            'company_name' => 'Sensitive Company', 'contact_number' => '0123456789',
        ])->assertSessionHas('operationError');
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->once()->with('Contractor save failed.');
        \Illuminate\Support\Facades\Log::shouldNotHaveReceived('error');
    }

    public function test_array_filters_are_ignored(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $this->get(self::DIRECTORY_URL.'?q[]=x&status[]=active')->assertOk()
            ->assertViewHas('term', '')->assertViewHas('status', '');
    }

    public function test_seeding_preserves_renamed_and_deleted_records(): void
    {
        $this->seed(ContractorSeeder::class);
        $contractor = Contractor::where('company_name', 'Maybyte Sdn Bhd')->firstOrFail();
        $contractor->update(['company_name' => 'Renamed Contractor', 'status' => 'inactive']);
        $contractor->delete();
        $this->seed(ContractorSeeder::class);
        $this->assertSame(4, Contractor::withTrashed()->count());
        $this->assertSame(3, Contractor::count());
        $this->assertSame('inactive', $contractor->refresh()->status);
    }
}
