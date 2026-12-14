<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DeviceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AssetQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_device_identity_is_generated_and_stable(): void
    {
        [$first, $second] = $this->devices();
        $uuid = $first->qr_uuid;
        $this->assertTrue(Str::isUuid($uuid, 4));
        $this->assertNotSame($uuid, $second->qr_uuid);
        $first->forceFill(['qr_uuid' => $second->qr_uuid, 'department' => 'Updated'])->save();
        $first->delete();
        $this->assertSame($uuid, $first->fresh()->qr_uuid);
    }

    public function test_images_require_current_project_and_company_access(): void
    {
        [$device, $other] = $this->devices();
        $admin = User::factory()->create(['role' => 'super_admin']);
        $contractor = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $device->project->contractor_id]);
        $user = User::factory()->create(['role' => 'user']);
        $device->project->assignedUsers()->attach($user, ['assigned_by' => $admin->id]);
        $unassigned = Project::create([
            'contractor_id' => $device->project->contractor_id, 'project_title' => 'Unassigned',
            'agency' => 'Fixture', 'contract_number' => '02',
        ]);
        $sameCompany = $device->replicate();
        $sameCompany->project_id = $unassigned->id;
        $sameCompany->save();
        $sameCompanyUrl = '/assets/'.$sameCompany->qr_uuid.'/qr';
        $url = '/assets/'.$device->qr_uuid.'/qr';
        $otherUrl = '/assets/'.$other->qr_uuid.'/qr';
        $this->get($url)->assertRedirect('/login');
        $this->actingAs($admin)->get($url)->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertSee('<svg', false);
        $this->actingAs($contractor)->withSession([User::ACCESS_SESSION_KEY => null])->get($url)->assertOk();
        $this->get($otherUrl)->assertNotFound();
        $this->get($sameCompanyUrl)->assertOk();
        $this->actingAs($user)->withSession([User::ACCESS_SESSION_KEY => null])->get($url)->assertOk();
        $this->get($otherUrl)->assertNotFound();
        $this->get($sameCompanyUrl)->assertNotFound();
        $device->project->assignedUsers()->detach($user);
        $this->get($url)->assertNotFound();
        $user->forceFill(['disabled_at' => now()])->save();
        $this->get($url)->assertForbidden();
        $device->delete();
        $this->actingAs($admin)->withSession([User::ACCESS_SESSION_KEY => null])->get($url)->assertNotFound();
    }

    public function test_migration_backfills_existing_and_archived_rows_without_changing_device_data(): void
    {
        [$first, $second] = $this->devices();
        $second->delete();
        $migration = require database_path('migrations/2026_12_14_000001_add_qr_uuid_to_devices.php');
        $migration->down();
        $before = DB::table('devices')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        $migration->up();
        $after = DB::table('devices')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();

        $this->assertCount(2, $after);
        $this->assertNotSame($after[0]['qr_uuid'], $after[1]['qr_uuid']);
        foreach ($after as $index => $row) {
            $this->assertTrue(Str::isUuid($row['qr_uuid'], 4));
            unset($row['qr_uuid']);
            $this->assertSame($before[$index], $row);
        }
        foreach ([null, $after[0]['qr_uuid']] as $invalid) {
            try {
                DB::table('devices')->where('id', $second->id)->update(['qr_uuid' => $invalid]);
                $this->fail('The database accepted a null or duplicate QR identifier.');
            } catch (QueryException $exception) {
                $this->assertSame('23000', (string) $exception->getCode());
            }
        }
    }

    public function test_payload_uses_configured_base_url_and_only_the_uuid(): void
    {
        config(['app.url' => 'https://inventory.example.test/base/']);
        $uuid = (string) Str::uuid();
        $service = app(\App\Services\AssetQrCodeService::class);
        $this->assertSame('https://inventory.example.test/base/assets/scan/'.$uuid, $service->payload($uuid));
        $this->assertStringContainsString('<svg', $service->svg($uuid));
        $this->expectException(\InvalidArgumentException::class);
        $service->payload('invalid');
    }

    public function test_sqlite_rolls_back_schema_if_backfill_fails(): void
    {
        $this->devices();
        $migration = require database_path('migrations/2026_12_14_000001_add_qr_uuid_to_devices.php');
        $migration->down();
        DB::unprepared("CREATE TRIGGER fixture_stop_backfill BEFORE UPDATE ON devices BEGIN SELECT RAISE(ABORT, 'fixture stops backfill'); END");
        try {
            $migration->up();
            $this->fail('The fixture should interrupt the backfill.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('fixture stops backfill', $exception->getMessage());
        }
        $this->assertFalse(Schema::hasColumn('devices', 'qr_uuid'));
        $this->assertDatabaseCount('devices', 2);
    }

    public function test_three_registration_routes_issue_distinct_identifiers_and_render_the_qr_action(): void
    {
        [$original] = $this->devices();
        $project = $original->project;
        $admin = User::factory()->create(['role' => 'super_admin']);
        $contractor = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $project->contractor_id]);
        $user = User::factory()->create(['role' => 'user']);
        $project->assignedUsers()->attach($user, ['assigned_by' => $admin->id]);
        $identifiers = [];

        foreach ([
            '/super-admin/devices' => $admin,
            '/contractor/inventory' => $contractor,
            '/user/inventory' => $user,
        ] as $url => $actor) {
            $serial = 'QR-'.$actor->role;
            $this->actingAs($actor)->withSession([User::ACCESS_SESSION_KEY => null])
                ->post($url, [
                    'project_id' => $project->id, 'contractor_id' => $project->contractor_id,
                    'device_type_id' => $original->model->device_type_id, 'device_model_id' => $original->device_model_id,
                    'department' => 'Fixture', 'recipient_name' => 'Fixture', 'contact_number' => '0123456789',
                    'processor' => 'Fixture CPU', 'ram' => '16 GB', 'hard_disk' => '512 GB SSD',
                    'running_number' => '000'.$actor->id, 'serial_number' => $serial, 'qr_uuid' => $original->qr_uuid,
                ])->assertSessionHasNoErrors()->assertRedirect($url);
            $device = Device::where('serial_number', $serial)->firstOrFail();
            $this->assertTrue(Str::isUuid($device->qr_uuid, 4));
            $this->assertNotSame($original->qr_uuid, $device->qr_uuid);
            $identifiers[] = $device->qr_uuid;
            $this->get($url)->assertOk()->assertSee('data-asset-qr-url=', false)->assertSee('id="asset-qr-dialog"', false);
            $this->get($url.'/'.$device->id)->assertOk()->assertSee('View QR');
        }
        $this->assertCount(3, array_unique($identifiers));
        $this->patch('/user/inventory/'.$device->id)->assertMethodNotAllowed();
        $this->delete('/user/inventory/'.$device->id)->assertMethodNotAllowed();
    }

    private function devices(): array
    {
        $this->seed(DeviceTypeSeeder::class);
        $model = DeviceType::firstOrFail()->models()->create(['brand' => 'Fixture', 'model_name' => 'One']);
        $creator = User::factory()->create();

        return array_map(function (string $name) use ($model, $creator): Device {
            $company = Contractor::create(['company_name' => $name]);
            $project = Project::create(['contractor_id' => $company->id, 'project_title' => $name, 'agency' => 'Fixture', 'contract_number' => '01']);

            return Device::forceCreate([
                'project_id' => $project->id, 'device_model_id' => $model->id, 'created_by' => $creator->id,
                'department' => 'Fixture', 'recipient_name' => 'Fixture', 'contact_number' => '0012345',
                'running_number' => '0001', 'serial_number' => '01-'.$name,
            ]);
        }, ['First', 'Second']);
    }
}
