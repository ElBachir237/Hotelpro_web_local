<div class="card border-0 shadow-sm mb-3">
    <div class="card-header py-2">
        <h5 class="mb-0 card-title">
            <i class="bi bi-bell-fill me-2"></i>
            Enregistrement(s) à traiter ({{ $nouvellesDemandes->count() }})
        </h5>
    </div>
    <div class="card-body py-2">
        <div class="table-responsive">
            <table class="table table-sm table-hover table-striped align-middle mb-0 app-table table-compact" aria-label="Nouvelles demandes à traiter">
                <thead class="table-light">
                    <tr>
                        <th scope="col"><i class="bi bi-clock me-1 text-muted"></i>Reçue</th>
                        <th scope="col"><i class="bi bi-person me-1 text-muted"></i>Client</th>
                        <th scope="col"><i class="bi bi-telephone me-1 text-muted"></i>Contact</th>
                        <th scope="col"><i class="bi bi-calendar-range me-1 text-muted"></i>Dates</th>
                        <th scope="col"><i class="bi bi-door-open me-1 text-muted"></i>Chambre</th>
                        <th scope="col" class="text-center w-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($nouvellesDemandes as $reservation)
                    <tr>
                        <td><strong class="text-danger">{{ $reservation->created_at->diffForHumans() }}</strong></td>
                        <td>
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
                            {{ $reservation->check_in_date->format('d/m') }} → {{ $reservation->check_out_date->format('d/m') }}<br>
                            <small class="text-black badge bg-info">{{ $reservation->check_in_date->diffInDays($reservation->check_out_date) }} nuits</small>
                        </td>
                        <td><small class="text-black">{{ $reservation->roomType->name ?? 'Non spécifié' }}</small></td>
                        <td class="text-center">
                            <div class="d-flex flex-wrap gap-1 justify-content-center">
                                <a href="{{ route('reception.reservations.show', $reservation->id) }}" class="btn btn-outline-primary btn-sm" title="Voir détails"><i class="bi bi-eye"></i></a>
                                @if($reservation->status === 'pending')
                                    @if($reservation->can_validate)
                                        <button type="button" class="btn btn-success btn-sm dashboard-btn-validate" title="Valider"
                                            data-validate-url="{{ route('reception.reservations.validate', $reservation->id) }}">
                                            <i class="bi bi-check-circle"></i>
                                        </button>
                                    @else
                                        <a href="{{ route('reception.reservations.edit', $reservation->id) }}" class="btn btn-warning btn-sm" title="Compléter les infos pour pouvoir valider">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endif
                                    <button type="button" class="btn btn-danger btn-sm dashboard-btn-reject" title="Rejeter"
                                        data-reject-url="{{ route('reception.reservations.reject', $reservation->id) }}">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
