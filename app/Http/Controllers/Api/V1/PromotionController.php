<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Promotion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromotionController extends BaseApiController
{
    public function publicIndex(): JsonResponse
    {
        $promotions = Promotion::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->latest('id')
            ->get();

        return response()->json(['data' => $promotions]);
    }

    public function index(Request $request): JsonResponse
    {
        $promotions = Promotion::query()->with('creator')->latest('id')->paginate((int) $request->integer('per_page', 15));
        return response()->json($promotions);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $promotion = Promotion::create([
            ...$validated,
            'created_by_id' => $this->currentUser()->id,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return $this->success('Promotion créée.', $promotion->load('creator'), 201);
    }

    public function show(Promotion $promotion): JsonResponse
    {
        return $this->success('Promotion récupérée.', $promotion->load('creator'));
    }

    public function update(Request $request, Promotion $promotion): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $promotion->update($validated);

        return $this->success('Promotion mise à jour.', $promotion->fresh()->load('creator'));
    }

    public function destroy(Promotion $promotion): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);
        $promotion->delete();

        return response()->json(['message' => 'Promotion archivée.']);
    }
}
