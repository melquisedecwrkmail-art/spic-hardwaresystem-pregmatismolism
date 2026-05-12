<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Part;
use App\Services\PartInstallationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PartController extends Controller
{
    public function __construct(protected PartInstallationService $installService) {}

    // GET /parts
    public function index(Request $request): JsonResponse
    {
        $parts = Part::query()
            ->when($request->type,   fn($q) => $q->ofType($request->type))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->where('model', 'ilike', "%{$request->search}%"))
            ->with('currentInstallation.asset')
            ->paginate(25);

        return response()->json($parts);
    }

    // POST /parts
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type'          => 'required|in:cpu,ram,storage,gpu,psu,other',
            'brand'         => 'nullable|string',
            'model'         => 'nullable|string',
            'serial_number' => 'nullable|string|unique:parts',
            'specs'         => 'nullable|array',
            'purchased_at'  => 'nullable|date',
        ]);

        $part = $this->installService->registerPart($validated, $request->user());

        return response()->json($part, 201);
    }

    // GET /parts/qr/{qrCode}
    public function findByQr(string $qrCode): JsonResponse
    {
        $part = Part::byQr($qrCode)
            ->with('currentInstallation.asset')
            ->firstOrFail();

        return response()->json($part);
    }

    // GET /parts/{part}
    public function show(Part $part): JsonResponse
    {
        $part->load([
            'installations.asset',
            'installations.installedBy',
            'currentInstallation.asset',
        ]);

        return response()->json($part);
    }

    // POST /parts/{part}/install
    public function install(Request $request, Part $part): JsonResponse
    {
        $validated = $request->validate([
            'asset_id' => 'required|uuid|exists:assets,id',
            'notes'    => 'nullable|string',
        ]);

        $installation = $this->installService->install(
            part: $part,
            assetId: $validated['asset_id'],
            user: $request->user(),
            notes: $validated['notes'] ?? null,
        );

        return response()->json($installation, 201);
    }

    // POST /parts/{part}/remove
    public function remove(Request $request, Part $part): JsonResponse
    {
        $validated = $request->validate([
            'notes' => 'nullable|string',
        ]);

        $installation = $this->installService->remove(
            part: $part,
            user: $request->user(),
            notes: $validated['notes'] ?? null,
        );

        return response()->json($installation);
    }
}