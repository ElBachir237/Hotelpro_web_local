<x-app-layout>
    <x-slot name="header">Mes activités</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0"><i class="bi bi-clock-history me-2"></i>Historique de mes activitÃ©s</h4>
            <p class="text-muted small mb-0">{{ $hotel->name }} â€” Filtrez par pÃ©riode pour voir vos actions (nettoyages, linges, pannes, objets trouvÃ©s).</p>
        </div>
        <a href="{{ route('housekeeping.dashboard') }}" class="btn btn-outline-secondary">Tableau de bord</a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Du</label>
                    <input type="date" name="date_debut" class="form-control" value="{{ $dateDebut }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Au</label>
                    <input type="date" name="date_fin" class="form-control" value="{{ $dateFin }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary">Filtrer</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('housekeeping.history.index') }}" class="btn btn-outline-secondary">Réinitialiser</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent">
            <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Activités ({{ $activities->count() }})</h5>
        </div>
        <div class="card-body">
            @if($activities->count() > 0)
                <div class="table-responsive">
                    <table class="table table-sm table-hover table-striped align-middle mb-0 app-table" aria-label="Historique des activités">
                        <thead class="table-light">
                            <tr>
                                <th scope="col"><i class="bi bi-calendar-event me-1 text-muted"></i>Date / Heure</th>
                                <th scope="col"><i class="bi bi-tag me-1 text-muted"></i>Type d'action</th>
                                <th scope="col"><i class="bi bi-text-paragraph me-1 text-muted"></i>Description</th>
                                <th scope="col"><i class="bi bi-person me-1 text-muted"></i>Réalisé par</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activities as $log)
                                @php
                                    $props = is_array($log->properties) ? $log->properties : [];
                                    $actorName = ($log->causer ? $log->causer->name : null) ?? $props['user_name'] ?? '—';
                                    $actorEmail = ($log->causer ? $log->causer->email : null) ?? $props['user_email'] ?? null;
                                @endphp
                                <tr>
                                    <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        @php
                                            $actionType = $props['action_type'] ?? null;
                                            $badgeClass = match($actionType) {
                                                'housekeeping_cleaning_started' => 'bg-info',
                                                'housekeeping_cleaning_completed' => 'bg-success',
                                                'housekeeping_room_available' => 'bg-primary',
                                                'housekeeping_report_maintenance' => 'bg-danger',
                                                'housekeeping_client_linen_deposit' => 'bg-warning text-dark',
                                                'housekeeping_lost_found_report' => 'bg-secondary',
                                                'housekeeping_area_state_updated' => 'bg-dark',
                                                default => 'bg-info'
                                            };
                                            $icon = match($actionType) {
                                                'housekeeping_cleaning_started' => 'bi-play-fill',
                                                'housekeeping_cleaning_completed' => 'bi-check-circle-fill',
                                                'housekeeping_room_available' => 'bi-door-open-fill',
                                                'housekeeping_report_maintenance' => 'bi-tools',
                                                'housekeeping_client_linen_deposit' => 'bi-basket',
                                                'housekeeping_lost_found_report' => 'bi-search',
                                                'housekeeping_area_state_updated' => 'bi-building',
                                                default => 'bi-tag'
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }}">
                                            <i class="bi {{ $icon }} me-1"></i>
                                            {{ $actionTypeLabels[$actionType] ?? $actionType }}
                                        </span>
                                    </td>
                                    <td>{{ $log->description }}</td>
                                    <td>
                                        <strong>{{ $actorName }}</strong>
                                        @if($actorEmail)
                                            <br><small class="text-muted">{{ $actorEmail }}</small>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-super.empty-table
                    icon="bi-clock-history"
                    title="Aucune activité"
                    message="Aucune activité sur la période sélectionnée. Modifiez les dates ou effectuez des nettoyages (début / fin) pour les voir apparaître ici."
                />
            @endif
        </div>
    </div>
</x-app-layout>
