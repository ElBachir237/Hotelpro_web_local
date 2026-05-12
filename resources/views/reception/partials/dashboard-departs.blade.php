<div class="card border-0 shadow-sm mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-box-arrow-right me-2"></i>
            Départs du jour (<span id="reception-departs-count">{{ $departsAujourdhui->count() }}</span>)
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover table-striped align-middle mb-0 app-table" aria-label="Départs du jour">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="text-black"><i class="bi bi-door-open me-1 text-muted"></i>Chambre</th>
                        <th scope="col" class="text-black"><i class="bi bi-person me-1 text-muted"></i>Client</th>
                        <th scope="col" class="text-black"><i class="bi bi-telephone me-1 text-muted"></i>Contact</th>
                        <th scope="col" class="text-black"><i class="bi bi-moon me-1 text-muted"></i>Nuits</th>
                        <th scope="col" class="text-black"><i class="bi bi-tag me-1 text-muted"></i>Statut</th>
                        <th scope="col" class="text-center w-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($departsAujourdhui as $reservation)
                    <tr class="text-black">
                        <td>
                            @if($reservation->room)
                                <span class="text-black badge bg-info"><i class="text-black bi bi-door-closed me-1"></i>{{ $reservation->room->room_number }}</span>
                            @else
                                <span class="text-black badge bg-secondary">-</span>
                            @endif
                        </td>
                        <td><strong class="text-black">{{ $reservation->client_full_name }}</strong></td>
                        <td>
                            <small class="text-black">
                                <i class="text-black bi bi-envelope me-1"></i>{{ $reservation->client_email }}<br>
                                <i class="text-black bi bi-telephone me-1"></i>{{ $reservation->client_phone }}
                            </small>
                        </td>
                        <td class="text-black">{{ $reservation->check_in_date->diffInDays($reservation->check_out_date) }}</td>
                        <td class="text-black">
                            @if($reservation->status === 'checked_out')
                                <span class="text-black badge bg-secondary">Parti</span>
                            @else
                                <span class="text-black badge bg-success">Présent</span>
                            @endif
                        </td>
                        <td class="text-center text-black">
                            <a href="{{ route('reception.reservations.show', $reservation->id) }}" class="btn btn-primary btn-sm" title="Voir détails"><i class="bi bi-eye"></i> Voir</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6">
                            <x-super.empty-table icon="bi-box-arrow-right" title="Aucun départ prévu aujourd'hui" message="Les départs du jour s'affichent ici." />
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
