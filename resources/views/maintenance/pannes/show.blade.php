<x-app-layout>
    <x-slot name="header">Détail de la panne</x-slot>

    <div class="mb-4">
        <a href="{{ route('maintenance.pannes.index') }}" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Retour aux pannes</a>
        <h4 class="mb-0">Panne #{{ $panne->id }}</h4>
        <p class="text-muted small mb-0">{{ $panne->reported_at->format('d/m/Y à H:i') }}</p>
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

    @php
        $statusLabels = ['signalée' => 'Signalée', 'en_cours' => 'En cours de maintenance', 'résolue' => 'Résolue'];
        $statusBadge = match($panne->status) {
            'signalée' => 'bg-warning text-dark',
            'en_cours' => 'bg-info',
            'résolue' => 'bg-success',
            default => 'bg-secondary',
        };
        $critBadge = match($panne->criticality ?? \App\Models\Panne::CRITICALITY_IMPORTANT) {
            'urgent' => 'bg-danger',
            'important' => 'bg-warning text-dark',
            default => 'bg-secondary',
        };
    @endphp

    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="badge {{ $statusBadge }} fs-6">{{ $statusLabels[$panne->status] ?? $panne->status }}</span>
                    <span class="badge {{ $critBadge }}">{{ $panne->criticality_label }}</span>
                    @if($panne->status === 'signalée')
                        <form action="{{ route('maintenance.pannes.start', $panne) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-info btn-sm">Démarrer l'intervention</button>
                        </form>
                    @endif
                    @if(in_array($panne->status, ['signalée', 'en_cours']))
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#resolveModal">Résoudre</button>
                    @endif
                    @if($currentReservation && $availableRoomsForRelogement->isNotEmpty())
                        <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#relogementModal">
                            <i class="bi bi-arrow-left-right me-1"></i>Déloger le client
                        </button>
                    @endif
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Localisation</dt>
                        <dd class="col-sm-9">{{ $panne->location_label }}</dd>
                        <dt class="col-sm-3">Type de panne</dt>
                        <dd class="col-sm-9">{{ $panne->panneType->name ?? '-' }}</dd>
                        <dt class="col-sm-3">Catégorie</dt>
                        <dd class="col-sm-9">{{ $panne->panneCategory->name ?? '-' }}</dd>
                        <dt class="col-sm-3">Description</dt>
                        <dd class="col-sm-9">{{ $panne->description }}</dd>
                        <dt class="col-sm-3">Signalée par</dt>
                        <dd class="col-sm-9">
                            {{ $panne->reporter->name ?? '-' }}
                            @if($panne->reporter)
                                <span class="text-muted small">({{ $panne->reporter->email }})</span>
                            @endif
                        </dd>
                        <dt class="col-sm-3">Niveau de criticité</dt>
                        <dd class="col-sm-9">
                            <span class="badge {{ $critBadge }}">{{ $panne->criticality_label }}</span>
                            <span class="text-muted small ms-2">
                                {{ $panne->isUrgent() ? 'La chambre est automatiquement invendable.' : 'La chambre reste vendable tant que la panne n’est pas urgente.' }}
                            </span>
                        </dd>
                        <dt class="col-sm-3">Date et heure</dt>
                        <dd class="col-sm-9">
                            {{ $panne->reported_at->format('d/m/Y H:i') }}
                            @if($panne->status !== 'résolue' && $panne->hours_since_reported !== null)
                                <span class="text-muted">(il y a {{ number_format($panne->hours_since_reported, 1) }} h)</span>
                            @endif
                        </dd>
                        @if($panne->reportPhotos->isNotEmpty())
                            <dt class="col-sm-3">Photos du signalement</dt>
                            <dd class="col-sm-9">
                                <div class="d-flex flex-wrap gap-3">
                                    @foreach($panne->reportPhotos as $photo)
                                        <a href="{{ $photo->public_url }}" target="_blank" rel="noopener" class="text-decoration-none">
                                            <img src="{{ $photo->public_url }}" alt="Photo de panne" class="rounded border shadow-sm" style="width: 120px; height: 90px; object-fit: cover;">
                                            <div class="small text-muted mt-1">
                                                {{ $photo->created_at?->format('d/m/Y H:i') ?? '-' }}
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </dd>
                        @endif
                        @if($panne->resolved_at)
                            <dt class="col-sm-3">Résolue par</dt>
                            <dd class="col-sm-9">{{ $panne->resolver->name ?? $panne->technician->name ?? '-' }}</dd>
                            <dt class="col-sm-3">Date de résolution</dt>
                            <dd class="col-sm-9">{{ $panne->resolved_at->format('d/m/Y H:i') }}</dd>
                            @if($panne->duration_minutes !== null)
                                <dt class="col-sm-3">Durée intervention</dt>
                                <dd class="col-sm-9">{{ (int)($panne->duration_minutes / 60) }} h {{ $panne->duration_minutes % 60 }} min</dd>
                            @endif
                            @if($panne->resolution_notes)
                                <dt class="col-sm-3">Note de clôture</dt>
                                <dd class="col-sm-9">{{ $panne->resolution_notes }}</dd>
                            @endif
                            @if($panne->resolutionPhotos->isNotEmpty())
                                <dt class="col-sm-3">Photos de résolution</dt>
                                <dd class="col-sm-9">
                                    <div class="d-flex flex-wrap gap-3">
                                        @foreach($panne->resolutionPhotos as $photo)
                                            <a href="{{ $photo->public_url }}" target="_blank" rel="noopener" class="text-decoration-none">
                                                <img src="{{ $photo->public_url }}" alt="Photo de résolution" class="rounded border shadow-sm" style="width: 120px; height: 90px; object-fit: cover;">
                                                <div class="small text-muted mt-1">
                                                    {{ $photo->created_at?->format('d/m/Y H:i') ?? '-' }}
                                                </div>
                                            </a>
                                        @endforeach
                                    </div>
                                </dd>
                            @endif
                        @endif
                    </dl>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">Historique des interventions</div>
                <div class="card-body">
                    @forelse($panne->interventions as $inter)
                        <div class="d-flex border-bottom pb-2 mb-2">
                            <div class="me-3">
                                <span class="badge bg-light text-dark">{{ $inter->action ?? 'note' }}</span>
                            </div>
                            <div class="flex-grow-1">
                                <span class="small text-muted">{{ $inter->created_at->format('d/m/Y H:i') }} – {{ $inter->user->name ?? '-' }}</span>
                                @if($inter->notes)<p class="mb-0 small">{{ $inter->notes }}</p>@endif
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Aucune intervention enregistrée.</p>
                    @endforelse
                    @if(in_array($panne->status, ['signalée', 'en_cours']))
                        <form action="{{ route('maintenance.pannes.note', $panne) }}" method="POST" class="mt-3">
                            @csrf
                            <div class="input-group">
                                <input type="text" name="notes" class="form-control" placeholder="Ajouter une note..." required maxlength="1000">
                                <button type="submit" class="btn btn-outline-primary">Ajouter</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="resolveModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('maintenance.pannes.resolve', $panne) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Marquer comme résolue</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">Note de clôture (optionnel)</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Commentaire de clôture..."></textarea>
                        <label class="form-label mt-2">Durée intervention (minutes, optionnel)</label>
                        <input type="number" name="duration_minutes" class="form-control" min="0" placeholder="Laisser vide pour calcul automatique">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-success">Résoudre</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($currentReservation && $availableRoomsForRelogement->isNotEmpty())
    <div class="modal fade" id="relogementModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="{{ route('maintenance.relogements.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="reservation_id" value="{{ $currentReservation->id }}">
                    <input type="hidden" name="panne_id" value="{{ $panne->id }}">
                    <div class="modal-header">
                        <h5 class="modal-title">Déloger le client</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small">Suite à la panne signalée, déplacez le client vers une autre chambre. Le client sera notifié par email.</p>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Client</label>
                                <p class="mb-0">{{ $currentReservation->client_full_name ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Chambre actuelle</label>
                                <p class="mb-0">{{ $currentReservation->room->room_number ?? '-' }} – {{ $currentReservation->roomType->name ?? '-' }}</p>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Séjour</label>
                                <p class="mb-0">{{ $currentReservation->check_in_date->format('d/m/Y') }} → {{ $currentReservation->check_out_date->format('d/m/Y') }}</p>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nouvelle chambre <span class="text-danger">*</span></label>
                            <select name="new_room_id" class="form-select" required>
                                <option value="">Choisir une chambre</option>
                                @foreach($availableRoomsForRelogement as $room)
                                    <option value="{{ $room->id }}">{{ $room->room_number }} – {{ $room->roomType->name ?? '-' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Motif de délogement <span class="text-danger">*</span></label>
                            <textarea name="reason" class="form-control" rows="2" required maxlength="2000" placeholder="Ex : Panne climatisation, fuite salle de bain...">{{ $panne->description }}</textarea>
                        </div>
                        <p class="small text-muted mb-0">Date et agent seront enregistrés automatiquement.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-warning">Valider le délogement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
</x-app-layout>
