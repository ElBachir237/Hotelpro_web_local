<x-app-layout>
    <x-slot name="header">Sélectionner une chambre</x-slot>

    <div class="mb-4">
        <a href="{{ $return_to }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
            Retour au formulaire
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent">
            <h5 class="mb-0">Quelle chambre est concernée ?</h5>
        </div>
        <div class="list-group list-group-flush">
            @forelse($rooms as $room)
                @php
                    $url = $return_to . (parse_url($return_to, PHP_URL_QUERY) ? '&' : '?') . 'location_type=room&room_id=' . $room->id;
                @endphp
                <a href="{{ $url }}" class="list-group-item list-group-item-action">
                    <div class="d-flex w-100 justify-content-between">
                        <h6 class="mb-1">Chambre {{ $room->room_number }}</h6>
                        <small class="text-muted">{{ $room->roomType?->name }}</small>
                    </div>
                    <p class="mb-1 text-muted small">
                        Étage: {{ $room->floor ?: 'N/A' }}
                    </p>
                </a>
            @empty
                <div class="list-group-item">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    Aucune chambre n'a été configurée pour cet hôtel.
                    @can('access', 'hotel-admin')
                        <a href="{{ route('hotel.rooms.create') }}">Ajouter une chambre</a>
                    @endcan
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
