<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clipboard-check me-2"></i>Inspection des chambres</span>
            <span class="badge bg-success">Chambres prêtes : {{ $readyRooms->count() }}</span>
        </div>
    </x-slot>

    <div class="container-fluid py-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        @endif

        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 text-primary">
                    <i class="bi bi-door-open me-2"></i>Chambres en attente d'inspection
                </h5>
                <p class="small text-muted mb-0 mt-1">Les chambres dont le nettoyage est terminé (« Prête »). Approuvez pour les marquer disponibles ou refusez pour les renvoyer au service des étages.</p>
            </div>
            <div class="card-body p-0">
                @if($readyRooms->isEmpty())
                    <div class="p-5 text-center text-muted">
                        <i class="bi bi-check2-all display-4 mb-3 d-block text-success"></i>
                        <p class="mb-0">Aucune chambre en attente d'inspection.</p>
                        <small>Les chambres apparaîtront ici une fois le nettoyage terminé par le service des étages.</small>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Chambre</th>
                                    <th>Type</th>
                                    <th>Étage</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($readyRooms as $room)
                                    <tr>
                                        <td>
                                            <strong>Chambre {{ $room->room_number }}</strong>
                                        </td>
                                        <td>{{ $room->roomType->name ?? '–' }}</td>
                                        <td>{{ $room->floor ?? '–' }}</td>
                                        <td class="text-end">
                                            <form action="{{ route('hotel.room-inspection.approve', $room) }}" method="POST" class="d-inline" data-action="approve" data-room="{{ $room->room_number }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="bi bi-check-circle me-1"></i>Approuver
                                                </button>
                                            </form>
                                            <form action="{{ route('hotel.room-inspection.refuse', $room) }}" method="POST" class="d-inline ms-1" data-action="refuse" data-room="{{ $room->room_number }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-warning" onclick="return confirm('Renvoi de la chambre {{ $room->room_number }} au nettoyage. Continuer ?');">
                                                    <i class="bi bi-x-circle me-1"></i>Refuser
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
