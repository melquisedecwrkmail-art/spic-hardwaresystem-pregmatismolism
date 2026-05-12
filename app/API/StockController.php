<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConsumableStock;
use App\Models\Part;
use App\Services\QrService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function __construct(protected QrService $qrService) {}

    // GET /stock
    public function index(Request $request): JsonResponse
    {
        $stock = ConsumableStock::query()
            ->when($request->type,      fn($q) => $q->ofType($request->type))
            ->when($request->low_stock, fn($q) => $q->lowStock())
            ->paginate(25);

        return response()->json($stock);
    }

    // POST /stock
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type'          => 'required|in:ram,storage,cpu,gpu,psu,other',
            'brand'         => 'nullable|string',
            'model'         => 'nullable|string',
            'qty_available' => 'required|integer|min:0',
            'qty_minimum'   => 'nullable|integer|min:0',
            'specs'         => 'nullable|array',
        ]);

        $stock = ConsumableStock::create($validated);

        return response()->json($stock, 201);
    }

    // PATCH /stock/{stock}
    public function update(Request $request, ConsumableStock $stock): JsonResponse
    {
        $validated = $request->validate([
            'qty_available' => 'sometimes|integer|min:0',
            'qty_minimum'   => 'sometimes|integer|min:0',
            'specs'         => 'sometimes|array',
        ]);

        $stock->update($validated);

        return response()->json($stock);
    }

    // POST /stock/{stock}/deploy
    // Promotes a stock item into a serialized Part with its own QR code
    public function deploy(Request $request, ConsumableStock $stock): JsonResponse
    {
        $validated = $request->validate([
            'serial_number' => 'nullable|string|unique:parts',
            'notes'         => 'nullable|string',
        ]);

        abort_if($stock->qty_available < 1, 422, 'No stock available to deploy.');

        $part = DB::transaction(function () use ($stock, $validated) {
            $stock->decrementStock();

            return Part::create([
                'qr_code'       => $this->qrService->generateCode('part'),
                'type'          => $stock->type,
                'brand'         => $stock->brand,
                'model'         => $stock->model,
                'serial_number' => $validated['serial_number'] ?? null,
                'status'        => 'in_stock',
                'specs'         => $stock->specs,
            ]);
        });

        return response()->json($part, 201);
    }
}