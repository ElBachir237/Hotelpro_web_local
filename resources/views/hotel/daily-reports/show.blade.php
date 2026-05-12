<x-app-layout>
    <x-slot name="header">Rapport du {{ $dailyReport->report_date->format('d/m/Y') }}</x-slot>

    <div class="mb-4">
        <a href="{{ route('hotel.daily-reports.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour à la liste</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @php $d = $dailyReport->data ?? []; @endphp
            <dl class="row mb-0">
                <dt class="col-sm-4">Chambres assignées (non commencées)</dt>
                <dd class="col-sm-8">{{ $d['rooms_assigned'] ?? 0 }}</dd>
                <dt class="col-sm-4">Chambres en cours</dt>
                <dd class="col-sm-8">{{ $d['rooms_in_progress'] ?? 0 }}</dd>
                <dt class="col-sm-4">Chambres nettoyées</dt>
                <dd class="col-sm-8">{{ $d['rooms_done'] ?? 0 }}</dd>
                <dt class="col-sm-4">Auto-assignations</dt>
                <dd class="col-sm-8">{{ $d['rooms_auto_assigned'] ?? 0 }}</dd>
                <dt class="col-sm-4">Checklists complétées</dt>
                <dd class="col-sm-8">{{ $d['checklists_completed'] ?? 0 }}</dd>
                <dt class="col-sm-4">Déblocages admin</dt>
                <dd class="col-sm-8">{{ $d['checklists_forced'] ?? 0 }}</dd>
                <dt class="col-sm-4">Temps moyen (minutes)</dt>
                <dd class="col-sm-8">{{ $d['avg_duration_minutes'] ?? '–' }}</dd>
                <dt class="col-sm-4">Pannes signalées ce jour</dt>
                <dd class="col-sm-8">{{ $d['pannes_signalees_today'] ?? 0 }}</dd>
                <dt class="col-sm-4">Pannes en attente (ce jour)</dt>
                <dd class="col-sm-8">{{ $d['pannes_en_attente'] ?? 0 }}</dd>
            </dl>
            @if($dailyReport->generated_at)
                <p class="text-muted small mb-0 mt-3">Généré le {{ $dailyReport->generated_at->format('d/m/Y H:i') }}</p>
            @endif
        </div>
    </div>
</x-app-layout>
