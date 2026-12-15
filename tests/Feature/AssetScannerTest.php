<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetScannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_eligible_roles_receive_the_shared_scanner(): void
    {
        $this->withoutVite();
        config(['app.url' => 'https://inventory.example.test']);
        $contractor = Contractor::create(['company_name' => 'Scanner Fixture']);

        foreach ([
            'super_admin' => 'super-admin.devices.index',
            'contractor_admin' => 'contractor.inventory.index',
            'user' => 'user.inventory.index',
        ] as $role => $inventory) {
            $account = User::factory()->create([
                'role' => $role,
                'contractor_id' => $role === 'contractor_admin' ? $contractor->id : null,
            ]);
            $this->actingAs($account)->withSession([User::ACCESS_SESSION_KEY => null])
                ->get('/assets/scanner')->assertOk()->assertSee('Scan QR Code')
                ->assertSee(route($inventory))->assertSee('https://inventory.example.test/assets/scan/')
                ->assertSee('id="sidebar"', false)->assertSee('id="workspace"', false)
                ->assertSee('aria-current="page"', false)->assertSee('aria-label="Main"', false)
                ->assertHeader('Permissions-Policy', 'camera=(self), microphone=()');
        }
    }

    public function test_guest_and_ineligible_accounts_cannot_open_the_scanner(): void
    {
        $this->get('/assets/scanner')->assertRedirect(route('login'));

        foreach ([['role' => 'user', 'disabled_at' => now()], ['role' => 'invalid'], ['role' => 'contractor_admin']] as $fields) {
            $this->actingAs(User::factory()->create($fields))
                ->get('/assets/scanner')->assertForbidden();
        }
    }
}
