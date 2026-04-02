<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VehicleController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $vehicles = Vehicle::query()
            ->with('client')
            ->when($request->filled('client_id'), fn ($query) => $query->where('client_id', $request->integer('client_id')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('registration_number', 'like', "%{$search}%")
                        ->orWhere('make', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('vin', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate((int) $request->integer('per_page', 15));

        return response()->json($vehicles);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);

        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'registration_number' => ['required', 'string', 'max:100', 'unique:vehicles,registration_number'],
            'make' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:1950,2100'],
            'color' => ['nullable', 'string', 'max:50'],
            'vin' => ['nullable', 'string', 'max:100', 'unique:vehicles,vin'],
            'mileage' => ['nullable', 'integer', 'min:0'],
            'fuel_type' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        $vehicle = Vehicle::create($validated);

        return $this->success('Véhicule créé.', $vehicle->load('client'), 201);
    }

    public function show(Vehicle $vehicle): JsonResponse
    {
        return $this->success('Véhicule récupéré.', $vehicle->load(['client', 'appointments', 'workOrders']));
    }

    public function update(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);

        $validated = $request->validate([
            'client_id' => ['sometimes', 'required', 'exists:clients,id'],
            'registration_number' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('vehicles', 'registration_number')->ignore($vehicle->id)],
            'make' => ['sometimes', 'required', 'string', 'max:100'],
            'model' => ['sometimes', 'required', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:1950,2100'],
            'color' => ['nullable', 'string', 'max:50'],
            'vin' => ['nullable', 'string', 'max:100', Rule::unique('vehicles', 'vin')->ignore($vehicle->id)],
            'mileage' => ['nullable', 'integer', 'min:0'],
            'fuel_type' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        $vehicle->update($validated);

        return $this->success('Véhicule mis à jour.', $vehicle->fresh()->load('client'));
    }

    public function destroy(Vehicle $vehicle): JsonResponse
    {
        $this->ensureRole([User::ROLE_DIRECTOR, User::ROLE_RECEPTIONIST]);
        $vehicle->delete();

        return response()->json(['message' => 'Véhicule archivé.']);
    }
}
