<x-app-layout>
    <x-slot name="bodyAttributes"> data-no-full-reload</x-slot>
    <x-slot name="header">Service technique</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0"><i class="bi bi-tools me-2"></i>Tableau de bord – Service technique</h4>
            <p class="text-muted small mb-0">{{ $hotel->name }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('maintenance.pannes.index') }}" class="btn btn-primary">
                <i class="bi bi-exclamation-octagon me-1"></i>Pannes
            </a>
            <a href="{{ route('maintenance.rooms.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-door-open me-1"></i>Chambres (état technique)
            </a>
            <a href="{{ route('maintenance.areas.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-building me-1"></i>Espaces (publics, techniques, etc.)
            </a>
            <a href="{{ route('maintenance.history.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-clock-history me-1"></i>Historique des interventions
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

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-exclamation-triangle text-warning" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0" id="maint-stat-issue">{{ $stats['issue'] }}</h3>
                    <p class="mb-0 text-muted">Pannes signalées</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-wrench text-info" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0" id="maint-stat-maintenance">{{ $stats['maintenance'] }}</h3>
                    <p class="mb-0 text-muted">En maintenance</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-slash-circle text-danger" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0" id="maint-stat-out-of-service">{{ $stats['out_of_service'] }}</h3>
                    <p class="mb-0 text-muted">Hors service</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0" id="maint-stat-total">{{ $stats['total'] }}</h3>
                    <p class="mb-0 text-muted">Pannes résolues</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm border-primary border-2 mb-4">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0"><i class="bi bi-exclamation-octagon me-2"></i>Pannes</h5>
            <div class="d-flex gap-2">
                <a href="{{ route('maintenance.pannes.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Signaler une panne</a>
                <a href="{{ route('maintenance.panne-types.index') }}" class="btn btn-outline-secondary">Types et catégories</a>
                <a href="{{ route('maintenance.pannes.index') }}" class="btn btn-outline-secondary">Voir tout</a>
            </div>
        </div>
        <div class="card-body">
            <ul class="nav nav-tabs mb-3">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('maintenance.pannes.index', ['status' => 'signalée']) }}">
                        Signalées <span class="badge bg-warning text-dark" id="maint-pannes-badge-signalee">{{ $pannesCounts['signalée'] ?? 0 }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('maintenance.pannes.index', ['status' => 'en_cours']) }}">
                        En cours <span class="badge bg-info" id="maint-pannes-badge-en-cours">{{ $pannesCounts['en_cours'] ?? 0 }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('maintenance.pannes.index', ['status' => 'résolue']) }}">
                        Résolues <span class="badge bg-success" id="maint-pannes-badge-resolue">{{ $pannesCounts['résolue'] ?? 0 }}</span>
                    </a>
                </li>
            </ul>

            <div id="maint-pannes-recentes-container">
                @include('maintenance.partials.pannes-recentes', ['pannesRecentes' => $pannesRecentes])
            </div>
        </div>
    </div>

    <p class="text-muted small">
        <i class="bi bi-info-circle me-1"></i>
        Les chambres en pannes signalées, en maintenance ou hors service ne sont pas proposées à l'enregistrement.
        Pour changer l'état d'une chambre : <strong>Chambres (état technique)</strong>. Pour signaler un problème (avec type et description) : <strong>Pannes → Signaler une panne</strong>. Pour voir les <a href="{{ route('maintenance.pannes.index', ['status' => 'résolue']) }}">pannes résolues</a>, utilisez l'onglet Résolues dans <strong>Pannes</strong>. Les espaces se gèrent dans <strong>Espaces</strong>.
    </p>

</x-app-layout>
