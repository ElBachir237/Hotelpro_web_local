<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Hotel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ReservationApiController extends Controller
{
    private function scopeToUserHotel(Request $request, $query)
    {
        $user = $request->user();
        if ($user && $user->hotel_id) {
            $query->where('hotel_id', $user->hotel_id);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $query = Reservation::with(['hotel', 'identityDocument', 'signature']);
        $this->scopeToUserHotel($request, $query);
        
        if ($request->has('hotel_id')) {
            $query->where('hotel_id', $request->hotel_id);
        }
        
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        $reservations = $query->latest()->get();
        
        return response()->json($reservations);
    }

    public function show(Reservation $reservation)
    {
        $user = request()->user();
        if ($user && $user->hotel_id && $reservation->hotel_id !== $user->hotel_id) {
            return response()->json(['message' => 'Accès non autorisé à cet enregistrement.'], 403);
        }

        $reservation->load(['hotel', 'identityDocument', 'signature']);
        return response()->json($reservation);
    }

    public function update(Request $request, Reservation $reservation)
    {
        $user = $request->user();
        if ($user && $user->hotel_id && $reservation->hotel_id !== $user->hotel_id) {
            return response()->json(['message' => 'Accès non autorisé à cet enregistrement.'], 403);
        }

        $data = $request->validate([
            'status' => 'sometimes|in:pending,validated,rejected',
            'notes' => 'sometimes|string|max:1000',
        ]);

        $reservation->update($data);

        return response()->json($reservation);
    }

    public function validate(Reservation $reservation): JsonResponse
    {
        $user = request()->user();
        if ($user && $user->hotel_id && $reservation->hotel_id !== $user->hotel_id) {
            return response()->json(['success' => false, 'message' => 'Accès non autorisé.'], 403);
        }

        if (!in_array($reservation->status, ['pending', 'validated'], true)) {
            return response()->json(['success' => false, 'message' => 'Statut non compatible avec une validation.'], 422);
        }

        $reservation->update(['status' => 'validated']);

        return response()->json([
            'success' => true,
            'message' => 'Enregistrement validé.',
            'data' => $reservation->fresh(),
        ]);
    }

    public function reject(Request $request, Reservation $reservation): JsonResponse
    {
        $user = $request->user();
        if ($user && $user->hotel_id && $reservation->hotel_id !== $user->hotel_id) {
            return response()->json(['success' => false, 'message' => 'Accès non autorisé.'], 403);
        }

        if (!in_array($reservation->status, ['pending', 'rejected'], true)) {
            return response()->json(['success' => false, 'message' => 'Statut non compatible avec un rejet.'], 422);
        }

        $payload = $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $data = $reservation->data ?? [];
        if (!empty($payload['reason'])) {
            $data['rejection_reason'] = $payload['reason'];
        }

        $reservation->update([
            'status' => 'rejected',
            'data' => $data,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Enregistrement rejeté.',
            'data' => $reservation->fresh(),
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        $query = Reservation::query();
        $this->scopeToUserHotel($request, $query);

        $total = (clone $query)->count();
        $pending = (clone $query)->where('status', 'pending')->count();
        $validated = (clone $query)->where('status', 'validated')->count();
        $rejected = (clone $query)->where('status', 'rejected')->count();
        $checkedIn = (clone $query)->where('status', 'checked_in')->count();
        $checkedOut = (clone $query)->where('status', 'checked_out')->count();

        return response()->json([
            'success' => true,
            'data' => compact('total', 'pending', 'validated', 'rejected', 'checkedIn', 'checkedOut'),
        ]);
    }
}













