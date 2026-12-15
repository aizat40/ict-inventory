<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class AssetScanController extends Controller
{
    public function __invoke(Request $request, string $qr_uuid): Response
    {
        $account = $request->user()->fresh();
        abort_unless($account && $account->role !== null && $account->canAuthenticate(), 403);

        [$inventory, $dashboard] = match ($account->role) {
            'super_admin' => ['super-admin.devices.index', 'super-admin.dashboard'],
            'contractor_admin' => ['contractor.inventory.index', 'contractor.dashboard'],
            'user' => ['user.inventory.index', 'user.dashboard'],
        };

        $device = Str::isUuid($qr_uuid, 4)
            ? Device::visibleTo($account)->where('qr_uuid', strtolower($qr_uuid))
                ->with(['model.type', 'project.contractor'])->first()
            : null;

        $details = $device ? $this->details($device, $account->role === 'user') : null;
        $labelUrl = $device ? route('assets.label', $device->qr_uuid, false) : null;

        return response()->view('assets.scan', compact('details', 'inventory', 'dashboard', 'labelUrl'), $details ? 200 : 404, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function details(Device $device, bool $maskContact): array
    {
        $type = $device->model->type;
        $contact = $device->contact_number;

        if ($maskContact) {
            $digits = preg_replace('/[^0-9]/', '', $contact ?? '');
            $contact = match (true) {
                $digits === '' => null,
                strlen($digits) <= 4 => '••••',
                default => '•••• '.substr($digits, -4),
            };
        }

        return [
            'type' => $type->name,
            'title' => $device->model->brand.' '.$device->model->model_name,
            'icon' => match ($type->catalog_key) {
                'printer-mono', 'printer-colour' => 'printer',
                'projector' => 'video-camera',
                default => 'computer-desktop',
            },
            'sections' => array_filter([
                'Asset Identification' => [
                    'Serial Number' => $device->serial_number,
                    'Running Number' => $device->running_number,
                    'Device Type' => $type->name,
                    'Brand' => $device->model->brand,
                    'Model' => $device->model->model_name,
                ],
                'Technical Specifications' => $type->requires_computer_specs ? [
                    'Processor' => $device->processor,
                    'RAM' => $device->ram,
                    'Hard Disk / Storage' => $device->hard_disk,
                ] : [],
                'Project Information' => [
                    'Contractor Company' => $device->project->contractor->company_name,
                    'Project Title' => $device->project->project_title,
                    'Contract Number' => $device->project->contract_number,
                    'Agency / Organization' => $device->project->agency,
                ],
                'Recipient Information' => [
                    'Department / Jabatan' => $device->department,
                    'Recipient Name' => $device->recipient_name,
                    'Contact Number' => $contact,
                ],
                'Record Information' => [
                    'Registered Date' => $device->created_at?->timezone(config('app.timezone'))->format('j M Y, H:i T'),
                    'Last Updated Date' => $device->updated_at?->timezone(config('app.timezone'))->format('j M Y, H:i T'),
                ],
            ]),
        ];
    }
}
