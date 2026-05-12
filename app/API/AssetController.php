<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Services\AssetService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AssetController extends Controller
{
    public function __construct(protected AssetService $assetService) {}

    // GET /assets
    public function index(Request $request): JsonResponse
    {
        $assets = Asset::query()
            ->when($request->status,   fn($q) => $q->where('status', $request->status))
            ->when($request->location, fn($q) => $q->atLocation($request->location))
            ->when($request->search,   fn($q) => $q->where('name', 'ilike', "%{$request->search}%"))
            ->with('assignedUser')
            ->withCount('alerts')
            ->paginate(25);

        return response()->json($assets);
    }

    // POST /assets
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'serial_number'    => 'nullable|string|unique:assets',
            'status'           => 'in:active,in_repair,retired,missing',
            'office_location'  => 'nullable|string',
            'assigned_user_id' => 'nullable|uuid|exists:users,id',
            'specs'            => 'nullable|array',
            'purchased_at'     => 'nullable|date',
        ]);

        $asset = $this->assetService->create($validated, $request->user());

        return response()->json($asset, 201);
    }

    // GET /assets/qr/{qrCode}
    public function findByQr(string $qrCode): JsonResponse
    {
        $asset = Asset::byQr($qrCode)
            ->with(['assignedUser', 'currentParts', 'alerts' => fn($q) => $q->unresolved()])
            ->firstOrFail();

        return response()->json($asset);
    }

    // GET /assets/{asset}
    public function show(Asset $asset): JsonResponse
    {
        $asset->load([
            'assignedUser',
            'currentParts.part',
            'alerts' => fn($q) => $q->unresolved()->orderBy('severity'),
        ]);

        return response()->json($asset);
    }

    // PATCH /assets/{asset}
    public function update(Request $request, Asset $asset): JsonResponse
    {
        $validated = $request->validate([
            'name'             => 'sometimes|string|max:255',
            'status'           => 'sometimes|in:active,in_repair,retired,missing',
            'office_location'  => 'sometimes|nullable|string',
            'assigned_user_id' => 'sometimes|nullable|uuid|exists:users,id',
            'specs'            => 'sometimes|array',
        ]);

        $asset = $this->assetService->update($asset, $validated, $request->user());

        return response()->json($asset);
    }

    // GET /assets/{asset}/parts
    public function currentParts(Asset $asset): JsonResponse
    {
        $parts = $asset->currentParts()->with('part')->get();

        return response()->json($parts);
    }

    // GET /assets/{asset}/pulse
    public function pulse(Asset $asset): JsonResponse
    {
        $logs = $asset->pulseLogs()
            ->with('performer')
            ->paginate(50);

        return response()->json($logs);
    }
}