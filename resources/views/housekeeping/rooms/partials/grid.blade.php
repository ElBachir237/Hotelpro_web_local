{{-- Grille des chambres : Mes chambres + Chambres en attente non assignées (fallback). Utilisée en page complète et par rooms.refresh (AJAX). --}}
@php
    $unassignedIds = $unassignedPendingRoomIds ?? [];
@endphp

<div class="row g-4">
    {{-- Mes chambres (assignées ou en cours) --}}
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent">
                <h5 class="mb-0"><i class="bi bi-person-badge me-2"></i>Mes chambres</h5>
                <p class="text-muted small mb-0 mt-1">Chambres qui vous sont assignées. Démarrer le nettoyage puis cliquer sur Terminer pour valider.</p>
            </div>
            <div class="card-body">
                @if($myRooms->isEmpty())
                    <p class="text-muted mb-0">Aucune chambre assignée pour le moment.</p>
                @else
                    <div class="row g-2">
                        @foreach($myRooms as $room)
                            <div class="col-6 col-md-4 col-lg-3">
                                <div class="card border h-100 {{ $room->cleaning_state === 'in_progress' ? 'border-primary' : '' }}">
                                    <div class="card-body py-2">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <strong>{{ $room->room_number }}</strong>
                                            @if($room->cleaning_state === 'in_progress')
                                                <span class="badge bg-primary">En cours</span>
                                            @else
                                                <span class="badge bg-info">Assignée</span>
                                            @endif
                                        </div>
                                        <p class="text-muted small mb-2">{{ $room->roomType->name ?? '–' }} @if($room->floor)– Étage {{ $room->floor }}@endif</p>
                                        <div class="d-flex flex-wrap gap-1">
                                            @if($room->cleaning_state === 'assigned' || $room->cleaning_state === 'pending')
                                                <form action="{{ route('housekeeping.rooms.start-cleaning', $room) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-primary btn-sm">Démarrer</button>
                                                </form>
                                            @endif
                                            @if($room->cleaning_state === 'in_progress')
                                                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#hkFinishModal" data-room-id="{{ $room->id }}" data-room-number="{{ $room->room_number }}">
                                                    Terminer
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Chambres en attente non assignées (fallback : Prendre en charge) --}}
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent">
                <h5 class="mb-0"><i class="bi bi-hourglass-split me-2"></i>Chambres en attente non assignées</h5>
                <p class="text-muted small mb-0 mt-1">Vous pouvez prendre en charge une chambre en attente si elle n'a pas encore été assignée.</p>
            </div>
            <div class="card-body">
                @if($fallbackRooms->isEmpty())
                    <p class="text-muted mb-0">Aucune chambre en attente non assignée.</p>
                @else
                    <div class="row g-2">
                        @foreach($fallbackRooms as $room)
                            <div class="col-6 col-md-4 col-lg-3">
                                <div class="card border border-warning h-100">
                                    <div class="card-body py-2">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <strong>{{ $room->room_number }}</strong>
                                            <span class="badge bg-warning text-dark">En attente</span>
                                        </div>
                                        <p class="text-muted small mb-2">{{ $room->roomType->name ?? '–' }} @if($room->floor)– Étage {{ $room->floor }}@endif</p>
                                        <form action="{{ route('housekeeping.rooms.take-over', $room) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-warning btn-sm">Prendre en charge</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
