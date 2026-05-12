@if($rooms->count() > 0)
    <div class="list-group list-group-flush">
        @foreach($rooms as $room)
            <div class="list-group-item d-flex justify-content-between align-items-center">
                <div>
                    <strong>Chambre {{ $room->room_number }}</strong>
                    <span class="text-muted ms-2">{{ $room->roomType->name ?? '-' }}</span>
                    @if($room->floor)<span class="badge bg-light text-dark ms-1">{{ $room->floor }}</span>@endif
                </div>
                <form action="{{ route('housekeeping.rooms.start-cleaning', $room) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary">Démarrer</button>
                </form>
            </div>
        @endforeach
    </div>
@else
    <p class="text-muted mb-0">Aucune chambre en attente de nettoyage.</p>
@endif
