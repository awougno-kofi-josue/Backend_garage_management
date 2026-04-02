<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Receipt;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReceiptController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $receipts = Receipt::query()
            ->with(['workOrder.client', 'workOrder.vehicle', 'releaser'])
            ->latest('issued_at')
            ->paginate((int) $request->integer('per_page', 15));

        return response()->json($receipts);
    }

    public function show(Receipt $receipt): JsonResponse
    {
        return $this->success('Reçu récupéré.', $receipt->load(['workOrder.client', 'workOrder.vehicle', 'releaser']));
    }

    public function markPaid(Receipt $receipt): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);

        $receipt->update([
            'is_paid' => true,
            'paid_at' => now(),
        ]);

        return $this->success('Reçu marqué comme payé.', $receipt->fresh());
    }
}
