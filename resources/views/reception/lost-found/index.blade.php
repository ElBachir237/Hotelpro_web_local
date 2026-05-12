<x-app-layout>
    <x-slot name="header">Service Lost & Found - Objets Trouvés & Égarés</x-slot>

    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-search me-2"></i>Registre des objets trouvés</h5>
                        <a href="{{ route('reception.lost-found.create') }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-lg me-1"></i>Déclarer un objet
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filtres -->
                    <form method="GET" action="{{ route('reception.lost-found.index') }}" class="row g-3 mb-4 border-bottom pb-3">
                        <div class="col-md-3">
                            <label class="form-label small">Source / Service</label>
                            <select name="source" class="form-select form-select-sm">
                                <option value="">Toutes les sources</option>
                                <option value="reception" {{ request('source') == 'reception' ? 'selected' : '' }}>RÃ©ception</option>
                                <option value="housekeeping" {{ request('source') == 'housekeeping' ? 'selected' : '' }}>Service Ã‰tages</option>
                                <option value="laundry" {{ request('source') == 'laundry' ? 'selected' : '' }}>Buanderie</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Chambre</label>
                            <input type="text" name="room" class="form-control form-control-sm" placeholder="Ex: 102" value="{{ request('room') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">PÃ©riode</label>
                            <div class="input-group input-group-sm">
                                <input type="date" name="from" class="form-control" value="{{ request('from') }}">
                                <input type="date" name="to" class="form-control" value="{{ request('to') }}">
                            </div>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary btn-sm w-100">Filtrer</button>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <a href="{{ route('reception.lost-found.index') }}" class="btn btn-outline-secondary btn-sm w-100">RÃ©initialiser</a>
                        </div>
                    </form>

                    @if($items->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>SignalÃ© par</th>
                                        <th>Lieu / Chambre</th>
                                        <th>Description</th>
                                        <th>Conserver dans</th>
                                        <th>Statut</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($items as $item)
                                        <tr>
                                            <td>{{ $item->found_at->format('d/m/Y') }}</td>
                                            <td>
                                                @php
                                                    $sourceLabel = 'RÃ©ception';
                                                    $badgeClass = 'bg-info';
                                                    if ($item->creator) {
                                                        if ($item->creator->hasRole('housekeeping')) {
                                                            $sourceLabel = 'Service Ã‰tages';
                                                            $badgeClass = 'bg-success';
                                                        } elseif ($item->creator->hasRole('laundry')) {
                                                            $sourceLabel = 'Buanderie';
                                                            $badgeClass = 'bg-primary';
                                                        }
                                                    }
                                                @endphp
                                                <span class="badge {{ $badgeClass }} small mb-1">{{ $sourceLabel }}</span><br>
                                                <small class="text-muted">{{ $item->creator->name ?? 'SystÃ¨me' }}</small>
                                            </td>
                                            <td>
                                                @if($item->room)
                                                    <span class="badge bg-outline-primary">Chambre {{ $item->room->room_number }}</span>
                                                @else
                                                    <span class="text-muted">{{ $item->location }}</span>
                                                @endif
                                            </td>
                                            <td><strong>{{ Str::limit($item->description, 30) }}</strong></td>
                                            <td><i class="bi bi-box me-1 text-muted"></i>{{ $item->storage_location ?? 'Non prÃ©cisÃ©' }}</td>
                                            <td>
                                                @if($item->status === 'stored')
                                                    <span class="badge bg-warning text-black">Mis en sÃ©curitÃ©</span>
                                                @elseif($item->status === 'claimed')
                                                    <span class="badge bg-info text-black">RÃ©clamÃ©</span>
                                                @else
                                                    <span class="badge bg-success text-black">RestituÃ©</span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('reception.lost-found.show', $item->id) }}" class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="bi bi-search text-muted" style="font-size: 3rem;"></i>
                            <p class="mt-3 text-muted">Aucun objet n'est actuellement répertorié au registre.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
