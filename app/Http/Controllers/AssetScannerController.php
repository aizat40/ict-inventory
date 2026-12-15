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
        $layout = match ($account->role) {
            'super_admin' => 'layouts.super-admin',
            'contractor_admin' => 'layouts.contractor',
            'user' => 'layouts.user-workspace',
        };
        $contractor = $account->role === 'contractor_admin' ? $account->contractor : null;
        $example = '00000000-0000-4000-8000-000000000000';
        $prefix = substr($qr->payload($example), 0, -strlen($example));

        return response()->view('assets.scanner', compact('inventory', 'layout', 'contractor', 'prefix'), 200, [
            'Cache-Control' => 'private, no-store',
            'Permissions-Policy' => 'camera=(self), microphone=()',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
