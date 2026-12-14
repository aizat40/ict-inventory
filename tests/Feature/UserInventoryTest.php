<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_enforces_assignment_scope_and_masks_contact_numbers(): void
    {
        $this->get('/user/inventory')->assertRedirect('/login');
        $this->seed(\Database\Seeders\DeviceTypeSeeder::class);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $company = Contractor::create(['company_name' => 'Test Company']);
        $type = DeviceType::where('catalog_key', 'laptop-low')->firstOrFail();
        $model = $type->models()->create(['brand' => 'Fixture Brand', 'model_name' => 'Fixture Model']);
        foreach (['Assigned', 'Private'] as $name) {
            $projects[$name] = $project = Project::create([
                'contractor_id' => $company->id, 'project_title' => "$name Project", 'agency' => 'Fixture Agency', 'contract_number' => $name,
            ]);
            $devices[$name] = Device::forceCreate([
                'project_id' => $project->id, 'device_model_id' => $model->id, 'created_by' => $admin->id,
                'department' => "$name Department", 'recipient_name' => "$name Recipient", 'contact_number' => '0123456789',
                'running_number' => '0001', 'serial_number' => "$name-0001", 'processor' => 'Fixture CPU',
            ]);
        }
        $p = $projects['Assigned'];
        $p->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);
        $this->actingAs($admin)->get('/user/inventory')->assertForbidden();
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($user);
        $this->get('/user/inventory')->assertOk()->assertSee('Assigned-0001')->assertDontSee('Private')->assertDontSee('0123456789')
            ->assertSee('View & Register Access', false)->assertSee('Register Asset')
            ->assertViewHas('groups', ['Laptops' => 1, 'PCs' => 0, 'Printers' => 0, 'Projectors' => 0]);
        $this->get('/user/inventory?mode=add&project_id='.$p->id)->assertOk()
            ->assertSee('Assigned Project (Assigned)')->assertDontSee('Private Project (Private)')
            ->assertSee('Laptop Low End')->assertSee('PC Low End')->assertSee('Laptop High End')
            ->assertSee('PC High End')->assertSee('Printer Mono')->assertSee('Printer Colour')->assertSee('Projector')
            ->assertDontSee('confirm_duplicate_serial')->assertDontSee('Delete Device')->assertDontSee('Edit Device');
        for ($number = 2; $number <= 11; $number++) {
            $fixture = $devices['Assigned']->replicate();
            $fixture->running_number = sprintf('%04d', $number);
            $fixture->serial_number = 'Assigned-'.$fixture->running_number;
            $fixture->save();
        }
        $archived = $devices['Assigned']->replicate();
        $archived->running_number = 'ARCHIVED';
        $archived->serial_number = 'Archived-Serial';
        $archived->save();
        $archived->delete();
        $query = '?project_id='.$p->id.'&type_id='.$type->id.'&model_id='.$model->id.'&sort=running&q=Fixture+CPU';
        $this->get('/user/inventory'.$query)->assertOk()->assertViewHas('total', 11)
            ->assertViewHas('records', fn ($page) => $page->total() === 11 && $page->count() === 10
                && $page->first()->running_number === '0001' && str_contains($page->nextPageUrl(), 'sort=running'))
            ->assertDontSee('Archived-Serial');
        $this->get('/user/inventory'.$query.'&page=2')->assertViewHas('records', fn ($page) => $page->count() === 1)
            ->assertSee('Assigned-0011');
        $this->get('/user/inventory/'.$archived->id)->assertNotFound();
        $this->get('/user/inventory?q=Private')->assertOk()->assertSee('No devices match');
        $this->get('/user/inventory?project_id='.$projects['Private']->id)->assertNotFound();
        $this->get('/user/inventory/'.$devices['Private']->id)->assertNotFound();
        $this->get('/user/inventory/'.$devices['Assigned']->id)->assertOk()
            ->assertSee('Fixture CPU')->assertSee('6789')->assertDontSee('0123456789');
        $incomplete = $this->registrationPayload($p, $company->id, $type, $model);
        $incomplete['running_number'] = '0013';
        $incomplete['serial_number'] = 'MISSING-REQUIRED-FIELDS';
        $incomplete['processor'] = '';
        $this->post('/user/inventory', $incomplete)->assertSessionHasErrors('processor');
        $incomplete['processor'] = 'Intel Core i5';
        $incomplete['recipient_name'] = '';
        $incomplete['contact_number'] = '';
        $this->post('/user/inventory', $incomplete)->assertSessionHasErrors(['recipient_name', 'contact_number']);
        $this->get('/user/projects/'.$p->id)->assertSee('View Project Devices')->assertSee('Register Asset');
        $this->get('/user/dashboard')->assertSee('View All Devices');
        $this->post('/user/inventory', $this->registrationPayload($p, $company->id, $type, $model))
            ->assertSessionHasNoErrors()->assertRedirect(route('user.inventory.index'));
        $created = Device::where('serial_number', 'USER-REG-0001')->firstOrFail();
        $this->assertSame($user->id, $created->created_by);
        $this->assertSame($p->id, $created->project_id);
        $this->assertSame('0012', $created->running_number);
        $this->get('/user/dashboard')->assertViewHas('deviceCount', 12);
        $this->put('/user/inventory/'.$devices['Assigned']->id)->assertMethodNotAllowed();
        $this->patch('/user/inventory/'.$devices['Assigned']->id)->assertMethodNotAllowed();
        $this->delete('/user/inventory/'.$devices['Assigned']->id)->assertMethodNotAllowed();
        $this->post('/user/projects')->assertMethodNotAllowed();
        $this->put('/user/projects/'.$p->id)->assertMethodNotAllowed();
        $this->delete('/user/projects/'.$p->id)->assertMethodNotAllowed();
        $this->post('/super-admin/devices')->assertForbidden();
        $this->post('/super-admin/devices/models')->assertForbidden();
        $this->post('/super-admin/projects')->assertForbidden();
        $this->patch('/super-admin/project-access/'.$user->id)->assertForbidden();
        $this->post('/contractor/inventory')->assertForbidden();
        $p->assignedUsers()->detach($user->id);
        $this->get('/user/inventory/'.$devices['Assigned']->id)->assertNotFound();
        $this->get('/user/inventory?project_id='.$p->id)->assertNotFound();
        $this->get('/user/inventory')->assertOk()->assertSee('No projects are currently assigned');
        $this->get('/user/inventory')->assertDontSee('Register Asset');
    }

    public function test_catalog_groups_and_company_options_follow_effective_project_access(): void
    {
        $this->seed(\Database\Seeders\DeviceTypeSeeder::class);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        foreach (['First', 'Second', 'Third'] as $name) {
            $company = Contractor::create(['company_name' => "$name Supplier"]);
            $project = Project::create([
                'contractor_id' => $company->id, 'project_title' => "$name Assignment",
                'agency' => 'Fixture', 'contract_number' => $name,
            ]);
            $project->assignedUsers()->attach($name === 'Third' ? $other->id : $user->id, ['assigned_by' => $admin->id]);
            $projects[$name] = $project;
        }
        foreach (DeviceType::all() as $index => $type) {
            $model = $type->models()->create(['brand' => 'Fixture', 'model_name' => $type->name]);
            $device = Device::forceCreate([
                'project_id' => $projects[$index % 2 === 0 ? 'First' : 'Second']->id,
                'device_model_id' => $model->id, 'created_by' => $admin->id, 'department' => 'Fixture',
                'recipient_name' => 'Fixture', 'contact_number' => '1234',
                'running_number' => "R-$index", 'serial_number' => "S-$index", 'processor' => 'Hidden legacy value',
            ]);
            if ($type->catalog_key === 'printer-mono') {
                $printer = $device;
            }
        }
        $this->actingAs($user)->get('/user/inventory')->assertOk()
            ->assertViewHas('groups', ['Laptops' => 2, 'PCs' => 2, 'Printers' => 2, 'Projectors' => 1])
            ->assertViewHas('types', fn ($types) => $types->count() === 7)
            ->assertSee('First Supplier')->assertSee('Second Supplier')->assertDontSee('Third Supplier');
        $this->get('/user/inventory/'.$printer->id)->assertOk()
            ->assertDontSee('Technical Specifications')->assertDontSee('Hidden legacy value')->assertDontSee('1234');
        $projects['First']->contractor()->update(['status' => 'inactive']);
        $this->get('/user/inventory')->assertDontSee('First Supplier')->assertSee('Second Supplier');
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($other)->get('/user/inventory')
            ->assertOk()->assertSee('Third Supplier')->assertDontSee('Second Supplier')->assertViewHas('total', 0);
        $this->get('/user/inventory/'.$printer->id)->assertNotFound();
    }

    public function test_regular_user_cannot_register_under_an_unassigned_project_or_forge_its_contractor(): void
    {
        $this->seed(\Database\Seeders\DeviceTypeSeeder::class);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $assignedCompany = Contractor::create(['company_name' => 'Assigned Supplier']);
        $otherCompany = Contractor::create(['company_name' => 'Other Supplier']);
        $type = DeviceType::where('catalog_key', 'laptop-low')->firstOrFail();
        $model = $type->models()->create(['brand' => 'Fixture', 'model_name' => 'Laptop']);
        $assigned = Project::create(['contractor_id' => $assignedCompany->id, 'project_title' => 'Assigned', 'agency' => 'Agency', 'contract_number' => 'A-1']);
        $unassigned = Project::create(['contractor_id' => $assignedCompany->id, 'project_title' => 'Unassigned', 'agency' => 'Agency', 'contract_number' => 'B-1']);
        $assigned->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);
        $payload = $this->registrationPayload($unassigned, $otherCompany->id, $type, $model);

        $this->actingAs($user)->post('/user/inventory', $payload)->assertSessionHasErrors('project_id');
        $payload['project_id'] = $assigned->id;
        $payload['contractor_id'] = $otherCompany->id;
        $this->post('/user/inventory', $payload)->assertSessionHasErrors('contractor_id');
        $this->assertDatabaseCount('devices', 0);
    }

    public function test_regular_users_can_register_each_supported_device_type_with_conditional_specs(): void
    {
        $this->seed(\Database\Seeders\DeviceTypeSeeder::class);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $company = Contractor::create(['company_name' => 'Assigned Supplier']);
        $project = Project::create(['contractor_id' => $company->id, 'project_title' => 'Assigned', 'agency' => 'Agency', 'contract_number' => 'A-1']);
        $project->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);

        foreach (DeviceType::orderBy('id')->get() as $index => $type) {
            $model = $type->models()->create(['brand' => 'Fixture', 'model_name' => 'Model '.$index]);
            $payload = $this->registrationPayload($project, $company->id, $type, $model);
            $payload['serial_number'] = 'TYPE-SERIAL-'.$index;
            $payload['running_number'] = '00'.($index + 20);
            if (! $type->requires_computer_specs) {
                $payload['processor'] = $payload['ram'] = $payload['hard_disk'] = '';
            }

            $this->actingAs($user)->post('/user/inventory', $payload)->assertSessionHasNoErrors();
            $this->assertDatabaseHas('devices', [
                'project_id' => $project->id,
                'device_model_id' => $model->id,
                'running_number' => $payload['running_number'],
                'serial_number' => $payload['serial_number'],
                'created_by' => $user->id,
                'processor' => $type->requires_computer_specs ? 'Intel Core i5' : null,
                'ram' => $type->requires_computer_specs ? '16 GB' : null,
                'hard_disk' => $type->requires_computer_specs ? '512 GB SSD' : null,
            ]);
        }
        $this->assertDatabaseCount('devices', 7);
    }

    public function test_regular_user_registration_rejects_disabled_accounts_revoked_access_and_duplicate_running_numbers(): void
    {
        $this->seed(\Database\Seeders\DeviceTypeSeeder::class);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $company = Contractor::create(['company_name' => 'Assigned Supplier']);
        $type = DeviceType::where('catalog_key', 'laptop-low')->firstOrFail();
        $model = $type->models()->create(['brand' => 'Fixture', 'model_name' => 'Laptop']);
        $project = Project::create(['contractor_id' => $company->id, 'project_title' => 'Assigned', 'agency' => 'Agency', 'contract_number' => 'A-1']);
        $project->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);
        $payload = $this->registrationPayload($project, $company->id, $type, $model);
        $payload['running_number'] = '0001';
        $payload['serial_number'] = 'FIRST-DEVICE';

        $this->actingAs($user)->post('/user/inventory', $payload)->assertSessionHasNoErrors();
        $payload['serial_number'] = 'SECOND-DEVICE';
        $this->post('/user/inventory', $payload)->assertSessionHasErrors('running_number');
        $otherCompany = Contractor::create(['company_name' => 'Private Supplier']);
        $privateProject = Project::create(['contractor_id' => $otherCompany->id, 'project_title' => 'Private Project', 'agency' => 'Private Agency', 'contract_number' => 'PRIVATE-1']);
        Device::forceCreate([
            'project_id' => $privateProject->id, 'device_model_id' => $model->id, 'created_by' => $admin->id,
            'department' => 'Private Department', 'recipient_name' => 'Private Recipient', 'contact_number' => '0123999999',
            'running_number' => 'PRIVATE-1', 'serial_number' => 'PRIVATE-SERIAL', 'processor' => 'Private CPU',
        ]);
        $payload['running_number'] = '0002';
        $payload['serial_number'] = 'PRIVATE-SERIAL';
        $this->post('/user/inventory', $payload)->assertSessionHasErrors([
            'serial_number' => 'This serial number may already be registered. Contact Super Admin for review.',
        ]);
        $payload['running_number'] = '0002';
        $project->assignedUsers()->detach($user->id);
        $this->post('/user/inventory', $payload)->assertSessionHasErrors('project_id');

        $inactiveCompany = Contractor::create(['company_name' => 'Inactive Supplier', 'status' => 'inactive']);
        $inactiveProject = Project::create(['contractor_id' => $inactiveCompany->id, 'project_title' => 'Inactive', 'agency' => 'Agency', 'contract_number' => 'INACTIVE-1']);
        $inactiveProject->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);
        $inactivePayload = $this->registrationPayload($inactiveProject, $inactiveCompany->id, $type, $model);
        $inactivePayload['serial_number'] = 'INACTIVE-SERIAL';
        $inactivePayload['running_number'] = '0001';
        $this->post('/user/inventory', $inactivePayload)->assertSessionHasErrors('project_id');

        $deletedProject = Project::create(['contractor_id' => $company->id, 'project_title' => 'Deleted', 'agency' => 'Agency', 'contract_number' => 'DELETED-1']);
        $deletedProject->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);
        $deletedPayload = $this->registrationPayload($deletedProject, $company->id, $type, $model);
        $deletedPayload['serial_number'] = 'DELETED-SERIAL';
        $deletedPayload['running_number'] = '0001';
        $deletedProject->delete();
        $this->post('/user/inventory', $deletedPayload)->assertSessionHasErrors('project_id');

        $project->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);
        $user->forceFill(['disabled_at' => now()])->save();
        $this->post('/user/inventory', $payload)->assertForbidden();
        $this->assertDatabaseCount('devices', 2);
    }

    public function test_registered_assets_use_shared_inventory_and_follow_each_role_scope(): void
    {
        $this->seed(\Database\Seeders\DeviceTypeSeeder::class);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $user = User::factory()->create(['role' => 'user']);
        $peer = User::factory()->create(['role' => 'user']);
        $stranger = User::factory()->create(['role' => 'user']);
        $company = Contractor::create(['company_name' => 'Authorized Supplier']);
        $secondCompany = Contractor::create(['company_name' => 'Second Authorized Supplier']);
        $unrelatedCompany = Contractor::create(['company_name' => 'Unrelated Supplier']);
        $contractorAdmin = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $company->id]);
        $unrelatedAdmin = User::factory()->create(['role' => 'contractor_admin', 'contractor_id' => $unrelatedCompany->id]);
        $type = DeviceType::where('catalog_key', 'laptop-low')->firstOrFail();
        $model = $type->models()->create(['brand' => 'Fixture', 'model_name' => 'Laptop']);
        $project = Project::create(['contractor_id' => $company->id, 'project_title' => 'Authorized', 'agency' => 'Agency', 'contract_number' => 'A-1']);
        $otherProject = Project::create(['contractor_id' => $secondCompany->id, 'project_title' => 'Second authorized', 'agency' => 'Agency', 'contract_number' => 'A-2']);
        $privateProject = Project::create(['contractor_id' => $unrelatedCompany->id, 'project_title' => 'Private', 'agency' => 'Agency', 'contract_number' => 'B-1']);
        $project->assignedUsers()->attach([$user->id => ['assigned_by' => $admin->id], $peer->id => ['assigned_by' => $admin->id]]);
        $otherProject->assignedUsers()->attach($user->id, ['assigned_by' => $admin->id]);

        $payload = $this->registrationPayload($project, $company->id, $type, $model);
        $payload['serial_number'] = 'SHARED-ROLE-001';
        $payload['running_number'] = '0007';
        $payload['created_by'] = $admin->id;
        $this->actingAs($user)->post('/user/inventory', $payload)->assertSessionHasErrors('created_by');
        unset($payload['created_by']);
        $this->post('/user/inventory', $payload)->assertSessionHasNoErrors();
        $device = Device::where('serial_number', 'SHARED-ROLE-001')->firstOrFail();
        $this->assertSame($user->id, $device->created_by);

        $adminResponse = $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($admin)->get('/super-admin/devices');
        $this->assertSame(200, $adminResponse->status(), 'Super Admin inventory redirect: '.$adminResponse->headers->get('Location'));
        $adminResponse->assertSee('SHARED-ROLE-001');
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($contractorAdmin)->get('/contractor/inventory')->assertOk()->assertSee('SHARED-ROLE-001');
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($unrelatedAdmin)->get('/contractor/inventory')->assertOk()->assertDontSee('SHARED-ROLE-001');
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($peer)->get('/user/inventory')->assertOk()->assertSee('SHARED-ROLE-001');
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($stranger)->get('/user/inventory')->assertOk()->assertDontSee('SHARED-ROLE-001')->assertViewHas('total', 0);
        $this->get('/user/inventory/'.$device->id)->assertNotFound();
        $this->withSession([User::ACCESS_SESSION_KEY => null])->actingAs($user)->get('/user/projects/'.$project->id)->assertSee('Total Registered Devices')->assertSee('1');

        $second = $this->registrationPayload($otherProject, $secondCompany->id, $type, $model);
        $second['serial_number'] = 'SHARED-ROLE-002';
        $second['running_number'] = '0001';
        $this->post('/user/inventory', $second)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('devices', 2);
        $this->assertDatabaseHas('devices', ['serial_number' => 'SHARED-ROLE-002', 'project_id' => $otherProject->id]);

        $revoked = $device->id;
        $project->assignedUsers()->detach($user->id);
        $this->get('/user/inventory/'.$revoked)->assertNotFound();
        $this->assertDatabaseHas('devices', ['id' => $revoked, 'deleted_at' => null]);
    }

    private function registrationPayload(Project $project, int $contractorId, DeviceType $type, $model): array
    {
        return [
            'contractor_id' => $contractorId,
            'project_id' => $project->id,
            'device_type_id' => $type->id,
            'device_model_id' => $model->id,
            'department' => 'ICT Operations',
            'recipient_name' => 'Test Recipient',
            'contact_number' => '0123456789',
            'processor' => 'Intel Core i5',
            'ram' => '16 GB',
            'hard_disk' => '512 GB SSD',
            'serial_number' => 'USER-REG-0001',
            'running_number' => '0012',
        ];
    }
}
