<?php

namespace App\Http\Controllers\HotelAdmin;

use App\Http\Controllers\Controller;
use App\Models\Panne;
use App\Models\Reservation;
use App\Models\Room;
use App\Modules\Laundry\Models\ClientLinen;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        $hotel = Auth::user()->hotel;

        if (!$hotel) {
            abort(404, 'Aucun hôtel assigné');
        }

        $month = max(1, min(12, (int) $request->get('month', now()->month)));
        $year = max(2000, min(2100, (int) $request->get('year', now()->year)));
        $selectedTypes = collect($request->input('event_types', ['reservation', 'maintenance', 'linen']))
            ->intersect(['reservation', 'maintenance', 'linen'])
            ->values();

        if ($selectedTypes->isEmpty()) {
            $selectedTypes = collect(['reservation', 'maintenance', 'linen']);
        }

        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();
        $gridStart = $startDate->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $endDate->copy()->endOfWeek(Carbon::SUNDAY);

        $reservations = Reservation::where('hotel_id', $hotel->id)
            ->where('status', '!=', 'rejected')
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereBetween('check_in_date', [$startDate, $endDate])
                    ->orWhereBetween('check_out_date', [$startDate, $endDate])
                    ->orWhere(function ($q) use ($startDate, $endDate) {
                        $q->where('check_in_date', '<', $startDate)
                            ->where('check_out_date', '>', $endDate);
                    });
            })
            ->with(['roomType', 'room'])
            ->get();

        $pannes = Panne::where('hotel_id', $hotel->id)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with('room')
            ->get();

        $linenOrders = ClientLinen::where('hotel_id', $hotel->id)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with('reservation.room')
            ->get();

        $eventsByDate = $this->buildEventsByDate($reservations, $pannes, $linenOrders, $selectedTypes, $startDate, $endDate);
        $weeks = $this->buildCalendarWeeks($gridStart, $gridEnd, $month);
        $currentMonthLabel = $startDate->translatedFormat('F Y');
        $prevMonth = $startDate->copy()->subMonthNoOverflow();
        $nextMonth = $startDate->copy()->addMonthNoOverflow();

        $stats = [
            'total' => $reservations->count(),
            'available_rooms' => Room::where('hotel_id', $hotel->id)
                ->where('status', 'available')
                ->count(),
            'occupied_rooms' => Room::where('hotel_id', $hotel->id)
                ->where('status', 'occupied')
                ->count(),
            'pannes_actives' => $pannes->where('status', '!=', 'resolved')->count(),
            'events_total' => collect($eventsByDate)->flatten(1)->count(),
        ];

        return view('hotel.calendar', compact(
            'stats',
            'month',
            'year',
            'weeks',
            'eventsByDate',
            'selectedTypes',
            'currentMonthLabel',
            'prevMonth',
            'nextMonth'
        ));
    }

    /**
     * Compatibilité API calendrier (ancien endpoint).
     */
    public function getReservations(Request $request)
    {
        $hotel = Auth::user()->hotel;
        if (!$hotel) {
            abort(404, 'Aucun hôtel assigné');
        }

        $startDate = Carbon::parse($request->get('start', now()->startOfMonth()));
        $endDate = Carbon::parse($request->get('end', now()->endOfMonth()));
        $selectedTypes = collect($request->input('event_types', ['reservation', 'maintenance', 'linen']))
            ->intersect(['reservation', 'maintenance', 'linen'])
            ->values();
        if ($selectedTypes->isEmpty()) {
            $selectedTypes = collect(['reservation', 'maintenance', 'linen']);
        }

        $reservations = Reservation::where('hotel_id', $hotel->id)
            ->where('status', '!=', 'rejected')
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereBetween('check_in_date', [$startDate, $endDate])
                    ->orWhereBetween('check_out_date', [$startDate, $endDate]);
            })
            ->with(['roomType', 'room'])
            ->get();

        $pannes = Panne::where('hotel_id', $hotel->id)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with('room')
            ->get();

        $linen = ClientLinen::where('hotel_id', $hotel->id)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with('reservation.room')
            ->get();

        $eventsByDate = $this->buildEventsByDate($reservations, $pannes, $linen, $selectedTypes, $startDate, $endDate);

        return response()->json([
            'reservations' => $reservations,
            'pannes' => $pannes,
            'linen' => $linen,
            'eventsByDate' => $eventsByDate,
        ]);
    }

    private function buildEventsByDate(
        Collection $reservations,
        Collection $pannes,
        Collection $linenOrders,
        Collection $selectedTypes,
        Carbon $startDate,
        Carbon $endDate
    ): array {
        $eventsByDate = [];

        if ($selectedTypes->contains('reservation')) {
            foreach ($reservations as $reservation) {
                if (!$reservation->check_in_date || !$reservation->check_out_date) {
                    continue;
                }

                $checkIn = Carbon::parse($reservation->check_in_date);
                $checkOut = Carbon::parse($reservation->check_out_date);
                $periodStart = $checkIn->copy()->max($startDate);
                $periodEnd = $checkOut->copy()->min($endDate);

                foreach (CarbonPeriod::create($periodStart, $periodEnd) as $date) {
                    $dateKey = $date->toDateString();
                    $isArrival = $date->isSameDay($checkIn);
                    $isDeparture = $date->isSameDay($checkOut);

                    $label = $isArrival ? 'Arrivée' : ($isDeparture ? 'Départ' : 'En séjour');
                    $variant = $isArrival ? 'success' : ($isDeparture ? 'danger' : 'warning');

                    $clientName = trim(($reservation->data['prenom'] ?? '').' '.($reservation->data['nom'] ?? ''));
                    $clientName = $clientName !== '' ? $clientName : ($reservation->client_full_name ?? 'Client');

                    $eventsByDate[$dateKey][] = [
                        'type' => 'reservation',
                        'variant' => $variant,
                        'label' => $label,
                        'title' => $clientName,
                        'meta' => 'Ch. '.($reservation->room?->room_number ?? 'N/A'),
                    ];
                }
            }
        }

        if ($selectedTypes->contains('maintenance')) {
            foreach ($pannes as $panne) {
                $dateKey = $panne->created_at?->toDateString();
                if (!$dateKey) {
                    continue;
                }

                $eventsByDate[$dateKey][] = [
                    'type' => 'maintenance',
                    'variant' => 'danger',
                    'label' => 'Incident',
                    'title' => $panne->description ?: 'Panne technique',
                    'meta' => 'Ch. '.($panne->room?->room_number ?? 'Zone commune'),
                ];
            }
        }

        if ($selectedTypes->contains('linen')) {
            foreach ($linenOrders as $linenOrder) {
                $dateKey = $linenOrder->created_at?->toDateString();
                if (!$dateKey) {
                    continue;
                }

                $eventsByDate[$dateKey][] = [
                    'type' => 'linen',
                    'variant' => 'info',
                    'label' => 'Pressing',
                    'title' => 'Collecte de linge',
                    'meta' => 'Ch. '.($linenOrder->reservation?->room?->room_number ?? 'N/A'),
                ];
            }
        }

        ksort($eventsByDate);

        return $eventsByDate;
    }

    private function buildCalendarWeeks(Carbon $gridStart, Carbon $gridEnd, int $month): array
    {
        $weeks = [];
        $currentWeek = [];

        foreach (CarbonPeriod::create($gridStart, $gridEnd) as $date) {
            $currentWeek[] = [
                'date' => $date->copy(),
                'date_key' => $date->toDateString(),
                'day' => $date->day,
                'in_month' => $date->month === $month,
                'is_today' => $date->isToday(),
            ];

            if (count($currentWeek) === 7) {
                $weeks[] = $currentWeek;
                $currentWeek = [];
            }
        }

        return $weeks;
    }
}

