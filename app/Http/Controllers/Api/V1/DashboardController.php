<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Appointment;
use App\Models\Intervention;
use App\Models\Receipt;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;

class DashboardController extends BaseApiController
{
    public function me(): JsonResponse
    {
        $user = $this->currentUser();

        $data = match ($user->role) {
            User::ROLE_DIRECTOR => [
                'role' => $user->role,
                'kpis' => [
                    'users_total' => User::count(),
                    'appointments_today' => Appointment::whereDate('scheduled_at', today())->count(),
                    'active_work_orders' => WorkOrder::whereIn('status', [WorkOrder::STATUS_OPEN, WorkOrder::STATUS_IN_PROGRESS, WorkOrder::STATUS_REPAIRED, WorkOrder::STATUS_READY_FOR_PICKUP])->count(),
                    'revenue_total' => (float) Receipt::where('is_paid', true)->sum('total_amount'),
                ],
            ],
            User::ROLE_RECEPTIONIST => [
                'role' => $user->role,
                'kpis' => [
                    'appointments_today' => Appointment::whereDate('scheduled_at', today())->count(),
                    'pending_appointments' => Appointment::where('status', Appointment::STATUS_PENDING)->count(),
                    'ready_for_pickup' => WorkOrder::where('status', WorkOrder::STATUS_READY_FOR_PICKUP)->count(),
                    'unpaid_receipts' => Receipt::where('is_paid', false)->count(),
                ],
            ],
            default => [
                'role' => $user->role,
                'kpis' => [
                    'assigned_work_orders' => WorkOrder::where('assigned_mechanic_id', $user->id)->count(),
                    'in_progress' => WorkOrder::where('assigned_mechanic_id', $user->id)->where('status', WorkOrder::STATUS_IN_PROGRESS)->count(),
                    'repaired' => WorkOrder::where('assigned_mechanic_id', $user->id)->where('status', WorkOrder::STATUS_REPAIRED)->count(),
                    'interventions_total' => Intervention::where('mechanic_id', $user->id)->count(),
                ],
                'upcoming_appointments' => Appointment::where('assigned_mechanic_id', $user->id)->whereDate('scheduled_at', '>=', today())->orderBy('scheduled_at')->limit(10)->get(),
            ],
        };

        return $this->success('Dashboard récupéré.', $data);
    }
}
