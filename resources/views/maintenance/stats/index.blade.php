<x-app-layout>
    <x-slot name="header">Statistiques pannes – Service technique</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Statistiques mensuelles</h4>
            <p class="text-muted small mb-0">{{ $hotel->name }}</p>
        </div>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <form method="get" action="{{ route('maintenance.stats.index') }}" class="d-flex gap-2 align-items-center">
                <label class="form-label mb-0">Mois</label>
                <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}" onchange="this.form.submit()">
            </form>
            <a href="{{ route('maintenance.stats.export', ['month' => $month]) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-download me-1"></i>Export CSV
            </a>
            <a href="{{ route('maintenance.dashboard') }}" class="btn btn-outline-secondary btn-sm">Tableau de bord</a>
        </div>
    </div>

    <p class="text-muted small mb-4">{{ $start->translatedFormat('F Y') }}</p>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-muted small">Pannes signalées</div>
                    <div class="fs-3 fw-bold">{{ $total }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-muted small">Résolues</div>
                    <div class="fs-3 fw-bold text-success">{{ $resolues }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-muted small">Durée moyenne (min)</div>
                    <div class="fs-3 fw-bold">{{ $dureeMoy !== null ? $dureeMoy : '–' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                    <h6 class="mb-0">Par type de panne</h6>
                </div>
                <div class="card-body p-0">
                    @if($parType->isEmpty())
                        <p class="text-muted p-4 mb-0">Aucune panne sur la période.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Type</th>
                                        <th class="text-end">Nombre</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($parType as $r)
                                        <tr>
                                            <td>{{ $r->name }}</td>
                                            <td class="text-end">{{ $r->cnt }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                    <h6 class="mb-0">Par chambre</h6>
                </div>
                <div class="card-body p-0">
                    @if($parChambre->isEmpty())
                        <p class="text-muted p-4 mb-0">Aucune panne en chambre sur la période.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Chambre</th>
                                        <th class="text-end">Nombre</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($parChambre as $r)
                                        <tr>
                                            <td>{{ $r->room }}</td>
                                            <td class="text-end">{{ $r->cnt }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                    <h6 class="mb-0">Par niveau de criticité de la panne</h6>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-auto">
                            <span class="badge bg-danger">Urgente</span>
                            <strong>{{ $parCriticite->get('urgent')?->cnt ?? 0 }}</strong>
                        </div>
                        <div class="col-auto">
                            <span class="badge bg-warning text-dark">Importante</span>
                            <strong>{{ $parCriticite->get('important')?->cnt ?? 0 }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
