<x-app-layout>
    <x-slot name="bodyAttributes"> data-no-full-reload</x-slot>
    <x-slot name="header">Chambres – État technique</x-slot>

    <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="bi bi-tools me-2"></i>Service technique – Chambres</h4>
            <p class="text-muted small mb-0">{{ $hotel->name }}</p>
            <p class="small text-muted mb-0 mt-1">Pour signaler un problème (type, catégorie, description) sur une chambre ou un espace : <a href="{{ route('maintenance.pannes.create') }}">Signaler une panne</a>. Pour voir les <a href="{{ route('maintenance.pannes.index', ['status' => 'résolue']) }}">pannes résolues</a>.</p>
        </div>
        <a href="{{ route('maintenance.dashboard') }}" class="btn btn-outline-secondary btn-sm">Tableau de bord</a>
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

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle text-warning me-3" style="font-size: 2rem;"></i>
                    <div>
                        <h4 class="mb-0" id="maint-rooms-stat-issue">{{ $stats['issue'] }}</h4>
                        <span class="text-muted">Pannes signalées</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <i class="bi bi-wrench text-info me-3" style="font-size: 2rem;"></i>
                    <div>
                        <h4 class="mb-0" id="maint-rooms-stat-maintenance">{{ $stats['maintenance'] }}</h4>
                        <span class="text-muted">En maintenance</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <i class="bi bi-slash-circle text-danger me-3" style="font-size: 2rem;"></i>
                    <div>
                        <h4 class="mb-0" id="maint-rooms-stat-out-of-service">{{ $stats['out_of_service'] }}</h4>
                        <span class="text-muted">Hors service</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center">
                    <i class="bi bi-check-circle text-success me-3" style="font-size: 2rem;"></i>
                    <div>
                        <h4 class="mb-0" id="maint-rooms-stat-pannes-resolues">{{ $stats['pannes_resolues'] ?? 0 }}</h4>
                        <span class="text-muted">Pannes résolues</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtres -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold">État technique</label>
                    <select name="state" class="form-select" onchange="this.form.submit()">
                        <option value="">Tous (issue + maintenance + hors service)</option>
                        <option value="issue" {{ request('state') === 'issue' ? 'selected' : '' }}>Pannes signalées</option>
                        <option value="maintenance" {{ request('state') === 'maintenance' ? 'selected' : '' }}>En maintenance</option>
                        <option value="out_of_service" {{ request('state') === 'out_of_service' ? 'selected' : '' }}>Hors service</option>
                    </select>
                </div>
                @if($floors->isNotEmpty())
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Étage</label>
                    <select name="floor" class="form-select" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach($floors as $f)
                            <option value="{{ $f }}" {{ request('floor') == $f ? 'selected' : '' }}>{{ $f }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-md-4">
                    <a href="{{ route('maintenance.rooms.index') }}" class="btn btn-outline-secondary">Réinitialiser</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau des chambres -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent">
            <i class="bi bi-table me-2"></i>Chambres (<span id="maint-rooms-count-badge">{{ $rooms->count() }}</span>)
        </div>
        <div class="card-body p-0" id="maint-rooms-grid-container">
            @include('maintenance.rooms.partials.grid', ['rooms' => $rooms])
        </div>
    </div>

    <script>
    (function() {
        document.body.addEventListener('change', function(e) {
            if (e.target.matches('select[name=technical_state]')) {
                var id = (e.target.id || '').replace('techState', '');
                var block = id ? document.getElementById('outOfServiceFields' + id) : null;
                if (block) block.classList.toggle('d-none', e.target.value !== 'out_of_service');
            }
        });
        document.addEventListener('DOMContentLoaded', function() {
            // Pas d'actualisation automatique
        });
    })();
    </script>
</x-app-layout>
