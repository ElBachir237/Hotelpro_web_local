<x-app-layout>
    <x-slot name="header">Sélectionner un espace</x-slot>

    <div class="mb-4">
        <a href="{{ $return_to }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
            Retour au formulaire
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent">
            <h5 class="mb-0">Quel espace est concerné ?</h5>
        </div>
        @forelse($groupedAreas as $category => $areas)
            <div class="list-group list-group-flush">
                <div class="list-group-item bg-light">
                    <h6 class="mb-0">{{ \App\Modules\Maintenance\Models\MaintenanceArea::getCategoryLabel($category) }}</h6>
                </div>
                @foreach($areas as $area)
                    @php
                        $url = $return_to . (parse_url($return_to, PHP_URL_QUERY) ? '&' : '?') . 'location_type=area&maintenance_area_id=' . $area->id;
                    @endphp
                    <a href="{{ $url }}" class="list-group-item list-group-item-action">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1">{{ $area->name }}</h6>
                            <small class="text-muted">{{ $area->floor }}</small>
                        </div>
                        @if($area->description)
                        <p class="mb-1 text-muted small">
                           {{ $area->description }}
                        </p>
                        @endif
                    </a>
                @endforeach
            </div>
        @empty
            <div class="list-group-item">
                <i class="bi bi-exclamation-circle me-2"></i>
                Aucun espace n'a été configuré pour cet hôtel.
                 @can('access', 'hotel-admin')
                    <a href="{{ route('hotel.areas.create', ['category' => 'common']) }}">Ajouter un espace</a>
                @endcan
            </div>
        @endforelse
    </div>
</x-app-layout>
