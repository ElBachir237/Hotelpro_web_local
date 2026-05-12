<x-app-layout>
    <x-slot name="header">Déclarer un objet trouvé</x-slot>

    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent d-flex justify-content-between">
                    <h5 class="mb-0"><i class="bi bi-plus-lg me-2"></i>Informations de l'objet</h5>
                    <a href="{{ route('reception.lost-found.index') }}" class="btn btn-sm btn-outline-secondary">Retour</a>
                </div>
                <div class="card-body">
                    <form action="{{ route('reception.lost-found.store') }}" method="POST">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Lieu (Chambre)</label>
                                <select name="room_id" class="form-select">
                                    <option value="">-- Autre lieu (Lobby, Restaurant...) --</option>
                                    @foreach($rooms as $room)
                                        <option value="{{ $room->id }}">Chambre {{ $room->room_number }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Précision du lieu (si autre)</label>
                                <input type="text" name="location" class="form-control" placeholder="Ex: Restaurant Le Gourmet">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description de l'objet <span class="text-danger">*</span></label>
                            <textarea name="description" class="form-control" rows="3" required placeholder="Ex: Montre de luxe, bracelet en or, etc."></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date de la découverte <span class="text-danger">*</span></label>
                                <input type="date" name="found_at" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Lieu de stockage</label>
                                <input type="text" name="storage_location" class="form-control" placeholder="Ex: Coffre réception">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nom potentiel du propriétaire (client)</label>
                            <input type="text" name="guest_name" class="form-control" placeholder="Ex: M. Jean Dupont">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Notes internes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>Enregistrer au registre
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
