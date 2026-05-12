<!-- <div class="card border-0 shadow-sm mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-box-arrow-in-right me-2"></i>
            Enregistrements du jour (<span id="reception-arrivees-count">{{ $arriveesAujourdhui->count() }}</span>)
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover table-striped align-middle mb-0 app-table" aria-label="Arrivées du jour">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="text-black"><i class="bi bi-person me-1 text-muted"></i>Client</th>
                        <th scope="col" class="text-black"><i class="bi bi-telephone me-1 text-muted"></i>Contact</th>
                        <th scope="col" class="text-black"><i class="bi bi-door-open me-1 text-muted"></i>Chambre</th>
                        <th scope="col" class="text-black"><i class="bi bi-moon me-1 text-muted"></i>Nuits</th>
                        <th scope="col" class="text-black"><i class="bi bi-tag me-1 text-muted"></i>Statut</th>
                        <th scope="col" class="text-center w-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($arriveesAujourdhui as $reservation)
                    <tr>
                        <td class="text-black">
                            <strong class="text-black">{{ $reservation->client_full_name }}</strong><br>
                            <small class="text-black">{{ $reservation->data['nombre_adultes'] }} adulte(s), {{ $reservation->data['nombre_enfants'] ?? 0 }} enfant(s)</small>
                        </td>
                        <td>
                            <small class="text-black">
                                <i class="text-black bi bi-envelope me-1"></i>{{ $reservation->client_email }}<br>
                                <i class="text-black bi bi-telephone me-1"></i>{{ $reservation->client_phone }}
                            </small>
                        </td>
                        <td class="text-black">
                            @if($reservation->room)
                                <span class="text-black badge bg-info"><i class="text-black bi bi-door-closed me-1"></i>{{ $reservation->room->room_number }}</span>
                            @else
                                <span class="text-black badge bg-warning">Non assignée</span>
                            @endif
                        </td>
                        <td class="text-black">{{ $reservation->check_in_date->diffInDays($reservation->check_out_date) }}</td>
                        <td class="text-black">
                            @if($reservation->status === 'checked_in')
                                <span class="text-black badge bg-success">Présent</span>
                            @elseif($reservation->status === 'validated')
                                <span class="text-black badge bg-info">Validée</span>
                            @else
                                <span class="text-black badge bg-warning">En attente</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($reservation->status === 'validated' && !$reservation->room_id)
                                <a href="{{ route('reception.reservations.assign-room', $reservation->id) }}" class="btn btn-warning btn-sm me-1" title="Assigner une chambre"><i class="bi bi-door-open"></i> Assigner</a>
                            @endif
                            <a href="{{ route('reception.reservations.show', $reservation->id) }}" class="btn btn-primary btn-sm" title="Voir détails"><i class="bi bi-eye"></i> Voir</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6">
                            <x-super.empty-table icon="bi-box-arrow-in-right" title="Aucune arrivée prévue aujourd'hui" message="Les arrivées du jour s'affichent ici." />
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div> -->
