<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Intervention;
use App\Models\Promotion;
use App\Models\Receipt;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $director = User::updateOrCreate(
            ['email' => 'director@garage.local'],
            [
                'name' => 'Directeur Démo',
                'phone' => '+221700000001',
                'role' => User::ROLE_DIRECTOR,
                'password' => Hash::make('Garage@2026'),
                'is_active' => true,
            ]
        );

        $receptionist = User::updateOrCreate(
            ['email' => 'reception@garage.local'],
            [
                'name' => 'Réceptionniste Démo',
                'phone' => '+221700000002',
                'role' => User::ROLE_RECEPTIONIST,
                'password' => Hash::make('Garage@2026'),
                'is_active' => true,
            ]
        );

        $mechanic = User::updateOrCreate(
            ['email' => 'mechanic@garage.local'],
            [
                'name' => 'Mécanicien Démo',
                'phone' => '+221700000003',
                'role' => User::ROLE_MECHANIC,
                'password' => Hash::make('Garage@2026'),
                'is_active' => true,
            ]
        );

        $client = Client::updateOrCreate(
            ['phone' => '+221760000111'],
            [
                'first_name' => 'Aminata',
                'last_name' => 'Diallo',
                'email' => 'aminata.diallo@example.com',
                'address' => 'Dakar, Sénégal',
                'notes' => 'Cliente fidèle',
            ]
        );

        $vehicle = Vehicle::updateOrCreate(
            ['registration_number' => 'DK-1234-AA'],
            [
                'client_id' => $client->id,
                'make' => 'Toyota',
                'model' => 'Corolla',
                'year' => 2018,
                'color' => 'Gris',
                'vin' => 'JTDBR32E720123456',
                'mileage' => 85200,
                'fuel_type' => 'Essence',
                'notes' => 'Entretien périodique',
            ]
        );

        $appointment = Appointment::updateOrCreate(
            ['client_id' => $client->id, 'vehicle_id' => $vehicle->id, 'scheduled_at' => now()->addDay()->startOfHour()],
            [
                'assigned_mechanic_id' => $mechanic->id,
                'created_by_id' => $receptionist->id,
                'status' => Appointment::STATUS_CONFIRMED,
                'issue_description' => 'Bruit au freinage et révision générale.',
                'internal_notes' => 'Prévoir essai routier.',
                'source' => 'reservation',
            ]
        );

        $workOrder = WorkOrder::updateOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'client_id' => $client->id,
                'vehicle_id' => $vehicle->id,
                'assigned_mechanic_id' => $mechanic->id,
                'opened_by_id' => $receptionist->id,
                'issue_description' => 'Diagnostic freinage et entretien complet.',
                'diagnosis_summary' => 'Plaquettes usées, huile à remplacer.',
                'status' => WorkOrder::STATUS_IN_PROGRESS,
                'priority' => 'high',
                'estimated_delivery_at' => now()->addDays(2),
                'total_cost' => 0,
            ]
        );

        $intervention = Intervention::updateOrCreate(
            ['work_order_id' => $workOrder->id, 'title' => 'Remplacement plaquettes avant'],
            [
                'mechanic_id' => $mechanic->id,
                'details' => 'Démontage, remplacement, contrôle et essai.',
                'diagnosis' => 'Usure avancée des plaquettes avant.',
                'solution' => 'Plaquettes remplacées, disque nettoyé.',
                'tools_used' => ['cric', 'clé dynamométrique', 'repousse piston'],
                'labor_hours' => 2.5,
                'labor_cost' => 35000,
                'parts_cost' => 28000,
                'started_at' => now()->subHours(3),
                'completed_at' => now()->subHour(),
            ]
        );

        $workOrder->recalculateTotalCost();
        $workOrder->refresh();

        Receipt::updateOrCreate(
            ['work_order_id' => $workOrder->id],
            [
                'released_by_id' => $receptionist->id,
                'total_amount' => $workOrder->total_cost,
                'issued_at' => now(),
                'notes' => 'Montant démo calculé automatiquement.',
                'is_paid' => false,
            ]
        );

        Promotion::updateOrCreate(
            ['title' => 'Révision de printemps'],
            [
                'created_by_id' => $receptionist->id,
                'description' => '10% de remise sur les forfaits de révision.',
                'discount_percent' => 10,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addDays(30),
                'is_active' => true,
            ]
        );
    }
}
