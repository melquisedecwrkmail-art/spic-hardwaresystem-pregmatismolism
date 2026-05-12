<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PulseLog;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PulseController extends Controller
{
    // GET /pulse
    public function index(Request $request): JsonResponse
    {
        $logs = PulseLog::query()
            ->when($request->entity_type, fn($q) => $q->where('entity_type', $request->entity_type))
            ->when($request->action,      fn($q) => $q->where('action', $request->action))
            ->when($request->user_id,     fn($q) => $q->where('performed_by', $request->user_id))
            ->when($request->from,        fn($q) => $q->where('created_at', '>=', $request->from))
            ->when($request->to,          fn($q) => $q->where('created_at', '<=', $request->to))
            ->with('performer')
            ->orderByDesc('created_at')
            ->paginate(50);

        return response()->json($logs);
    }

    // GET /pulse/{entityType}/{entityId}
    public function forEntity(string $entityType, string $entityId): JsonResponse
    {
        $logs = PulseLog::forEntity($entityType, $entityId)
            ->with('performer')
            ->orderByDesc('created_at')
            ->paginate(50);

        return response()->json($logs);
    }
}