@if($recentReservations->count() > 0)
	<div class="table-responsive">
		<table class="table table-sm table-hover table-striped align-middle mb-0 app-table table-compact" aria-label="Enregistrements récents">
			<thead class="table-light">
				<tr>
					<th scope="col"><i class="bi bi-person me-1 text-muted"></i>Client</th>
					<th scope="col" class="d-none d-md-table-cell"><i class="bi bi-envelope me-1 text-muted"></i>Email</th>
					<th scope="col"><i class="bi bi-calendar-event me-1 text-muted"></i>Date</th>
					<th scope="col"><i class="bi bi-tag me-1 text-muted"></i>Statut</th>
					<th scope="col" class="text-end w-actions">Actions</th>
				</tr>
			</thead>
			<tbody>
				@foreach($recentReservations as $reservation)
					<tr>
						<td>{{ $reservation->data['nom'] ?? 'N/A' }}</td>
						<td class="d-none d-md-table-cell">{{ $reservation->data['email'] ?? 'N/A' }}</td>
						<td>{{ $reservation->created_at->format('d/m/Y') }}</td>
						<td>
							<span class="badge bg-{{ $reservation->status === 'validated' ? 'success' : ($reservation->status === 'rejected' ? 'danger' : 'warning') }}">
								{{ ucfirst($reservation->status) }}
							</span>
						</td>
						<td class="text-end">
							<a href="{{ route('hotel.reservations.show', $reservation) }}" class="btn btn-sm btn-outline-primary">
								<i class="bi bi-eye"></i>
							</a>
						</td>
					</tr>
				@endforeach
			</tbody>
		</table>
	</div>
@else
	<x-super.empty-table icon="bi-calendar-x" title="Aucun enregistrement" message="Aucun enregistrement pour le moment." />
@endif
