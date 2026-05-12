<x-app-layout>
	<x-slot name="header">
		<i class="bi bi-activity me-2"></i>Journal d'Activité de l'Hôtel
	</x-slot>
	
	<!-- Statistiques en haut -->
	<div class="row g-3 mb-4">
		<div class="col-md-2">
			<div class="stat-card">
				<i class="bi bi-list-check stat-icon icon-primary"></i>
				<div class="stat-value">{{ $stats['total_activities'] }}</div>
				<div class="stat-label">Total activités</div>
			</div>
		</div>
		<div class="col-md-2">
			<div class="stat-card">
				<i class="bi bi-calendar-day stat-icon icon-info"></i>
				<div class="stat-value">{{ $stats['activities_today'] }}</div>
				<div class="stat-label">Aujourd'hui</div>
			</div>
		</div>
		<div class="col-md-2">
			<div class="stat-card">
				<i class="bi bi-calendar-week stat-icon icon-success"></i>
				<div class="stat-value">{{ $stats['activities_week'] }}</div>
				<div class="stat-label">Cette semaine</div>
			</div>
		</div>
		<div class="col-md-2">
			<div class="stat-card">
				<i class="bi bi-calendar-month stat-icon icon-warning"></i>
				<div class="stat-value">{{ $stats['activities_month'] }}</div>
				<div class="stat-label">Ce mois</div>
			</div>
		</div>
		<div class="col-md-2">
			<div class="stat-card">
				<i class="bi bi-people stat-icon icon-secondary"></i>
				<div class="stat-value">{{ $stats['unique_users'] }}</div>
				<div class="stat-label">Utilisateurs actifs</div>
			</div>
		</div>
		<div class="col-md-2">
			<div class="stat-card">
				<i class="bi bi-bar-chart-line stat-icon icon-danger"></i>
				<div class="stat-value">{{ $activities_chart->sum('count') }}</div>
				<div class="stat-label">7 derniers jours</div>
			</div>
		</div>
	</div>

	<!-- Filtres -->
	<div class="modern-card mb-4">
		<div class="card-header">
			<h6 class="mb-0 text-white">
				<i class="bi bi-funnel me-2"></i>Filtres avancés
			</h6>
		</div>
		<div class="card-body">
			<form method="GET" class="row g-3">
				<div class="col-md-3">
					<label class="form-label small fw-bold">Rechercher</label>
					<input type="text" name="search" class="form-control" placeholder="Description, motif..." value="{{ request('search') }}">
				</div>
				<div class="col-md-2">
					<label class="form-label small fw-bold">Utilisateur</label>
					<select name="user_id" class="form-select">
						<option value="">Tous les membres</option>
						@foreach($users as $user)
							<option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
								{{ $user->name }}
							</option>
						@endforeach
					</select>
				</div>
				<div class="col-md-2">
					<label class="form-label small fw-bold">Action</label>
					<select name="action_type" class="form-select">
						<option value="">Toutes les actions</option>
						@foreach($actionTypes ?? [] as $key => $label)
							<option value="{{ $key }}" {{ request('action_type') == $key ? 'selected' : '' }}>
								{{ $label }}
							</option>
						@endforeach
					</select>
				</div>
                <div class="col-md-2">
					<label class="form-label small fw-bold">Catégorie</label>
					<select name="action_category" class="form-select">
						<option value="">Toutes</option>
						@foreach($actionCategories ?? [] as $key => $label)
							<option value="{{ $key }}" {{ request('action_category') == $key ? 'selected' : '' }}>
								{{ $label }}
							</option>
						@endforeach
					</select>
				</div>
				<div class="col-md-3">
					<label class="form-label small fw-bold">Période</label>
					<div class="input-group">
						<input type="date" name="date_debut" class="form-control" value="{{ request('date_debut') }}">
						<span class="input-group-text">→</span>
						<input type="date" name="date_fin" class="form-control" value="{{ request('date_fin') }}">
					</div>
				</div>
				<div class="col-md-12 text-end">
					<button type="submit" class="btn btn-primary px-4">
						<i class="bi bi-search me-1"></i>Filtrer
					</button>
					<a href="{{ route('hotel.activity') }}" class="btn btn-outline-secondary">
						<i class="bi bi-arrow-clockwise me-1"></i>Réinitialiser
					</a>
				</div>
			</form>
		</div>
	</div>

	<div class="row">
		<!-- Liste des activités -->
		<div class="col-md-9">
			<div class="modern-card">
				<div class="card-header d-flex justify-content-between align-items-center">
					<h6 class="mb-0 text-white">
						<i class="bi bi-clock-history me-2"></i>Flux d'activités en temps réel
					</h6>
					<span class="badge bg-white text-primary">{{ $totalActivities }} actions</span>
				</div>
				<div class="card-body p-0">
					@if($activities->count() > 0)
						<div class="activity-timeline" id="activities-timeline">
							@foreach($activities as $activity)
								<div class="activity-item">
									<div class="activity-icon-wrapper">
										@php
											$iconClass = 'bi-info-circle';
											$iconColor = 'secondary';
											$actionType = $activity->properties['action_type'] ?? null;
											
											if ($actionType === 'reservation_validated') { $iconClass = 'bi-check-circle-fill'; $iconColor = 'success'; }
											elseif ($actionType === 'reservation_rejected') { $iconClass = 'bi-x-circle-fill'; $iconColor = 'danger'; }
											elseif ($actionType === 'reservation_checkin') { $iconClass = 'bi-box-arrow-in-right'; $iconColor = 'info'; }
											elseif ($actionType === 'reservation_checkout') { $iconClass = 'bi-box-arrow-right'; $iconColor = 'primary'; }
											elseif ($activity->event === 'created') { $iconClass = 'bi-plus-circle-fill'; $iconColor = 'success'; }
											elseif ($activity->event === 'deleted') { $iconClass = 'bi-trash-fill'; $iconColor = 'danger'; }
											elseif ($activity->event === 'updated') { $iconClass = 'bi-pencil-fill'; $iconColor = 'warning'; }
										@endphp
										<div class="activity-icon bg-{{ $iconColor }}-soft">
											<i class="bi {{ $iconClass }} text-{{ $iconColor }}"></i>
										</div>
									</div>
									
									<div class="activity-content">
										<div class="activity-header">
											<h6 class="activity-title">{{ $activity->description }}</h6>
											<span class="activity-time">
                                                <i class="bi bi-clock me-1"></i>{{ $activity->created_at->diffForHumans() }}
                                            </span>
										</div>
										
										<div class="activity-details">
											<span class="detail-item">
												<i class="bi bi-person-circle me-1"></i>
												<strong>{{ $activity->causer->name ?? $activity->properties['user_name'] ?? 'Système' }}</strong>
                                                @if($activity->causer && $activity->causer->roles->count() > 0)
                                                    <span class="badge bg-light text-dark border ms-1" style="font-size: 0.7rem;">
                                                        {{ ucfirst($activity->causer->roles->first()->name) }}
                                                    </span>
                                                @endif
											</span>
											@if($activity->ip_address)
												<span class="detail-item"><i class="bi bi-geo-alt me-1"></i>{{ $activity->ip_address }}</span>
											@endif
                                            @if($activity->subject)
                                                <span class="detail-item">
                                                    <i class="bi bi-box me-1"></i>
                                                    {{ class_basename($activity->subject_type) }}: 
                                                    <strong>
                                                        @if(method_exists($activity->subject, 'name')) {{ $activity->subject->name }}
                                                        @elseif(method_exists($activity->subject, 'room_number')) Chambre {{ $activity->subject->room_number }}
                                                        @else #{{ $activity->subject_id }} @endif
                                                    </strong>
                                                </span>
                                            @endif
										</div>

										@if($activity->properties && (isset($activity->properties['changes']) || (isset($activity->properties['old_values']) && isset($activity->properties['new_values']))))
										<div class="activity-changes mt-2 p-3 bg-light rounded shadow-sm border-start border-4 border-{{ $iconColor }}">
											<div class="fw-bold text-muted small mb-2 text-uppercase">Détails de l'action :</div>
											@if(isset($activity->properties['changes']))
												@foreach($activity->properties['changes'] as $field => $value)
													<div class="mb-1 d-flex">
                                                        <code class="me-2">{{ $field }}</code>
                                                        <span class="text-dark">{{ is_array($value) ? json_encode($value) : $value }}</span>
                                                    </div>
												@endforeach
											@else
                                                @foreach($activity->properties['old_values'] as $field => $oldValue)
                                                    @php $newValue = $activity->properties['new_values'][$field] ?? null; @endphp
                                                    @if($oldValue != $newValue)
                                                        <div class="mb-1 small">
                                                            <code class="text-primary">{{ $field }}</code>: 
                                                            <span class="text-danger-emphasis text-decoration-line-through">{{ is_array($oldValue) ? '...' : $oldValue }}</span>
                                                            <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                                            <span class="text-success-emphasis fw-bold">{{ is_array($newValue) ? '...' : $newValue }}</span>
                                                        </div>
                                                    @endif
                                                @endforeach
											@endif
										</div>
										@endif
										
										<div class="activity-badge mt-2 d-flex align-items-center justify-content-between">
											<span class="badge bg-{{ $iconColor }}-soft text-{{ $iconColor }} border border-{{ $iconColor }}">
												{{ $actionTypes[$actionType] ?? ucfirst($activity->event) }}
											</span>
											<small class="text-muted"><i class="bi bi-calendar3 me-1"></i>{{ $activity->created_at->format('d/m/Y à H:i:s') }}</small>
										</div>
									</div>
								</div>
							@endforeach
						</div>
						
						@if($totalActivities > $activities->count())
							<div class="text-center p-4 border-top" id="load-more-container">
								<button type="button" class="btn btn-primary btn-sm rounded-pill px-4" id="load-more-activities" 
										data-offset="{{ $activities->count() }}" data-limit="10">
									<i class="bi bi-plus-circle me-1"></i>Charger plus d'activités
								</button>
							</div>
						@endif
					@else
						<div class="text-center py-5">
							<i class="bi bi-journal-x fs-1 text-muted opacity-25"></i>
							<h5 class="text-muted mt-3">Aucune activité enregistrée</h5>
                            <p class="small text-muted">Ajustez vos filtres pour voir plus de résultats.</p>
						</div>
					@endif
				</div>
			</div>
		</div>
	
		<!-- Sidebar -->
		<div class="col-md-3">
			<div class="modern-card mb-4 shadow-sm">
				<div class="card-header bg-gradient-primary"><h6 class="mb-0 text-white"><i class="bi bi-trophy me-2"></i>Top Contributeurs</h6></div>
				<div class="card-body">
					@forelse($top_users as $index => $user)
						<div class="d-flex align-items-center mb-3 p-2 rounded hover-light">
							<div class="rank-badge rank-{{ $index + 1 }} me-3 shadow-sm">{{ $index + 1 }}</div>
							<div class="flex-grow-1">
								<div class="fw-bold small">{{ $user->name }}</div>
								<div class="progress mt-1" style="height: 4px;">
                                    <div class="progress-bar bg-primary" style="width: {{ ($user->activities_count / $top_users->first()->activities_count) * 100 }}%"></div>
                                </div>
							</div>
                            <div class="ms-2 badge bg-primary-soft text-primary">{{ $user->activities_count }}</div>
						</div>
                    @empty
                        <p class="text-center text-muted small my-3">Aucune donnée</p>
					@endforelse
				</div>
			</div>
			
			<div class="modern-card shadow-sm">
				<div class="card-header bg-gradient-info"><h6 class="mb-0 text-white"><i class="bi bi-graph-up me-2"></i>Tendance (7j)</h6></div>
				<div class="card-body">
					<div style="height: 200px;">
                        <canvas id="activityChart"></canvas>
                    </div>
				</div>
			</div>
		</div>
	</div>
</x-app-layout>

<style>
.activity-item { display: flex; padding: 1.5rem; border-bottom: 1px solid #f1f4f9; transition: all 0.2s; }
.activity-item:hover { background: #fdfdfe; transform: scale(1.005); }
.activity-icon { width: 45px; height: 45px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-right: 1.25rem; font-size: 1.2rem; }
.bg-success-soft { background: #e8f5e9; }
.bg-info-soft { background: #e3f2fd; }
.bg-warning-soft { background: #fff8e1; }
.bg-danger-soft { background: #ffebee; }
.bg-primary-soft { background: #eef2ff; }
.bg-secondary-soft { background: #f5f5f5; }
.activity-content { flex: 1; min-width: 0; }
.activity-header { display: flex; justify-content: space-between; margin-bottom: 0.5rem; align-items: flex-start; }
.activity-title { margin: 0; font-size: 1rem; font-weight: 700; color: #1e293b; }
.activity-time { font-size: 0.75rem; color: #94a3b8; font-weight: 500; }
.activity-details { display: flex; flex-wrap: wrap; gap: 1rem; margin-bottom: 0.75rem; }
.detail-item { font-size: 0.8rem; color: #64748b; display: flex; align-items: center; }
.rank-badge { width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.85rem; background: #f1f5f9; color: #475569; }
.rank-1 { background: #fbbf24; color: #fff; }
.rank-2 { background: #cbd5e1; color: #fff; }
.rank-3 { background: #d97706; color: #fff; }
.hover-light:hover { background: #f8fafc; }
.activity-changes code { font-size: 0.75rem; background: #e2e8f0; padding: 2px 5px; border-radius: 4px; }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('activityChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: {!! json_encode($activities_chart->pluck('date')->map(fn($d) => \Carbon\Carbon::parse($d)->format('d/m'))) !!},
                datasets: [{
                    label: 'Actions',
                    data: {!! json_encode($activities_chart->pluck('count')) !!},
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 3,
                    pointRadius: 4,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#3b82f6',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: { 
                responsive: true, 
                maintainAspectRatio: false, 
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, grid: { borderDash: [2, 2] } }
                }
            }
        });
    }
});
</script>
