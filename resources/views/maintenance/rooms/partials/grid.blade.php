@if($rooms->count() > 0)
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Chambre</th>
                    <th>Type</th>
                    <th>Étage</th>
                    <th>Statut</th>
                    <th>Raison / Période / Mis HS par</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rooms as $room)
                    @php
                        $stateBadge = match($room->technical_state) {
                            'issue' => ['bg-warning text-dark', 'Pannes signalées'],
                            'maintenance' => ['bg-info', 'En maintenance'],
                            'out_of_service' => ['bg-danger', 'Hors service'],
                            default => ['bg-secondary', $room->technical_state ?? 'Normal'],
                        };
                    @endphp
                    <tr>
                        <td><strong>Chambre {{ $room->room_number }}</strong></td>
                        <td>{{ $room->roomType->name ?? '-' }}</td>
                        <td>{{ $room->floor ?? '-' }}</td>
                        <td><span class="badge {{ $stateBadge[0] }}">{{ $stateBadge[1] }}</span></td>
                        <td class="small text-muted">
                            @if($room->technical_state === 'out_of_service')
                                @if($room->out_of_service_reason){{ Str::limit($room->out_of_service_reason, 50) }}<br>@endif
                                @if($room->out_of_service_from || $room->out_of_service_until)
                                    {{ $room->out_of_service_from?->format('d/m/Y') ?? '–' }} → {{ $room->out_of_service_until?->format('d/m/Y') ?? '–' }}<br>
                                @endif
                                @if($room->outOfServiceByUser)Par {{ $room->outOfServiceByUser->name }}@endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex gap-1 justify-content-end flex-wrap">
                                <form action="{{ route('maintenance.rooms.update-technical-state', $room) }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="technical_state" value="normal">
                                    <button type="submit" class="btn btn-sm btn-success" title="Remettre en service">Remettre en service</button>
                                </form>
                                <div class="btn-group btn-group-sm" role="group">
                                    <form action="{{ route('maintenance.rooms.update-technical-state', $room) }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="technical_state" value="maintenance">
                                        <button type="submit" class="btn btn-outline-info" title="En maintenance"><i class="bi bi-wrench"></i></button>
                                    </form>
                                    <form action="{{ route('maintenance.rooms.update-technical-state', $room) }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="technical_state" value="out_of_service">
                                        <button type="submit" class="btn btn-outline-danger" title="Hors service"><i class="bi bi-slash-circle"></i></button>
                                    </form>
                                </div>
                                <a href="{{ route('maintenance.rooms.show', $room) }}" class="btn btn-sm btn-outline-secondary" title="Fiche chambre – Historique pannes">Historique</a>
                                <a href="{{ route('maintenance.pannes.create') }}" class="btn btn-sm btn-outline-warning" title="Problème → Signaler une panne"><i class="bi bi-exclamation-octagon"></i></a>
                                <a href="{{ route('maintenance.pannes.index', ['status' => 'résolue']) }}" class="btn btn-sm btn-outline-success" title="Pannes résolues"><i class="bi bi-check-circle"></i></a>
                                <button type="button" class="btn btn-sm btn-link text-muted p-0" data-bs-toggle="modal" data-bs-target="#notesModal{{ $room->id }}" title="Changer l'état avec note">Ajouter une note</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @foreach($rooms as $room)
        <div class="modal fade" id="notesModal{{ $room->id }}" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Changer l'état – Chambre {{ $room->room_number }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('maintenance.rooms.update-technical-state', $room) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <label class="form-label">Nouvel état</label>
                            <select name="technical_state" class="form-select mb-3" required id="techState{{ $room->id }}">
                                <option value="normal">Normal (remise en service)</option>
                                <option value="maintenance">En maintenance</option>
                                <option value="out_of_service">Hors service</option>
                            </select>
                            <p class="small text-muted mb-0">Pour marquer « Pannes signalées », utilisez <a href="{{ route('maintenance.pannes.create') }}" target="_blank">Signaler une panne</a>.</p>
                            <div id="outOfServiceFields{{ $room->id }}" class="mb-3 d-none">
                                <label class="form-label">Raison (optionnel)</label>
                                <input type="text" name="out_of_service_reason" class="form-control mb-2" placeholder="Ex: travaux, panne climatisation">
                                <label class="form-label">Période (optionnel)</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="date" name="out_of_service_from" class="form-control" placeholder="Début">
                                    </div>
                                    <div class="col-6">
                                        <input type="date" name="out_of_service_until" class="form-control" placeholder="Fin">
                                    </div>
                                </div>
                            </div>
                            <label class="form-label">Note (optionnel)</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Ex: climatisation en panne, réparation prévue demain..."></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@else
    <div class="text-center py-5">
        <i class="bi bi-check-circle text-success" style="font-size: 3rem;"></i>
        <p class="text-muted mt-3 mb-0">Aucune chambre en problème, en maintenance ou hors service.</p>
        <a href="{{ route('maintenance.dashboard') }}" class="btn btn-outline-primary mt-3">Retour au tableau de bord</a>
    </div>
@endif
