<x-app-layout>
    <x-slot name="header">Mes activités</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0"><i class="bi bi-clock-history me-2"></i>Historique de mes activités</h4>
            <p class="text-muted small mb-0">{{ $hotel->name }} — Filtrez par période pour voir vos actions sur les collectes et types de linge.</p>
        </div>
        <a href="{{ route('laundry.dashboard') }}" class="btn btn-outline-secondary">Tableau de bord</a>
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
                    <a href="{{ route('laundry.history.index') }}" class="btn btn-outline-secondary">Réinitialiser</a>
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
                                <th scope="col"><i class="bi bi-send me-1 text-muted"></i>Envoyé par</th>
                                <th scope="col"><i class="bi bi-person me-1 text-muted"></i>Réalisé par</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activities as $log)
                                @php
                                    $props = is_array($log->properties) ? $log->properties : [];
                                    $actorName = ($log->causer ? $log->causer->name : null) ?? $props['user_name'] ?? '—';
                                    $actorEmail = ($log->causer ? $log->causer->email : null) ?? $props['user_email'] ?? null;
                                    $actionType = $props['action_type'] ?? null;
                                    $statusLabels = \App\Modules\Laundry\Models\ClientLinen::statusLabels();
                                @endphp
                                <tr>
                                    <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <span class="badge bg-secondary">{{ $actionTypeLabels[$actionType] ?? $actionType }}</span>
                                    </td>
                                    <td>
                                        @if($actionType === 'laundry_client_linen_status_changed' && !empty($props['client_linen_id']))
                                            <div class="fw-semibold">
                                                Dépôt linge n° {{ $props['client_linen_id'] }}
                                                @if(!empty($props['source']))
                                                    — Source : {{ $props['source'] === 'reception' ? 'Réception' : 'Chambre' }}
                                                @endif
                                            </div>
                                            <div class="mt-1 small text-muted">
                                                @if(!empty($props['client_name']) || !empty($props['room_number']))
                                                    <div>
                                                        @if(!empty($props['client_name']))
                                                            Client : {{ $props['client_name'] }}
                                                        @endif
                                                        @if(!empty($props['room_number']))
                                                            @if(!empty($props['client_name'])) — @endif
                                                            Chambre : {{ $props['room_number'] }}
                                                        @endif
                                                    </div>
                                                @endif
                                                @if(!empty($props['total_quantity']))
                                                    <div>
                                                        Quantité envoyée : {{ $props['total_quantity'] }}
                                                    </div>
                                                @endif
                                                @if(!empty($props['status_from']) || !empty($props['status_to']))
                                                    <div>
                                                        Évolution : {{ $statusLabels[$props['status_from'] ?? ''] ?? ($props['status_from'] ?? '?') }} → {{ $statusLabels[$props['status_to'] ?? ''] ?? ($props['status_to'] ?? '?') }}
                                                    </div>
                                                @endif
                                                @if(!empty($props['laundry_receive_status']) || !empty($props['laundry_receive_notes']))
                                                    <div>
                                                        @if(!empty($props['laundry_receive_status']))
                                                            @if($props['laundry_receive_status'] === 'conform')
                                                                Quantité reçue : {{ $props['total_quantity'] ?? '—' }} (conforme)
                                                            @else
                                                                Quantité reçue : différente — voir remarque
                                                            @endif
                                                        @endif
                                                        @if(!empty($props['laundry_receive_notes']))
                                                            <br>Remarque : {{ \Illuminate\Support\Str::limit($props['laundry_receive_notes'], 120) }}
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            <div>{{ $log->description }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($actionType === 'laundry_client_linen_status_changed' && (!empty($props['sent_by_user_name']) || !empty($props['sent_by_user_email'])))
                                            <strong>{{ $props['sent_by_user_name'] ?? '—' }}</strong>
                                            @if(!empty($props['sent_by_user_email']))
                                                <br><small class="text-muted">{{ $props['sent_by_user_email'] }}</small>
                                            @endif
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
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
                    message="Aucune activité sur la période sélectionnée. Modifiez les dates ou effectuez des actions (collectes, types de linge) pour les voir apparaître ici."
                />
            @endif
        </div>
    </div>
</x-app-layout>
