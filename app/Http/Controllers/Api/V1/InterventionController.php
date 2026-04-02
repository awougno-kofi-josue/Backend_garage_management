<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Intervention;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class InterventionController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Intervention::query()->with(['workOrder.client', 'workOrder.vehicle', 'mechanic']);

        if ($this->currentUser()->role === User::ROLE_MECHANIC) {
            $query->where(function ($builder) {
                $builder->where('mechanic_id', $this->currentUser()->id)
                    ->orWhereHas('workOrder', fn ($workOrderQuery) => $workOrderQuery->where('assigned_mechanic_id', $this->currentUser()->id));
            });
        }

        $interventions = $query
            ->when($request->filled('work_order_id'), fn ($builder) => $builder->where('work_order_id', $request->integer('work_order_id')))
            ->latest('id')
            ->paginate((int) $request->integer('per_page', 15));

        return response()->json($interventions);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_MECHANIC]);

        $validated = $request->validate([
            'work_order_id' => ['required', 'exists:work_orders,id'],
            'mechanic_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_MECHANIC))],
            'title' => ['required', 'string', 'max:255'],
            'details' => ['required', 'string'],
            'diagnosis' => ['nullable', 'string'],
            'solution' => ['nullable', 'string'],
            'tools_used' => ['nullable', 'array'],
            'tools_used.*' => ['string'],
            'labor_hours' => ['nullable', 'numeric', 'min:0'],
            'labor_cost' => ['nullable', 'numeric', 'min:0'],
            'parts_cost' => ['nullable', 'numeric', 'min:0'],
            'started_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date'],
        ]);

        $workOrder = WorkOrder::findOrFail($validated['work_order_id']);

        if ($this->currentUser()->role === User::ROLE_MECHANIC && $workOrder->assigned_mechanic_id !== $this->currentUser()->id) {
            abort(Response::HTTP_FORBIDDEN, 'Ordre non assigné à ce mécanicien.');
        }

        $intervention = Intervention::create([
            ...$validated,
            'mechanic_id' => $validated['mechanic_id'] ?? $this->currentUser()->id,
            'labor_hours' => $validated['labor_hours'] ?? 0,
            'labor_cost' => $validated['labor_cost'] ?? 0,
            'parts_cost' => $validated['parts_cost'] ?? 0,
        ]);

        $workOrder->recalculateTotalCost();

        return $this->success('Intervention enregistrée.', $intervention->load(['workOrder', 'mechanic']), 201);
    }

    public function show(Intervention $intervention): JsonResponse
    {
        if ($this->currentUser()->role === User::ROLE_MECHANIC && $intervention->mechanic_id !== $this->currentUser()->id && $intervention->workOrder?->assigned_mechanic_id !== $this->currentUser()->id) {
            abort(Response::HTTP_FORBIDDEN, 'Intervention non autorisée.');
        }

        return $this->success('Intervention récupérée.', $intervention->load(['workOrder.client', 'workOrder.vehicle', 'mechanic']));
    }

    public function update(Request $request, Intervention $intervention): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_MECHANIC]);

        if ($this->currentUser()->role === User::ROLE_MECHANIC && $intervention->mechanic_id !== $this->currentUser()->id) {
            abort(Response::HTTP_FORBIDDEN, 'Intervention non autorisée.');
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'details' => ['sometimes', 'required', 'string'],
            'diagnosis' => ['nullable', 'string'],
            'solution' => ['nullable', 'string'],
            'tools_used' => ['nullable', 'array'],
            'tools_used.*' => ['string'],
            'labor_hours' => ['nullable', 'numeric', 'min:0'],
            'labor_cost' => ['nullable', 'numeric', 'min:0'],
            'parts_cost' => ['nullable', 'numeric', 'min:0'],
            'started_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date'],
        ]);

        $intervention->update($validated);
        $intervention->workOrder?->recalculateTotalCost();

        return $this->success('Intervention mise à jour.', $intervention->fresh()->load(['workOrder', 'mechanic']));
    }

    public function destroy(Intervention $intervention): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_MECHANIC]);

        if ($this->currentUser()->role === User::ROLE_MECHANIC && $intervention->mechanic_id !== $this->currentUser()->id) {
            abort(Response::HTTP_FORBIDDEN, 'Intervention non autorisée.');
        }

        $workOrder = $intervention->workOrder;
        $intervention->delete();
        $workOrder?->recalculateTotalCost();

        return response()->json(['message' => 'Intervention supprimée.']);
    }
}
