<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Models\SchoolGateDevice;
use App\Modules\Attendance\Services\GateMovementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Phase 9 (GA-2): Device ingestion API (`POST /api/gate/events`).
 * Authenticated strictly by registered device bearer token (D11), rate-limited,
 * idempotent, and branch-isolated. Never accepts raw student_id.
 */
final class GateDeviceIngestionController extends Controller
{
    public function __construct(
        private readonly GateMovementService $gateService,
    ) {}

    public function ingest(Request $request): JsonResponse
    {
        $plainToken = (string) ($request->bearerToken() ?: $request->header('X-Gate-Device-Token', ''));
        $device = SchoolGateDevice::findActiveByPlainToken($plainToken);

        if ($device === null) {
            return response()->json([
                'message' => 'Unauthenticated gate device.',
            ], 401);
        }

        $validated = $request->validate([
            'events' => ['required', 'array', 'min:1', 'max:200'],
            'events.*.card_identifier' => ['required', 'string', 'max:120'],
            'events.*.direction' => ['required', 'string', 'in:in,out'],
            'events.*.occurred_at' => ['required', 'date'],
            'events.*.idempotency_key' => ['required', 'string', 'max:120'],
        ]);

        /** @var list<array{card_identifier: string, direction: string, occurred_at: string, idempotency_key: string}> $events */
        $events = array_values($validated['events']);

        $result = $this->gateService->ingestDeviceBatch($device, $events);

        return response()->json([
            'device_id' => $device->id,
            'branch_id' => $device->branch_id,
            ...$result,
        ], 200);
    }
}
