@if($rooms->count() > 0)
    <div class="row g-3">
        @foreach($rooms as $room)
            <div class="col-md-2 col-sm-3 col-6">
                <div class="room-card 
                    @if($room->status == 'available') room-available
                    @elseif($room->status == 'occupied') room-occupied
                    @elseif($room->status == 'reserved') room-reserved
                    @elseif($room->status == 'cleaning') room-cleaning
                    @elseif($room->status == 'issue') room-issue
                    @else room-maintenance
                    @endif"
                    data-room-id="{{ $room->id }}"
                    data-room-number="{{ e($room->room_number) }}"
                    data-status="{{ $room->status }}"
                    role="button"
                    tabindex="0">
                    <div class="room-number">{{ $room->room_number }}</div>
                    <div class="room-type">{{ $room->roomType->name }}</div>
                    @if($room->floor)
                        <div class="room-floor">
                            <i class="bi bi-layers icon-xs"></i> {{ $room->floor }}
                        </div>
                    @endif
                    <div class="room-status-badge">
                        @if($room->status == 'available')
                            <i class="bi bi-check-circle"></i> Libre
                        @elseif($room->status == 'occupied')
                            <i class="bi bi-person-fill"></i> Occupée
                        @elseif($room->status == 'reserved')
                            <i class="bi bi-calendar-check"></i> Réservée
                        @elseif($room->status == 'cleaning')
                            <i class="bi bi-brush"></i> En nettoyage
                        @elseif($room->status == 'issue')
                            <i class="bi bi-exclamation-triangle"></i> En attente de maintenance
                        @else
                            <i class="bi bi-tools"></i> Maintenance
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="text-center py-5">
        <i class="bi bi-inbox icon-xxl text-muted"></i>
        <p class="text-muted mt-3">Aucune chambre à afficher avec les filtres actuels</p>
    </div>
@endif

