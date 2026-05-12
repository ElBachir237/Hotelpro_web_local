<x-app-layout>
    <x-slot name="header">Assigner une chambre – Enregistrement #{{ $reservation->id }}</x-slot>

    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                    <h5 class="mb-0"><i class="bi bi-door-open me-2"></i>Choisir une chambre</h5>
                </div>
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show">
                            {{ $errors->first() }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <p class="text-muted mb-3">
                        Client : <strong>{{ $reservation->data['nom'] ?? 'N/A' }}</strong><br>
                        Séjour : {{ $reservation->check_in_date->format('d/m/Y') }} → {{ $reservation->check_out_date->format('d/m/Y') }}
                        @if($reservation->roomType)
                            <br>Type : {{ $reservation->roomType->name }}
                        @endif
                    </p>

                    @if($availableRooms->isEmpty())
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>Aucune chambre disponible pour cette période et ce type. Vérifiez les chambres libres ou les dates.
                        </div>
                        <a href="{{ route('reception.reservations.show', $reservation->id) }}" class="btn btn-outline-secondary">Retour à l'enregistrement</a>
                    @else
                        <form action="{{ route('reception.reservations.assign-room.store', $reservation->id) }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-bold">Chambre <span class="text-danger">*</span></label>
                                <select name="room_id" class="form-select" required>
                                    <option value="">— Choisir une chambre —</option>
                                    @foreach($availableRooms as $room)
                                        <option value="{{ $room->id }}" {{ old('room_id') == $room->id ? 'selected' : '' }}>
                                            {{ $room->room_number }} – {{ $room->roomType->name ?? '-' }}
                                            @if($room->floor) (Étage {{ $room->floor }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Assigner cette chambre</button>
                                <a href="{{ route('reception.reservations.show', $reservation->id) }}" class="btn btn-outline-secondary">Annuler</a>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
