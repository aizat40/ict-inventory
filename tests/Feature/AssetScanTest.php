<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\Project;
use App\Models\User;
use App\Services\AssetQrCodeService;
use Database\Seeders\DeviceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AssetScanTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_qr_destination_resumes_after_login(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $device = $this->asset($admin);
        $device->project->assignedUsers()->attach($user, ['assigned_by' => $admin->id]);
        $payload = app(AssetQrCodeService::class)->payload($device->qr_uuid);
        $path = $this->path($device);
        $this->assertSame($path, parse_url($payload, PHP_URL_PATH));
        $this->get($payload)->assertRedirect(route('login'))->assertSessionHas('url.intended', $payload);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect($path);
        $this->get($path)->assertOk()->assertSee('0001-Asset')->assertDontSee('0123456789')->assertSee('6789');
        $this->post('/logout')->assertRedirect();
        $this->get($path)->assertRedirect(route('login'));
    }

    public function test_only_a_trusted_scan_destination_overrides_the_role_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $credentials = ['email' => $admin->email, 'password' => 'password'];
        $path = '/assets/scan/'.Str::uuid();
        foreach (['https://external.example'.$path, '//external.example'.$path, $path.'?next=https://external.example'] as $destination) {
            $this->withSession(['url.intended' => $destination])->post('/login', $credentials)
                ->assertRedirect(route('super-admin.dashboard'));
            $this->post('/logout');
        }
        $this->post('/login', $credentials)->assertRedirect(route('super-admin.dashboard'));
    }

    public function test_signing_in_from_a_scan_does_not_grant_asset_access(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $asset = $this->asset($admin);
        $path = $this->path($asset);
        $this->get($path)->assertRedirect(route('login'));
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect($path);
        $this->get($path, ['Accept' => 'application/json'])->assertNotFound()->assertDontSee('0001-Asset')
            ->assertDontSee('0123456789');
    }

    public function test_current_scope_and_archive_rules_apply_to_every_lookup(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $asset = $this->asset($admin);
        $other = $this->asset($admin, company: $asset->project->contractor);
        $foreign = $this->asset($admin);
        $contractor = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $asset->project->contractor_id]);
        $asset->project->assignedUsers()->attach($user, ['assigned_by' => $admin->id]);
        $foreign->project->assignedUsers()->attach($user, ['assigned_by' => $admin->id]);
        $this->asAccount($admin)->get($this->path($asset))->assertOk()->assertSee('0123456789');
        $this->get($this->path($foreign))->assertOk();
        $this->asAccount($contractor)->get($this->path($asset))->assertOk()->assertSee('0123456789');
        $this->get($this->path($foreign))->assertNotFound();
        $contractor->forceFill(['contractor_id' => $foreign->project->contractor_id])->save();
        $this->asAccount($contractor)->get($this->path($asset))->assertNotFound();
        $this->get($this->path($foreign))->assertOk();
        $this->asAccount($user)->get($this->path($foreign))->assertOk();
        $this->get($this->path($other))->assertNotFound()->assertDontSee('0001-Asset');
        $this->get($this->path($asset))->assertOk()->assertSee('Fixture CPU')->assertSee('Authorized Asset Access')
            ->assertDontSee('0123456789')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $this->get($this->path($asset))->headers->get('Cache-Control'));
        $asset->project->assignedUsers()->detach($user);
        $this->get($this->path($asset))->assertNotFound();
        $user->forceFill(['disabled_at' => now()])->save();
        $this->get($this->path($foreign))->assertForbidden();
        $this->asAccount($admin);
        $asset->delete();
        $archived = $this->get($this->path($asset))->assertNotFound();
        $unknown = $this->get('/assets/scan/'.Str::uuid())->assertNotFound();
        $malformed = $this->get('/assets/scan/not-a-uuid')->assertNotFound();
        foreach ([$archived, $unknown, $malformed] as $response) {
            $response->assertSee('Asset unavailable or you do not have permission')->assertDontSee('0001-Asset');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
    }

    public function test_current_fields_and_applicable_specs_use_the_same_qr_identifier(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $computer = $this->asset($admin);
        $printer = $this->asset($admin, 'printer-mono');
        $projector = $this->asset($admin, 'projector');
        $path = $this->path($computer);
        $computer->update(['ram' => '32 GB']);
        $this->assertSame($path, $this->path($computer->fresh()));
        $this->asAccount($admin)->get($path)->assertOk()->assertSee('32 GB')->assertSee('0001')->assertSee('0001-Asset');
        foreach ([$printer, $projector] as $asset) {
            $this->get($this->path($asset))->assertOk()->assertSee($asset->model->type->name)->assertDontSee('Technical Specifications');
        }
        $this->patch($path)->assertMethodNotAllowed();
        $this->delete($path)->assertMethodNotAllowed();
        $this->get(route('super-admin.devices.index'))->assertSee('Scan this QR Code using your smartphone camera');
    }

    private function asAccount(User $user): self
    {
        return $this->actingAs($user)->withSession([User::ACCESS_SESSION_KEY => null]);
    }

    private function path(Device $device): string
    {
        return '/assets/scan/'.$device->qr_uuid;
    }

    private function asset(User $creator, string $typeKey = 'laptop-low', ?Contractor $company = null): Device
    {
        $this->seed(DeviceTypeSeeder::class);
        $type = DeviceType::where('catalog_key', $typeKey)->firstOrFail();
        $model = $type->models()->firstOrCreate(['brand' => 'Fixture Brand', 'model_name' => 'Fixture Model']);
        $company ??= Contractor::create(['company_name' => 'Fixture Company '.Str::random(8)]);
        $project = Project::create(['contractor_id' => $company->id, 'project_title' => 'Fixture Project '.Str::random(8), 'agency' => 'Fixture Agency', 'contract_number' => Str::random(8)]);

        return Device::forceCreate([
            'project_id' => $project->id, 'device_model_id' => $model->id, 'created_by' => $creator->id,
            'department' => 'ICT', 'recipient_name' => 'Fixture Recipient', 'contact_number' => '0123456789',
            'serial_number' => '0001-Asset', 'running_number' => '0001', 'processor' => 'Fixture CPU',
            'ram' => '16 GB', 'hard_disk' => '1 TB',
        ]);
    }
}
