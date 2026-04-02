<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Appointment;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AppointmentController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Appointment::query()->with(['client', 'vehicle', 'mechanic', 'creator']);

        if ($this->currentUser()->role === User::ROLE_MECHANIC) {
            $query->where('assigned_mechanic_id', $this->currentUser()->id);
        }

        $appointments = $query
            ->when($request->filled('status'), fn ($builder) => $builder->where('status', $request->string('status')->toString()))
            ->when($request->filled('assigned_mechanic_id'), fn ($builder) => $builder->where('assigned_mechanic_id', $request->integer('assigned_mechanic_id')))
            ->when($request->filled('date'), fn ($builder) => $builder->whereDate('scheduled_at', $request->string('date')->toString()))
            ->latest('scheduled_at')
            ->paginate((int) $request->integer('per_page', 15));

        return response()->json($appointments);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);

        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'assigned_mechanic_id' => ['nullable', 'exists:users,id'],
            'scheduled_at' => ['required', 'date'],
            'status' => ['nullable', Rule::in(Appointment::STATUSES)],
            'issue_description' => ['required', 'string'],
            'internal_notes' => ['nullable', 'string'],
            'source' => ['nullable', 'string', 'max:100'],
        ]);

        $appointment = Appointment::create([
            ...$validated,
            'created_by_id' => $this->currentUser()->id,
            'status' => $validated['status'] ?? Appointment::STATUS_PENDING,
            'source' => $validated['source'] ?? 'reservation',
        ]);

        return $this->success('Rendez-vous créé.', $appointment->load(['client', 'vehicle', 'mechanic', 'creator']), 201);
    }

    public function show(Appointment $appointment): JsonResponse
    {
        if ($this->currentUser()->role === User::ROLE_MECHANIC && $appointment->assigned_mechanic_id !== $this->currentUser()->id) {
            abort(Response::HTTP_FORBIDDEN, 'Rendez-vous non assigné à ce mécanicien.');
        }

        return $this->success('Rendez-vous récupéré.', $appointment->load(['client', 'vehicle', 'mechanic', 'creator']));
    }

    public function update(Request $request, Appointment $appointment): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);

        $validated = $request->validate([
            'client_id' => ['sometimes', 'required', 'exists:clients,id'],
            'vehicle_id' => ['sometimes', 'required', 'exists:vehicles,id'],
            'assigned_mechanic_id' => ['nullable', 'exists:users,id'],
            'scheduled_at' => ['sometimes', 'required', 'date'],
            'status' => ['sometimes', 'required', Rule::in(Appointment::STATUSES)],
            'issue_description' => ['sometimes', 'required', 'string'],
            'internal_notes' => ['nullable', 'string'],
            'source' => ['nullable', 'string', 'max:100'],
        ]);

        $appointment->update($validated);

        return $this->success('Rendez-vous mis à jour.', $appointment->fresh()->load(['client', 'vehicle', 'mechanic', 'creator']));
    }

    public function destroy(Appointment $appointment): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);
        $appointment->delete();

        return response()->json(['message' => 'Rendez-vous archivé.']);
    }

    public function updateStatus(Request $request, Appointment $appointment): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST, User::ROLE_MECHANIC]);

        if ($this->currentUser()->role === User::ROLE_MECHANIC && $appointment->assigned_mechanic_id !== $this->currentUser()->id) {
            abort(Response::HTTP_FORBIDDEN, 'Rendez-vous non assigné à ce mécanicien.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(Appointment::STATUSES)],
        ]);

        $appointment->update($validated);

        return $this->success('Statut du rendez-vous mis à jour.', $appointment->fresh());
    }

    public function assignMechanic(Request $request, Appointment $appointment): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);

        $validated = $request->validate([
            'assigned_mechanic_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_MECHANIC))],
        ]);

        $appointment->update([
            'assigned_mechanic_id' => $validated['assigned_mechanic_id'],
            'status' => Appointment::STATUS_CONFIRMED,
        ]);

        return $this->success('Mécanicien affecté au rendez-vous.', $appointment->fresh()->load('mechanic'));
    }

    public function convertToWorkOrder(Appointment $appointment): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);

        $workOrder = WorkOrder::firstOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'client_id' => $appointment->client_id,
                'vehicle_id' => $appointment->vehicle_id,
                'assigned_mechanic_id' => $appointment->assigned_mechanic_id,
                'opened_by_id' => $this->currentUser()->id,
                'issue_description' => $appointment->issue_description,
                'status' => WorkOrder::STATUS_OPEN,
                'priority' => 'normal',
                'total_cost' => 0,
            ]
        );

        $appointment->update(['status' => Appointment::STATUS_IN_PROGRESS]);

        return $this->success('Ordre de réparation généré depuis le rendez-vous.', $workOrder->load(['client', 'vehicle', 'mechanic']));
    }
}
