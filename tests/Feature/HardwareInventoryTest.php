<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Device;
use App\Models\DeviceModel;
use App\Models\DeviceType;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DeviceModelSeeder;
use Database\Seeders\DeviceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HardwareInventoryTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/super-admin/devices';

    public function test_only_active_super_admins_can_manage_inventory(): void
    {
        $this->get(self::URL)->assertRedirect(route('login'));
        foreach (['user', 'contractor_admin', null, 'invalid'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(self::URL)->assertForbidden();
            $this->post(self::URL.'/models')->assertForbidden();
            $this->patch(self::URL.'/999')->assertForbidden();
            $this->delete(self::URL.'/999')->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => 'super_admin', 'disabled_at' => now()]))
            ->post(self::URL)->assertForbidden();
    }

    public function test_former_admin_cannot_delete_their_account_if_it_registered_an_archived_device(): void
    {
        $this->seed([DeviceTypeSeeder::class, DeviceModelSeeder::class]);
        $creator = User::factory()->create();
        $contractor = Contractor::create(['company_name' => 'Test contractor']);
        $project = Project::create(['project_title' => 'Refresh', 'contract_number' => '001',
            'agency' => 'Test agency', 'contractor_id' => $contractor->id]);
        Device::forceCreate([
            'project_id' => $project->id, 'device_model_id' => DeviceModel::firstOrFail()->id,
            'created_by' => $creator->id, 'department' => 'ICT', 'recipient_name' => 'Test Recipient',
            'contact_number' => '0123456789', 'serial_number' => 'S-1', 'running_number' => '001',
        ])->delete();

        $this->actingAs($creator);
        \Livewire\Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'password')->call('deleteUser')->assertHasErrors('password');
        $this->assertNotNull($creator->fresh());
    }

    public function test_catalog_seeders_are_idempotent_and_registration_enforces_model_specs(): void
    {
        $this->seed([DeviceTypeSeeder::class, DeviceModelSeeder::class]);
        $this->seed([DeviceTypeSeeder::class, DeviceModelSeeder::class]);
        $this->assertDatabaseCount('device_types', 7);
        $this->assertDatabaseCount('device_models', 4);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $contractor = Contractor::create(['company_name' => 'Test contractor']);
        $project = Project::forceCreate(['project_title' => 'ICT refresh', 'contract_number' => '001',
            'agency' => 'Test agency', 'contractor_id' => $contractor->id, 'created_by' => $admin->id]);
        $laptop = DeviceModel::where('model_name', 'Latitude 5430')->firstOrFail();
        $printerType = DeviceType::where('name', 'Printer Mono')->firstOrFail();
        $data = ['contractor_id' => $contractor->id, 'project_id' => $project->id, 'device_type_id' => $laptop->device_type_id,
            'device_model_id' => $laptop->id, 'department' => 'Operations', 'recipient_name' => 'Test Recipient',
            'contact_number' => '0123456789', 'serial_number' => '00-Ab', 'running_number' => '0001'];

        $this->actingAs($admin)->get(self::URL)->assertOk();
        $this->post(self::URL, $data)->assertSessionHasErrors(['processor', 'ram', 'hard_disk']);
        $this->post(self::URL, array_replace($data, ['device_type_id' => $printerType->id]))->assertSessionHasErrors('device_model_id');
        $data += ['processor' => 'Test processor', 'ram' => '16GB DDR4', 'hard_disk' => '512GB NVMe SSD'];
        $this->post(self::URL, $data)->assertSessionHasNoErrors();
        $device = Device::sole();
        $this->assertSame('00-Ab', $device->serial_number);
        $this->assertSame('Dell', $device->model->brand);
        $this->post(self::URL, $data)->assertSessionHasErrors('running_number');
        $this->post(self::URL, array_replace($data, ['running_number' => '0002']))->assertSessionHasErrors('confirm_duplicate_serial');
        $catalog = ['device_type_id' => $printerType->id, 'brand' => 'Test Brand', 'model_name' => 'Mono unit'];
        $this->post(self::URL.'/models', $catalog)->assertSessionHasNoErrors();
        $this->post(self::URL.'/models', $catalog)->assertSessionHasErrors('model_name');
        $printer = $printerType->models()->sole();
        $edit = array_diff_key($data, array_flip(['contractor_id', 'project_id']));
        $this->patch(self::URL.'/'.$device->id, array_replace($edit, ['device_type_id' => $printerType->id, 'device_model_id' => $printer->id]))
            ->assertSessionHasNoErrors();
        $this->assertNull($device->refresh()->processor);
        $this->assertNull($device->ram);
        $this->assertNull($device->hard_disk);
        $this->get(self::URL.'/'.$device->id)->assertOk()->assertSee('Mono unit');
        $this->get('/super-admin/dashboard')->assertViewHas('deviceCount', 1);
        $this->delete('/super-admin/projects/'.$project->id)->assertSessionHas('operationError');
        $this->delete(self::URL.'/'.$device->id)->assertSessionHasNoErrors();
        $this->assertSoftDeleted($device);
        $this->get('/super-admin/dashboard')->assertViewHas('deviceCount', 0);
        $this->delete('/super-admin/projects/'.$project->id)->assertSessionHas('operationError');
        $this->post(self::URL, $data)->assertSessionHasErrors('running_number');
        $this->post(self::URL, array_replace($data, ['serial_number' => '00-ab', 'running_number' => '0002']))
            ->assertSessionHasErrors('confirm_duplicate_serial');
        $this->post(self::URL, array_replace($data, ['serial_number' => '00-ab', 'running_number' => '0002', 'confirm_duplicate_serial' => '1']))
            ->assertSessionHasNoErrors();
        $this->assertSame('00-ab', Device::sole()->serial_number);
    }
}
