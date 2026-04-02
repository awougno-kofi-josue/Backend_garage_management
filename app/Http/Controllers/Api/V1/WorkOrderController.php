<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Appointment;
use App\Models\Receipt;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class WorkOrderController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = WorkOrder::query()->with(['client', 'vehicle', 'mechanic', 'appointment', 'receipt']);

        if ($this->currentUser()->role === User::ROLE_MECHANIC) {
            $query->where('assigned_mechanic_id', $this->currentUser()->id);
        }

        $workOrders = $query
            ->when($request->filled('status'), fn ($builder) => $builder->where('status', $request->string('status')->toString()))
            ->when($request->filled('assigned_mechanic_id'), fn ($builder) => $builder->where('assigned_mechanic_id', $request->integer('assigned_mechanic_id')))
            ->when($request->filled('reference'), fn ($builder) => $builder->where('reference', 'like', '%'.$request->string('reference')->toString().'%'))
            ->latest('id')
            ->paginate((int) $request->integer('per_page', 15));

        return response()->json($workOrders);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);

        $validated = $request->validate([
            'appointment_id' => ['nullable', 'exists:appointments,id'],
            'client_id' => ['required', 'exists:clients,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'assigned_mechanic_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_MECHANIC))],
            'issue_description' => ['required', 'string'],
            'diagnosis_summary' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in(WorkOrder::STATUSES)],
            'priority' => ['nullable', Rule::in(WorkOrder::PRIORITIES)],
            'estimated_delivery_at' => ['nullable', 'date'],
        ]);

        $workOrder = WorkOrder::create([
            ...$validated,
            'opened_by_id' => $this->currentUser()->id,
            'status' => $validated['status'] ?? WorkOrder::STATUS_OPEN,
            'priority' => $validated['priority'] ?? 'normal',
            'total_cost' => 0,
        ]);

        if ($workOrder->appointment_id) {
            $workOrder->appointment?->update(['status' => Appointment::STATUS_IN_PROGRESS]);
        }

        return $this->success('Ordre de réparation créé.', $workOrder->load(['client', 'vehicle', 'mechanic', 'appointment']), 201);
    }

    public function show(WorkOrder $workOrder): JsonResponse
    {
        if ($this->currentUser()->role === User::ROLE_MECHANIC && $workOrder->assigned_mechanic_id !== $this->currentUser()->id) {
            abort(Response::HTTP_FORBIDDEN, 'Ordre non assigné à ce mécanicien.');
        }

        return $this->success('Ordre de réparation récupéré.', $workOrder->load(['client', 'vehicle', 'mechanic', 'appointment', 'interventions.mechanic', 'receipt']));
    }

    public function update(Request $request, WorkOrder $workOrder): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);

        $validated = $request->validate([
            'client_id' => ['sometimes', 'required', 'exists:clients,id'],
            'vehicle_id' => ['sometimes', 'required', 'exists:vehicles,id'],
            'assigned_mechanic_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_MECHANIC))],
            'issue_description' => ['sometimes', 'required', 'string'],
            'diagnosis_summary' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(WorkOrder::STATUSES)],
            'priority' => ['nullable', Rule::in(WorkOrder::PRIORITIES)],
            'estimated_delivery_at' => ['nullable', 'date'],
        ]);

        $workOrder->update($validated);

        return $this->success('Ordre de réparation mis à jour.', $workOrder->fresh()->load(['client', 'vehicle', 'mechanic', 'appointment']));
    }

    public function destroy(WorkOrder $workOrder): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);
        $workOrder->delete();

        return response()->json(['message' => 'Ordre de réparation archivé.']);
    }

    public function updateStatus(Request $request, WorkOrder $workOrder): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(WorkOrder::STATUSES)],
        ]);

        $user = $this->currentUser();

        if ($user->role === User::ROLE_MECHANIC) {
            abort_unless($workOrder->assigned_mechanic_id === $user->id, Response::HTTP_FORBIDDEN, 'Ordre non assigné à ce mécanicien.');
            abort_unless(in_array($validated['status'], [WorkOrder::STATUS_IN_PROGRESS, WorkOrder::STATUS_REPAIRED], true), Response::HTTP_FORBIDDEN, 'Le mécanicien ne peut appliquer que les statuts in_progress ou repaired.');
        } else {
            $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);
        }

        $payload = ['status' => $validated['status']];

        if ($validated['status'] === WorkOrder::STATUS_DELIVERED) {
            $payload['delivered_at'] = now();
        }

        $workOrder->update($payload);

        if ($workOrder->appointment) {
            $appointmentStatus = match ($validated['status']) {
                WorkOrder::STATUS_IN_PROGRESS => Appointment::STATUS_IN_PROGRESS,
                WorkOrder::STATUS_DELIVERED => Appointment::STATUS_COMPLETED,
                WorkOrder::STATUS_CANCELLED => Appointment::STATUS_CANCELLED,
                default => $workOrder->appointment->status,
            };

            $workOrder->appointment->update(['status' => $appointmentStatus]);
        }

        return $this->success('Statut de l’ordre de réparation mis à jour.', $workOrder->fresh());
    }

    public function assignMechanic(Request $request, WorkOrder $workOrder): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);

        $validated = $request->validate([
            'assigned_mechanic_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_MECHANIC))],
        ]);

        $workOrder->update(['assigned_mechanic_id' => $validated['assigned_mechanic_id']]);
        $workOrder->appointment?->update(['assigned_mechanic_id' => $validated['assigned_mechanic_id'], 'status' => Appointment::STATUS_CONFIRMED]);

        return $this->success('Mécanicien affecté à l’ordre de réparation.', $workOrder->fresh()->load('mechanic'));
    }

    public function generateReceipt(Request $request, WorkOrder $workOrder): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);
        $workOrder->recalculateTotalCost();
        $workOrder->refresh();

        $validated = $request->validate([
            'notes' => ['nullable', 'string'],
            'is_paid' => ['nullable', 'boolean'],
        ]);

        $receipt = Receipt::updateOrCreate(
            ['work_order_id' => $workOrder->id],
            [
                'released_by_id' => $this->currentUser()->id,
                'total_amount' => $workOrder->total_cost,
                'issued_at' => now(),
                'notes' => $validated['notes'] ?? null,
                'is_paid' => $validated['is_paid'] ?? false,
                'paid_at' => ($validated['is_paid'] ?? false) ? now() : null,
            ]
        );

        if ($workOrder->status === WorkOrder::STATUS_REPAIRED) {
            $workOrder->update(['status' => WorkOrder::STATUS_READY_FOR_PICKUP]);
        }

        return $this->success('Reçu généré.', $receipt->load(['workOrder.client', 'workOrder.vehicle', 'releaser']));
    }
}
