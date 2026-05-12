<x-app-layout>
    <x-slot name="header">Linge & Objets trouvÃ©s</x-slot>

    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-search me-2"></i>Mes signalements (Buanderie)</h5>
                    <a href="{{ route('laundry.dashboard') }}" class="btn btn-outline-secondary btn-sm">Tableau de bord</a>
                </div>
                <div class="card-body">
                    <!-- Filtres -->
                    <form method="GET" action="{{ route('laundry.lost-found.index') }}" class="row g-2 mb-4">
                        <div class="col-md-4">
                            <input type="text" name="room" class="form-control form-control-sm" placeholder="Chambre..." value="{{ request('room') }}">
                        </div>
                        <div class="col-md-4">
                            <div class="input-group input-group-sm">
                                <input type="date" name="from" class="form-control" value="{{ request('from') }}">
                                <input type="date" name="to" class="form-control" value="{{ request('to') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
                            <a href="{{ route('laundry.lost-found.index') }}" class="btn btn-outline-secondary btn-sm">RAZ</a>
                        </div>
                    </form>

                    @if($items->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Chambre</th>
                                        <th>Description</th>
                                        <th>Conserver dans</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($items as $item)
                                        <tr>
                                            <td>{{ $item->found_at->format('d/m/Y') }}</td>
                                            <td><strong>{{ $item->room->room_number ?? $item->location }}</strong></td>
                                            <td>{{ $item->description }}</td>
                                            <td>{{ $item->storage_location ?? '-' }}</td>
                                            <td>
                                                <span class="badge @if($item->status === 'stored') bg-warning text-black @elseif($item->status === 'claimed') bg-info @else bg-success @endif">
                                                    {{ $item->status === 'stored' ? 'Mis en sÃ©curitÃ©' : ($item->status === 'claimed' ? 'RÃ©clamÃ©' : 'RestituÃ©') }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <p class="text-muted">Aucun objet signalÃ© par la buanderie pour le moment.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
