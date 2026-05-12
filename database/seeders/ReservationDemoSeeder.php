<?php

namespace Database\Seeders;

use App\Models\Hotel;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ReservationDemoSeeder extends Seeder
{
    /**
     * Crée un jeu de réservations de démo (environ 25)
     * pour illustrer le workflow des états de chambres.
     */
    public function run(): void
    {
        // Si des réservations existent déjà, on ne rajoute pas de doublons
        if (Reservation::query()->exists()) {
            return;
        }

        // On cible explicitement l'hôtel principal "HotelPro"
        $hotel = Hotel::where('name', 'HotelPro')->first();

        if (!$hotel) {
            return;
        }

        // Récupérer ou créer quelques types de chambres pour cet hôtel
        $roomTypes = RoomType::where('hotel_id', $hotel->id)->get();
        if ($roomTypes->isEmpty()) {
            $roomTypes = collect([
                RoomType::create([
                    'hotel_id' => $hotel->id,
                    'name' => 'Standard',
                    'capacity' => 2,
                ]),
                RoomType::create([
                    'hotel_id' => $hotel->id,
                    'name' => 'Suite',
                    'capacity' => 4,
                ]),
            ]);
        }

        // Récupérer ou créer quelques chambres pour cet hôtel
        $rooms = Room::where('hotel_id', $hotel->id)->get();
        if ($rooms->isEmpty()) {
            foreach (range(101, 110) as $number) {
                $rooms->push(Room::create([
                    'hotel_id' => $hotel->id,
                    'room_type_id' => $roomTypes->random()->id,
                    'room_number' => (string) $number,
                    'floor' => (int) floor($number / 100),
                    'status' => 'available',
                    'occupation_state' => 'free',
                    'cleaning_state' => 'none',
                    'technical_state' => 'normal',
                ]));
            }
        }

        // Utilisateur "réceptionniste" pour les champs validated_by / checked_*_by
        $receptionist = User::role('receptionist')
            ->where('hotel_id', $hotel->id)
            ->first();

        $today = Carbon::today();

        $reservationsData = [];

        // 1) Réservations en attente (futures, sans chambre encore assignée)
        foreach (range(1, 5) as $i) {
            $checkIn = $today->copy()->addDays($i);
            $checkOut = $checkIn->copy()->addDays(rand(1, 5));
            $reservationsData[] = [
                'status' => 'pending',
                'room' => null,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
            ];
        }

        // 2) Réservations validées (futures, chambre potentiellement assignée)
        foreach (range(1, 8) as $i) {
            $checkIn = $today->copy()->addDays(rand(1, 10));
            $checkOut = $checkIn->copy()->addDays(rand(1, 5));
            $room = (rand(0, 1) === 1) ? $rooms->random() : null;
            $reservationsData[] = [
                'status' => 'validated',
                'room' => $room,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
            ];
        }

        // 3) Réservations actuellement en séjour (checked_in, chambre occupée)
        foreach (range(1, 7) as $i) {
            $room = $rooms->random();
            $checkIn = $today->copy()->subDays(rand(0, 2));
            $checkOut = $today->copy()->addDays(rand(1, 3));
            $reservationsData[] = [
                'status' => 'checked_in',
                'room' => $room,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
            ];
        }

        // 4) Séjours terminés (checked_out, chambre à libérer/nettoyer)
        foreach (range(1, 5) as $i) {
            $room = $rooms->random();
            $checkIn = $today->copy()->subDays(rand(3, 7));
            $checkOut = $today->copy()->subDay();
            $reservationsData[] = [
                'status' => 'checked_out',
                'room' => $room,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
            ];
        }

        $firstNames = ['Jean', 'Marie', 'Pierre', 'Sophie', 'Luc', 'Amélie', 'Thomas', 'Julie', 'Nicolas', 'Emma'];
        $lastNames = ['Dupont', 'Martin', 'Bernard', 'Dubois', 'Laurent', 'Simon', 'Michel', 'Lefebvre', 'Leroy', 'Moreau'];

        foreach ($reservationsData as $index => $config) {
            $firstName = $firstNames[array_rand($firstNames)];
            $lastName = $lastNames[array_rand($lastNames)];

            $room = $config['room'];
            $roomTypeId = $room ? $room->room_type_id : $roomTypes->random()->id;

            $reservation = Reservation::create([
                'hotel_id' => $hotel->id,
                'room_type_id' => $roomTypeId,
                'room_id' => $room?->id,
                'status' => $config['status'],
                'group_code' => null,
                'data' => [
                    'prenom' => $firstName,
                    'nom' => $lastName,
                    'email' => strtolower($firstName . '.' . $lastName . ($index + 1) . '@example.com'),
                    'telephone' => '+33 6 ' . rand(10, 99) . ' ' . rand(10, 99) . ' ' . rand(10, 99) . ' ' . rand(10, 99),
                    'type_reservation' => 'individuel',
                    'nombre_personnes' => rand(1, 4),
                ],
                'check_in_date' => $config['check_in'],
                'check_out_date' => $config['check_out'],
                'validated_at' => in_array($config['status'], ['validated', 'checked_in', 'checked_out'], true) ? $today->copy()->subDay() : null,
                'validated_by' => $receptionist?->id,
                'checked_in_at' => in_array($config['status'], ['checked_in', 'checked_out'], true) ? $config['check_in']->copy()->addHours(14) : null,
                'checked_in_by' => in_array($config['status'], ['checked_in', 'checked_out'], true) ? $receptionist?->id : null,
                'checked_out_at' => $config['status'] === 'checked_out' ? $config['check_out']->copy()->addHours(11) : null,
                'checked_out_by' => $config['status'] === 'checked_out' ? $receptionist?->id : null,
                'total_amount' => rand(200, 1200),
                'paid_amount' => rand(100, 1200),
                'payment_method' => 'card',
            ]);

            // Mettre à jour l'état de la chambre en fonction du statut
            if ($room) {
                if ($config['status'] === 'checked_in') {
                    $room->occupation_state = 'occupied';
                    $room->cleaning_state = 'none';
                } elseif ($config['status'] === 'checked_out') {
                    $room->occupation_state = 'free';
                    $room->cleaning_state = 'pending';
                }

                $room->syncStatusFromStates();
            }
        }
    }
}

