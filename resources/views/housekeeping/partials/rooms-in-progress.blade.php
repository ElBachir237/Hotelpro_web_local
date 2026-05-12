@if($rooms->count() > 0)
    <div class="list-group list-group-flush">
        @foreach($rooms as $room)
            <div class="list-group-item d-flex justify-content-between align-items-center">
                <div>
                    <strong>Chambre {{ $room->room_number }}</strong>
                    <span class="text-muted ms-2">{{ $room->roomType->name ?? '-' }}</span>
                </div>
                <form action="{{ route('housekeeping.rooms.complete-cleaning', $room) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success">Terminer</button>
                </form>
            </div>
        @endforeach
    </div>
@else
    <p class="text-muted mb-0">Aucune chambre en cours de nettoyage.</p>
@endif
