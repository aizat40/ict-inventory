<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DeviceModelSeeder;
use Database\Seeders\DeviceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractorInventoryTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/contractor/inventory';

    public function test_only_active_contractor_admins_can_access_inventory(): void
    {
        $this->get(self::URL)->assertRedirect(route('login'));
        $active = Contractor::create(['company_name' => 'Active fixture']);
        $inactive = Contractor::create(['company_name' => 'Inactive fixture', 'status' => 'inactive']);
        foreach ([
            ['role' => 'super_admin'], ['role' => 'user'], ['role' => 'contractor_admin'],
            ['role' => 'contractor_admin', 'contractor_id' => $inactive->id],
            ['role' => 'contractor_admin', 'contractor_id' => $active->id, 'disabled_at' => now()],
        ] as $attributes) {
            $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs(User::factory()->create($attributes));
            $this->get(self::URL)->assertForbidden();
            $this->get(self::URL.'/1')->assertForbidden();
            $this->post(self::URL)->assertForbidden();
            $this->delete(self::URL.'/1')->assertForbidden();
        }
    }

    public function test_registration_and_deletion_preserve_company_boundaries_and_update_totals(): void
    {
        $this->seed([DeviceTypeSeeder::class, DeviceModelSeeder::class]);
        [$admin, $project] = $this->workspace('Own');
        [$other, $foreign] = $this->workspace('Foreign');
        $model = DeviceModel::where('model_name', 'Latitude 5430')->firstOrFail();
        $data = [
            'project_id' => $project->id, 'device_type_id' => $model->device_type_id,
            'device_model_id' => $model->id, 'serial_number' => '000-SERIAL', 'running_number' => '0001',
            'department' => 'Own department', 'recipient_name' => 'Recipient fixture', 'contact_number' => '0123456789',
            'processor' => 'Processor fixture', 'ram' => '16 GB', 'hard_disk' => '512 GB',
        ];
        $this->actingAs($admin)->get(self::URL.'?mode=add')->assertOk()->assertDontSee('Foreign project')->assertDontSee('Add Model');
        $this->post(self::URL, array_replace($data, ['project_id' => $foreign->id]))->assertSessionHasErrors('project_id');
        $this->post(self::URL, array_replace($data, ['ram' => '']))->assertSessionHasErrors('ram');
        $this->post(self::URL, $data + ['contractor_id' => $other->contractor_id, 'created_by' => $other->id])->assertSessionHas('notice');
        $device = Device::sole();
        $this->assertEquals($project->id, $device->project_id);
        $this->assertEquals($admin->id, $device->created_by);
        $this->get(self::URL)->assertOk()->assertDontSee('0123456789');
        $this->get(self::URL.'/'.$device->id)->assertOk()->assertSee('0123456789');
        $this->get('/contractor/dashboard')->assertViewHas('deviceCount', 1);
        $super = User::factory()->create(['role' => 'super_admin']);
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($super)
            ->get('/super-admin/devices')->assertOk()->assertSee('000-SERIAL')->assertSee('Own company');
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($admin);
        $this->get('/contractor/projects/'.$project->id)->assertViewHas('selected', fn ($record) => $record->devices_count === 1);
        $this->patch(self::URL.'/'.$device->id, ['ram' => 'Tampered'])->assertMethodNotAllowed();
        $this->patch('/super-admin/devices/'.$device->id, ['ram' => 'Tampered'])->assertForbidden();
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($other);
        $this->get(self::URL.'?q=000-SERIAL')->assertDontSee('Recipient fixture')->assertDontSee('Own department');
        $this->get(self::URL.'/'.$device->id)->assertNotFound();
        $this->delete(self::URL.'/'.$device->id)->assertNotFound();
        $this->post(self::URL, array_replace($data, ['project_id' => $foreign->id, 'confirm_duplicate_serial' => '1']))
            ->assertSessionHasErrors('serial_number')->assertSessionDoesntHaveErrors('confirm_duplicate_serial');
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($admin);
        $this->delete(self::URL.'/'.$device->id)->assertSessionHas('notice');
        $this->assertSoftDeleted($device);
        $this->get('/contractor/dashboard')->assertViewHas('deviceCount', 0);
        $this->post(self::URL, $data)->assertSessionHasErrors('running_number');
        $this->post(self::URL, array_replace($data, ['running_number' => '0002']))->assertSessionHasErrors('confirm_duplicate_serial');
        $this->post(self::URL, array_replace($data, ['running_number' => '0002', 'confirm_duplicate_serial' => '1']))
            ->assertSessionHas('notice');
    }

    public function test_catalog_validation_and_filtered_pagination_use_existing_inventory_rules(): void
    {
        $this->seed([DeviceTypeSeeder::class, DeviceModelSeeder::class]);
        [$admin, $project] = $this->workspace('Inventory');
        $type = \App\Models\DeviceType::where('name', 'Printer Mono')->firstOrFail();
        $printer = $type->models()->create(['brand' => 'Printer fixture', 'model_name' => 'Test printer']);
        $laptop = DeviceModel::where('model_name', 'Latitude 5430')->firstOrFail();
        $data = [
            'project_id' => $project->id, 'device_type_id' => $type->id, 'device_model_id' => $printer->id,
            'running_number' => '0001', 'serial_number' => 'FIXTURE-1', 'department' => 'Records',
            'recipient_name' => 'Recipient fixture', 'contact_number' => '0123456789',
            'processor' => 'Discarded', 'ram' => 'Discarded', 'hard_disk' => 'Discarded',
        ];
        $this->actingAs($admin)->get(self::URL.'?mode=add')->assertViewHas('types', fn ($types) => $types->count() === 7);
        $this->post('/super-admin/devices/models')->assertForbidden();
        $this->post(self::URL, array_replace($data, ['device_model_id' => $laptop->id]))->assertSessionHasErrors('device_model_id');
        foreach (range(1, 11) as $number) {
            $this->post(self::URL, array_replace($data, ['running_number' => sprintf('%04d', $number), 'serial_number' => 'FIXTURE-'.$number]))
                ->assertSessionHas('notice');
        }
        $this->assertSame(['processor' => null, 'ram' => null, 'hard_disk' => null], Device::firstOrFail()->only('processor', 'ram', 'hard_disk'));
        $query = http_build_query(['project' => $project->id, 'type' => $type->id, 'model' => $printer->id, 'department' => 'Records', 'brand' => 'Printer fixture', 'q' => 'Printer Mono']);
        $this->get(self::URL.'?'.$query)->assertViewHas('devices', function ($page) {
            parse_str(parse_url($page->nextPageUrl(), PHP_URL_QUERY), $query);

            return $page->count() === 10 && $page->total() === 11
                && $query['department'] === 'Records' && $query['brand'] === 'Printer fixture' && $query['page'] === '2';
        });
        $this->get(self::URL.'?'.$query.'&page=2')->assertViewHas('devices', fn ($page) => $page->count() === 1);
    }

    private function workspace(string $name): array
    {
        $company = Contractor::create(['company_name' => $name.' company']);
        $admin = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $company->id]);
        $project = Project::create([
            'project_title' => $name.' project', 'contract_number' => 'TEST-001',
            'agency' => 'Agency fixture', 'contractor_id' => $company->id,
        ]);

        return [$admin, $project];
    }
}
