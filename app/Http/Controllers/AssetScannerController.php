<?php

namespace App\Http\Controllers;

use App\Services\AssetQrCodeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AssetScannerController extends Controller
{
    public function __invoke(Request $request, AssetQrCodeService $qr): Response
    {
        $account = $request->user()?->fresh();
        abort_unless($account && $account->role !== null && $account->canAuthenticate(), 403);

        $inventory = match ($account->role) {
            'super_admin' => 'super-admin.devices.index',
            'contractor_admin' => 'contractor.inventory.index',
            'user' => 'user.inventory.index',
        };
        $example = '00000000-0000-4000-8000-000000000000';
        $prefix = substr($qr->payload($example), 0, -strlen($example));

        return response()->view('assets.scanner', compact('inventory', 'prefix'), 200, [
            'Cache-Control' => 'private, no-store',
            'Permissions-Policy' => 'camera=(self), microphone=()',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
