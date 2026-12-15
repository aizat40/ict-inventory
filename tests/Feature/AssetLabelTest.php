<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DeviceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetLabelTest extends TestCase
{
    use RefreshDatabase;

    public function test_downloads_and_labels_follow_live_asset_scope(): void
    {
        $this->seed(DeviceTypeSeeder::class);
        $model = DeviceType::firstOrFail()->models()->create(['brand' => 'Fixture Brand', 'model_name' => 'Fixture Model']);
        $company = Contractor::create(['company_name' => 'Fixture Company']);
        $project = Project::create(['contractor_id' => $company->id, 'project_title' => 'Fixture', 'agency' => 'Fixture', 'contract_number' => '001']);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $owner = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $company->id]);
        $foreign = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => Contractor::create(['company_name' => 'Other Company'])->id]);
        $user = User::factory()->create(['role' => 'user']);
        $project->assignedUsers()->attach($user, ['assigned_by' => $admin->id]);
        $device = Device::forceCreate([
            'project_id' => $project->id, 'device_model_id' => $model->id, 'created_by' => $admin->id,
            'department' => 'Fixture', 'recipient_name' => 'Private Recipient', 'contact_number' => '0123456789',
            'serial_number' => '../SN-01', 'running_number' => '0001',
        ]);
        $uuid = $device->qr_uuid;
        $path = '/assets/'.$uuid;
        $this->get($path.'/label')->assertRedirect('/login');
        foreach ([$admin, $owner, $user] as $actor) {
            $this->actingAs($actor)->withSession([User::ACCESS_SESSION_KEY => null]);
            $png = $this->get($path.'/qr/download/png')->assertOk()->assertHeader('Content-Type', 'image/png')
                ->assertDownload('asset-qr-0001-SN-01.png');
            $dimensions = getimagesizefromstring($png->getContent());
            $this->assertSame([1024, 1024], [$dimensions[0], $dimensions[1]]);
            $this->get($path.'/qr/download/svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertSee('<svg', false);
            $this->get($path.'/label')->assertOk()->assertSee('Fixture Brand Fixture Model')->assertSee('../SN-01')
                ->assertDontSee('Private Recipient')->assertDontSee('0123456789');
        }
        $this->get($path.'/qr/download/jpeg')->assertNotFound();
        $this->get('/assets/invalid/label')->assertNotFound();
        $project->assignedUsers()->detach($user);
        $this->get($path.'/label')->assertNotFound();
        $this->get($path.'/qr/download/png')->assertNotFound();
        $this->actingAs($foreign)->withSession([User::ACCESS_SESSION_KEY => null])->get($path.'/label')->assertNotFound();
        $this->get($path.'/qr/download/svg')->assertNotFound();
        $owner->forceFill(['disabled_at' => now()])->save();
        $this->actingAs($owner)->withSession([User::ACCESS_SESSION_KEY => null])->get($path.'/label')->assertForbidden();
        $device->delete();
        $this->actingAs($admin)->withSession([User::ACCESS_SESSION_KEY => null])->get($path.'/label')->assertNotFound();
        $this->get($path.'/qr/download/png')->assertNotFound();
        $this->assertSame($uuid, $device->fresh()->qr_uuid);
    }
}
