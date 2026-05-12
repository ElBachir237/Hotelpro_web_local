<x-app-layout>
    <x-slot name="header">Checklist de nettoyage (points par type de chambre)</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <p class="text-muted mb-0">Définissez les points de contrôle affichés aux agents housekeeping lors du nettoyage. Les points obligatoires doivent être cochés avant de valider la chambre.</p>
        <div>
            <a href="{{ route('hotel.checklist-templates.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Ajouter un point
            </a>
            <a href="{{ route('hotel.dashboard') }}" class="btn btn-outline-secondary ms-2">Tableau de bord</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @forelse($roomTypes as $roomType)
        @php
            $templates = $templatesByType->get($roomType->id, collect());
        @endphp
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-door-closed me-2"></i>{{ $roomType->name }}</h5>
                <a href="{{ route('hotel.checklist-templates.create', ['room_type_id' => $roomType->id]) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-plus me-1"></i>Ajouter un point
                </a>
            </div>
            <div class="card-body">
                @if($templates->isEmpty())
                    <p class="text-muted mb-0">Aucun point de checklist pour ce type. Les agents pourront terminer sans cocher de points.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">Ordre</th>
                                    <th>Libellé</th>
                                    <th class="text-center">Obligatoire</th>
                                    <th class="text-center">Note</th>
                                    <th class="text-center">Actif</th>
                                    <th style="width: 140px;" class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($templates as $t)
                                    <tr>
                                        <td>{{ $t->display_order }}</td>
                                        <td>{{ $t->label }}</td>
                                        <td class="text-center">
                                            @if($t->is_mandatory)
                                                <span class="badge bg-warning text-dark">Oui</span>
                                            @else
                                                <span class="text-muted">Non</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($t->can_add_note)
                                                <i class="bi bi-chat-text text-success"></i>
                                            @else
                                                <span class="text-muted">–</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($t->active)
                                                <span class="badge bg-success">Actif</span>
                                            @else
                                                <span class="badge bg-secondary">Inactif</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('hotel.checklist-templates.edit', $t) }}" class="btn btn-sm btn-outline-secondary">Modifier</a>
                                            <form action="{{ route('hotel.checklist-templates.destroy', $t) }}" method="post" class="d-inline" onsubmit="return confirm('Supprimer ce point ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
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
    @empty
        <div class="alert alert-info">
            Aucun type de chambre. Créez d’abord des types de chambres pour pouvoir définir des points de checklist.
        </div>
    @endforelse
</x-app-layout>
