<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Alert;
use App\Services\AuditorService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AgentController extends Controller
{
    public function __construct(protected AuditorService $auditorService) {}

    // POST /agent/heartbeat
    public function heartbeat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'asset_qr'              => 'required|string',
            'hardware'              => 'required|array',
            'hardware.*.type'       => 'required|string',
            'hardware.*.serial'     => 'required|string',
            'hardware.*.model'      => 'nullable|string',
        ]);

        $asset = Asset::byQr($validated['asset_qr'])->firstOrFail();

        $result = $this->auditorService->reconcile(
            asset: $asset,
            reportedHardware: $validated['hardware'],
        );

        return response()->json([
            'asset_id'    => $asset->id,
            'status'      => $result['status'],   // 'ok' or 'mismatch'
            'mismatches'  => $result['mismatches'],
        ]);
    }
}