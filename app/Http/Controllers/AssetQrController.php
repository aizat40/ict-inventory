<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Services\AssetQrCodeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Throwable;

class AssetQrController extends Controller
{
    public function __invoke(Request $request, string $qr_uuid, AssetQrCodeService $qr): Response
    {
        $device = $this->device($request, $qr_uuid, ['qr_uuid']);

        try {
            $image = $qr->svg($device->qr_uuid);
        } catch (Throwable) {
            abort(503, 'Asset QR code unavailable.');
        }

        return response($image, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public function download(Request $request, string $qr_uuid, string $format, AssetQrCodeService $qr): Response
    {
        abort_unless(in_array($format, ['svg', 'png'], true), 404);
        $device = $this->device($request, $qr_uuid, ['qr_uuid', 'running_number', 'serial_number']);
        try {
            $body = $format === 'png' ? $qr->png($device->qr_uuid) : $qr->svg($device->qr_uuid);
        } catch (Throwable) {
            abort(503, 'Asset QR code unavailable.');
        }
        $parts = array_filter(array_map(
            static fn ($value) => trim(substr(preg_replace('/[^A-Za-z0-9_-]+/', '-', $value), 0, 60), '-_'),
            [$device->running_number, $device->serial_number]
        ), static fn ($part) => $part !== '');
        $name = 'asset-qr-'.($parts ? implode('-', $parts) : $device->qr_uuid).'.'.$format;

        return response($body, 200, [
            'Content-Type' => $format === 'png' ? 'image/png' : 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public function label(Request $request, string $qr_uuid): Response
    {
        $device = $this->device($request, $qr_uuid, ['qr_uuid', 'running_number', 'serial_number', 'device_model_id']);
        $device->load('model:id,brand,model_name');
        $inventory = match ($request->user()->role) {
            'super_admin' => 'super-admin.devices.index',
            'contractor_admin' => 'contractor.inventory.index',
            'user' => 'user.inventory.index',
        };

        return response()->view('assets.label', compact('device', 'inventory'), 200, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function device(Request $request, string $uuid, array $columns): Device
    {
        $account = $request->user()?->fresh();
        abort_unless($account && $account->role !== null && $account->canAuthenticate(), 403);
        abort_unless(Str::isUuid($uuid, 4), 404);

        return Device::visibleTo($account)->where('qr_uuid', strtolower($uuid))->firstOrFail($columns);
    }
}
