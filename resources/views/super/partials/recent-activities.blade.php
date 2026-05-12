@if($recentActivities->count() > 0)
	<div class="list-group list-group-flush">
		@foreach($recentActivities as $activity)
			<div class="list-group-item border-0 px-0 py-2">
				<div class="d-flex align-items-start">
					<div class="activity-icon me-3">
						@php
							$iconClass = 'bi-info-circle';
							$iconColor = 'text-secondary';
							if(str_contains(strtolower($activity->description), 'créé') || str_contains(strtolower($activity->description), 'ajout')) {
								$iconClass = 'bi-plus-circle-fill';
								$iconColor = 'text-success';
							} elseif(str_contains(strtolower($activity->description), 'supprimé') || str_contains(strtolower($activity->description), 'retiré')) {
								$iconClass = 'bi-trash-fill';
								$iconColor = 'text-danger';
							} elseif(str_contains(strtolower($activity->description), 'modifié') || str_contains(strtolower($activity->description), 'mis à jour')) {
								$iconClass = 'bi-pencil-fill';
								$iconColor = 'text-warning';
							} elseif(str_contains(strtolower($activity->description), 'enregistrement')) {
								$iconClass = 'bi-calendar-check-fill';
								$iconColor = 'text-info';
							} elseif(str_contains(strtolower($activity->description), 'hôtel')) {
								$iconClass = 'bi-building';
								$iconColor = 'text-primary';
							} elseif(str_contains(strtolower($activity->description), 'utilisateur') || str_contains(strtolower($activity->description), 'user')) {
								$iconClass = 'bi-person-fill';
								$iconColor = 'text-info';
							}
						@endphp
						<i class="bi {{ $iconClass }} {{ $iconColor }} fs-4"></i>
					</div>
					<div class="flex-grow-1">
						<div class="d-flex justify-content-between align-items-start mb-1">
							<h6 class="mb-0">{{ $activity->description }}</h6>
							<small class="text-muted ms-3 text-nowrap">{{ $activity->created_at->diffForHumans() }}</small>
						</div>
						<div class="text-muted small">
							@if($activity->subject)
								<span class="me-3">
									<i class="bi bi-box me-1"></i>
									<strong>{{ class_basename($activity->subject_type) }}:</strong>
									@if(method_exists($activity->subject, 'name'))
										{{ $activity->subject->name }}
									@elseif(method_exists($activity->subject, 'room_number'))
										{{ $activity->subject->room_number }}
									@else
										#{{ $activity->subject_id }}
									@endif
								</span>
							@endif
							@if($activity->causer)
								<span class="me-3">
									<i class="bi bi-person me-1"></i>
									<strong>Par:</strong> {{ $activity->causer->name }}
								</span>
							@endif
							@if($activity->properties && isset($activity->properties['hotel_name']))
								<span>
									<i class="bi bi-building me-1"></i>
									<strong>Hôtel:</strong> {{ $activity->properties['hotel_name'] }}
								</span>
							@endif
						</div>
						@if($activity->properties && count($activity->properties) > 1)
							<div class="mt-2">
								@foreach($activity->properties as $key => $value)
									@if($key !== 'hotel_name' && !is_array($value))
										<span class="badge bg-light text-dark me-1">{{ ucfirst($key) }}: {{ $value }}</span>
									@endif
								@endforeach
							</div>
						@endif
					</div>
				</div>
			</div>
		@endforeach
	</div>
	<div class="text-center mt-3">
		<a href="{{ route('super.activity') }}" class="btn btn-outline-primary btn-sm">
			<i class="bi bi-list-ul me-1"></i>Voir toutes les activités
		</a>
	</div>
@else
	<div class="text-center py-4">
		<i class="bi bi-inbox fs-1 text-muted"></i>
		<p class="text-muted mt-2 mb-0">Aucune activité récente dans les dernières 24 heures</p>
	</div>
@endif
