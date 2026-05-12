<x-app-layout>
    <x-slot name="header">Chambre {{ $room->room_number }} – Service technique</x-slot>

    <div class="mb-4">
        <a href="{{ route('maintenance.rooms.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Retour aux chambres</a>
    </div>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                    <h5 class="mb-0">État technique</h5>
                </div>
                <div class="card-body">
                    @php
                        $stateBadge = match($room->technical_state) {
                            'issue' => ['bg-warning text-dark', 'Pannes signalées'],
                            'maintenance' => ['bg-info', 'En maintenance'],
                            'out_of_service' => ['bg-danger', 'Hors service'],
                            default => ['bg-secondary', $room->technical_state ?? 'Normal'],
                        };
                    @endphp
                    <p class="mb-1"><span class="badge {{ $stateBadge[0] }}">{{ $stateBadge[1] }}</span></p>
                    <p class="text-muted small mb-0">{{ $room->roomType->name ?? '-' }} @if($room->floor)– Étage {{ $room->floor }}@endif</p>
                    @if($room->technical_state === 'out_of_service' && $room->out_of_service_reason)
                        <p class="small mt-2 mb-0">{{ $room->out_of_service_reason }}</p>
                    @endif
                    <a href="{{ route('maintenance.pannes.create') }}?room_id={{ $room->id }}" class="btn btn-sm btn-warning mt-2">Signaler une panne</a>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Historique des pannes</h5>
                    <a href="{{ route('maintenance.pannes.index') }}" class="btn btn-sm btn-outline-primary">Toutes les pannes</a>
                </div>
                <div class="card-body p-0">
                    @if($pannes->isEmpty())
                        <p class="text-muted p-4 mb-0">Aucune panne enregistrée pour cette chambre.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Type / Catégorie</th>
                                        <th>Niveau de criticité</th>
                                        <th>Photo</th>
                                        <th>Statut</th>
                                        <th>Durée</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pannes as $p)
                                        @php
                                            $critBadge = match($p->criticality ?? \App\Models\Panne::CRITICALITY_IMPORTANT) {
                                                'urgent' => 'bg-danger',
                                                'important' => 'bg-warning text-dark',
                                                default => 'bg-secondary',
                                            };
                                            $statBadge = match($p->status) {
                                                'signalée' => 'bg-warning text-dark',
                                                'en_cours' => 'bg-info',
                                                'résolue' => 'bg-success',
                                                default => 'bg-secondary',
                                            };
                                        @endphp
                                        <tr>
                                            <td>{{ $p->reported_at->format('d/m/Y H:i') }}</td>
                                            <td>
                                                <span class="fw-medium">{{ $p->panneType->name ?? '-' }}</span>
                                                <br><span class="text-muted small">{{ $p->panneCategory->name ?? '-' }}</span>
                                            </td>
                                            <td><span class="badge {{ $critBadge }}">{{ $p->criticality_label }}</span></td>
                                            <td>
                                                @if($p->photos->isNotEmpty())
                                                    <span class="badge bg-secondary">{{ $p->photos->count() }}</span>
                                                @else
                                                    <span class="text-muted small">Aucune</span>
                                                @endif
                                            </td>
                                            <td><span class="badge {{ $statBadge }}">{{ $p->status }}</span></td>
                                            <td>
                                                @if($p->duration_minutes !== null)
                                                    {{ (int)($p->duration_minutes / 60) }} h {{ $p->duration_minutes % 60 }} min
                                                @else
                                                    –
                                                @endif
                                            </td>
                                            <td><a href="{{ route('maintenance.pannes.show', $p) }}" class="btn btn-sm btn-outline-primary">Voir</a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="p-2">
                            {{ $pannes->withQueryString()->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
