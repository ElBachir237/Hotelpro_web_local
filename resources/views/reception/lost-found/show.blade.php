<x-app-layout>
    <x-slot name="header">Détails de l'objet trouvé #{{ $foundItem->id }}</x-slot>

    <div class="row">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent d-flex justify-content-between">
                    <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Détails de l'objet</h5>
                    <a href="{{ route('reception.lost-found.index') }}" class="btn btn-sm btn-outline-secondary">Retour</a>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <label class="form-label fw-bold">Statut actuel</label><br>
                        @if($foundItem->status === 'stored')
                            <span class="badge bg-warning text-black fs-6">Mis en sécurité</span>
                        @elseif($foundItem->status === 'claimed')
                            <span class="badge bg-info text-black fs-6">Réclamé</span>
                        @else
                            <span class="badge bg-success text-black fs-6">Restitué</span>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Lieu / Chambre</label><br>
                        @if($foundItem->room)
                            <span class="badge bg-outline-primary fs-6">Chambre {{ $foundItem->room->room_number }}</span>
                        @else
                            <span class="text-muted">{{ $foundItem->location }}</span>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Description de l'objet</label>
                        <p class="bg-light p-3 rounded">{{ $foundItem->description }}</p>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Date de découverte</label><br>
                            <span class="text-muted">{{ $foundItem->found_at->format('d/m/Y') }}</span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Lieu de stockage</label><br>
                            <span class="text-muted">{{ $foundItem->storage_location ?? 'Non précisé' }}</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Propriétaire présumé</label><br>
                        <span class="text-muted">{{ $foundItem->guest_name ?? 'Inconnu' }}</span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Enregistré par</label><br>
                        <span class="text-muted">{{ $foundItem->creator->name }} le {{ $foundItem->created_at->format('d/m/Y H:i') }}</span>
                    </div>

                    @if($foundItem->notes)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Notes internes</label>
                        <p class="text-muted small">{{ $foundItem->notes }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                    <h5 class="mb-0"><i class="bi bi-box-arrow-right me-2"></i>Actions & Restitution</h5>
                </div>
                <div class="card-body">
                    @if($foundItem->status !== 'returned')
                        <form action="{{ route('reception.lost-found.claim', $foundItem->id) }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-bold">Nouveau statut</label>
                                <select name="status" class="form-select" required>
                                    <option value="claimed" {{ $foundItem->status === 'claimed' ? 'selected' : '' }}>Objet Réclamé</option>
                                    <option value="returned">Objet Restitué au client</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Nom du client (pour restitution)</label>
                                <input type="text" name="guest_name" class="form-control" value="{{ $foundItem->guest_name }}" placeholder="Confirmer le nom du client">
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Voulez-vous mettre à jour le statut de cet objet ?')">
                                    <i class="bi bi-check-lg me-1"></i>Mettre à jour le statut
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="alert alert-success d-flex align-items-center mb-0">
                            <i class="bi bi-check-circle-fill me-2 fs-4"></i>
                            <div>
                                Cet objet a été officiellement restitué au client. Le dossier est clos.
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
