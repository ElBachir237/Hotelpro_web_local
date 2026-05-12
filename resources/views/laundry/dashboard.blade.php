<x-app-layout>
    <x-slot name="bodyAttributes"> data-no-full-reload</x-slot>
    <x-slot name="header">Buanderie</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0"><i class="bi bi-bucket me-2"></i>Tableau de bord Buanderie</h4>
            <p class="text-muted small mb-0">{{ $hotel->name }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('laundry.collections.index') }}" class="btn btn-primary">
                <i class="bi bi-collection me-1"></i>Collectes de linge
            </a>
            <a href="{{ route('laundry.client-linen.index', ['source' => 'reception']) }}" class="btn btn-outline-primary">
                <i class="bi bi-basket me-1"></i>Linge client (réception / chambre)
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Statistiques -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-hourglass-split text-warning" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0" id="laundry-stat-pending">{{ $stats['pending'] }}</h3>
                    <p class="mb-0 text-muted">En attente</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-droplet text-info" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0" id="laundry-stat-in-wash">{{ $stats['in_wash'] }}</h3>
                    <p class="mb-0 text-muted">En lavage</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-calendar-day text-secondary" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0" id="laundry-stat-total-today">{{ $stats['total_today'] }}</h3>
                    <p class="mb-0 text-muted">Collectes aujourd'hui</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0" id="laundry-stat-done-today">{{ $stats['done_today'] }}</h3>
                    <p class="mb-0 text-muted">Terminées aujourd'hui</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Linge client : accès rapide -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center">
                <i class="bi bi-basket text-primary me-3" style="font-size: 2rem;"></i>
                <div>
                    <h5 class="mb-1">Linge client</h5>
                    <p class="text-muted small mb-0">Linges déposés à la réception ou signalés en chambre par le service des étages. Consulter et mettre à jour les statuts.</p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('laundry.client-linen.index', ['source' => 'reception']) }}" class="btn btn-outline-primary">Réception</a>
                <a href="{{ route('laundry.client-linen.index', ['source' => 'room']) }}" class="btn btn-outline-secondary">Chambre</a>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-collection me-2"></i>Collectes en attente (<span id="laundry-pending-count-badge">{{ $pendingCollections->count() }}</span>)</h5>
            <span id="laundry-pending-link-wrap">
                @if($pendingCollections->count() > 0)
                    <a href="{{ route('laundry.collections.index', ['status' => 'pending']) }}" class="btn btn-sm btn-outline-primary" id="laundry-pending-link">Voir tout</a>
                @endif
            </span>
        </div>
        <div class="card-body" id="laundry-pending-container">
            @include('laundry.partials.pending-collections', ['pendingCollections' => $pendingCollections])
        </div>
    </div>

</x-app-layout>
