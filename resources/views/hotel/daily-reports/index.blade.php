<x-app-layout>
    <x-slot name="header">Rapport journalier housekeeping</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <p class="text-muted mb-0">Résumé du jour et historique des rapports générés (job quotidien à 23h).</p>
        <a href="{{ route('hotel.dashboard') }}" class="btn btn-outline-secondary">Tableau de bord</a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent">
            <h5 class="mb-0"><i class="bi bi-calendar-day me-2"></i>Résumé du jour ({{ now()->format('d/m/Y') }})</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">En attente</div>
                        <div class="fs-4 fw-bold">{{ $todayLive['rooms_pending'] }}</div>
                        <small class="text-muted">chambres</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">Assignées</div>
                        <div class="fs-4 fw-bold">{{ $todayLive['rooms_assigned'] }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">En cours</div>
                        <div class="fs-4 fw-bold">{{ $todayLive['rooms_in_progress'] }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">Nettoyées</div>
                        <div class="fs-4 fw-bold text-success">{{ $todayLive['rooms_done'] }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">Auto-assignées</div>
                        <div class="fs-4 fw-bold">{{ $todayLive['rooms_auto_assigned'] }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">Checklists terminées</div>
                        <div class="fs-4 fw-bold">{{ $todayLive['checklists_completed'] }}</div>
                        @if($todayLive['checklists_forced'] > 0)
                            <small class="text-warning">dont {{ $todayLive['checklists_forced'] }} déblocage</small>
                        @endif
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">Pannes en attente</div>
                        <div class="fs-4 fw-bold">{{ $todayLive['pannes_en_attente'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent">
            <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Historique des rapports</h5>
            <p class="text-muted small mb-0 mt-1">Rapports générés automatiquement chaque jour à 23h (ou via la commande <code>housekeeping:generate-daily-report</code>).</p>
        </div>
        <div class="card-body">
            @if($reports->isEmpty())
                <p class="text-muted mb-0">Aucun rapport généré. Exécutez <code>php artisan housekeeping:generate-daily-report</code> pour créer un rapport.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th class="text-end">Nettoyées</th>
                                <th class="text-end">Auto-assign.</th>
                                <th class="text-end">Checklists</th>
                                <th class="text-end">Déblocages</th>
                                <th class="text-end">Temps moy. (min)</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reports as $report)
                                <tr>
                                    <td>{{ $report->report_date->format('d/m/Y') }}</td>
                                    <td class="text-end">{{ $report->data['rooms_done'] ?? 0 }}</td>
                                    <td class="text-end">{{ $report->data['rooms_auto_assigned'] ?? 0 }}</td>
                                    <td class="text-end">{{ $report->data['checklists_completed'] ?? 0 }}</td>
                                    <td class="text-end">{{ $report->data['checklists_forced'] ?? 0 }}</td>
                                    <td class="text-end">{{ $report->data['avg_duration_minutes'] ?? '–' }}</td>
                                    <td>
                                        <a href="{{ route('hotel.daily-reports.show', $report) }}" class="btn btn-sm btn-outline-primary">Détail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
