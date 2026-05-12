@php
    $prefix = $context['areasRoutePrefix'] ?? 'maintenance.areas';
    $isReception = ($prefix === 'reception.areas');
@endphp
<x-app-layout>
    <x-slot name="header">{{ $categoryLabel }}</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 d-flex align-items-center">
                <i class="bi bi-grid-fill me-2 text-primary"></i>
                {{ $categoryLabel }}
            </h4>
            <p class="text-muted small mb-0">{{ $hotel->name }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route($prefix . '.index') }}" class="btn btn-outline-secondary"><i class="bi bi-grid-3x3-gap me-1"></i>Tous les espaces</a>
            @if($canManage ?? false)
                <a href="{{ route($prefix . '.create', $category) }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>Ajouter un espace
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-2 mb-4">
        <div class="col"><div class="card border-0 shadow-sm"><div class="card-body py-2 text-center small"><i class="bi bi-exclamation-triangle text-warning me-1"></i><span class="text-warning fw-bold">{{ $stats['issue'] }}</span> Problème(s)</div></div></div>
        <div class="col"><div class="card border-0 shadow-sm"><div class="card-body py-2 text-center small"><i class="bi bi-wrench text-info me-1"></i><span class="text-info fw-bold">{{ $stats['maintenance'] }}</span> Maintenance</div></div></div>
        <div class="col"><div class="card border-0 shadow-sm"><div class="card-body py-2 text-center small"><i class="bi bi-slash-circle text-danger me-1"></i><span class="text-danger fw-bold">{{ $stats['out_of_service'] }}</span> Hors service</div></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
            <strong>Liste des espaces ({{ $areas->count() }})</strong>
        </div>
        <div class="card-body p-0">
            @if($areas->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 60px;">Photo</th>
                                <th>Code / Nom</th>
                                <th>Localisation</th>
                                <th>État technique</th>
                                <th>Actif</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($areas as $area)
                                <tr>
                                    <td>
                                        @if($area->photo_path)
                                            <img src="{{ $area->photo_path }}" alt="{{ $area->name }}" class="rounded shadow-sm" style="width: 45px; height: 45px; object-fit: cover;">
                                        @else
                                            <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                                                <i class="bi bi-camera text-muted small"></i>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <code>{{ $area->code }}</code><br>
                                        <strong>{{ $area->name }}</strong>
                                    </td>
                                    <td class="small">
                                        <span class="text-dark"><i class="bi bi-geo-alt me-1"></i>{{ $area->floor }}</span>
                                        @if($area->building)<br><span class="text-muted ms-3">{{ $area->building }}</span>@endif
                                        @if($area->zone)<br><span class="text-muted ms-3">{{ $area->zone }}</span>@endif
                                    </td>
                                    <td>
                                        @if($area->technical_state === 'issue')<span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i>Problème signalé</span>
                                        @elseif($area->technical_state === 'maintenance')<span class="badge bg-info"><i class="bi bi-wrench me-1"></i>En maintenance</span>
                                        @elseif($area->technical_state === 'out_of_service')<span class="badge bg-danger"><i class="bi bi-slash-circle me-1"></i>Hors service</span>
                                        @else<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Normal</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($area->is_active)
                                            <span class="badge bg-light text-success border border-success">Oui</span>
                                        @else
                                            <span class="badge bg-light text-muted border">Non</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($canManage ?? false)
                                            <div class="btn-group btn-group-sm">
                                                <a href="#" class="btn btn-outline-primary" title="Modifier"><i class="bi bi-pencil"></i></a>
                                                <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalPanne-{{ $area->id }}" title="Signaler une panne">
                                                    <i class="bi bi-tools"></i>
                                                </button>
                                                <form action="{{ route($prefix . '.destroy', $area) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cet espace ?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="badge bg-light text-muted border">Lecture seule</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-5">
                    <i class="bi bi-grid text-muted" style="font-size: 3rem;"></i>
                    <p class="mt-3">Aucun espace dans cette catégorie.</p>
                    @if($canManage ?? false)
                        <a href="{{ route($prefix . '.create', $category) }}" class="btn btn-primary">Ajouter le premier espace</a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
