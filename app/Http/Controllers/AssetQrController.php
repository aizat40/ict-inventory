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
        $account = $request->user()?->fresh();
        abort_unless($account && $account->role !== null && $account->canAuthenticate(), 403);
        abort_unless(Str::isUuid($qr_uuid, 4), 404);

        $device = Device::visibleTo($account)->where('qr_uuid', strtolower($qr_uuid))->firstOrFail(['qr_uuid']);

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
}
