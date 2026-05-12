<x-app-layout>
	<x-slot name="bodyAttributes"> data-no-full-reload</x-slot>
	<x-slot name="header">Super Admin - Tableau de bord</x-slot>
	
	<div class="row">
		<div class="col-md-3 mb-3">
			<div class="card border-0 shadow-sm stat-card">
				<div class="card-body text-center">
					<i class="bi bi-building text-primary stat-card-icon"></i>
					<h5 class="card-title mt-1">Hôtels</h5>
					<h3 class="text-primary" id="super-stat-total-hotels">{{ $stats['total_hotels'] }}</h3>
					<a href="{{ route('super.hotels.index') }}" class="btn btn-sm btn-outline-primary mt-1">Gérer</a>
				</div>
			</div>
		</div>
		<div class="col-md-3 mb-3">
			<div class="card border-0 shadow-sm stat-card">
				<div class="card-body text-center">
					<i class="bi bi-people text-success stat-card-icon"></i>
					<h5 class="card-title mt-1">Utilisateurs</h5>
					<h3 class="text-success" id="super-stat-total-users">{{ $stats['total_users'] }}</h3>
					<a href="{{ route('super.users.index') }}" class="btn btn-sm btn-outline-success mt-1">Gérer</a>
				</div>
			</div>
		</div>
		<div class="col-md-3 mb-3">
			<div class="card border-0 shadow-sm stat-card">
				<div class="card-body text-center">
					<i class="bi bi-calendar-check text-warning stat-card-icon"></i>
					<h5 class="card-title mt-1">Enregistrements</h5>
					<h3 class="text-warning" id="super-stat-total-reservations">{{ $stats['total_reservations'] }}</h3>
					<a href="{{ route('super.activity') }}" class="btn btn-sm btn-outline-warning mt-1">Activité</a>
				</div>
			</div>
		</div>
		<div class="col-md-3 mb-3">
			<div class="card border-0 shadow-sm stat-card">
				<div class="card-body text-center">
					<i class="bi bi-graph-up text-info stat-card-icon"></i>
					<h5 class="card-title mt-1">Aujourd'hui</h5>
					<h3 class="text-info" id="super-stat-reservations-today">{{ $stats['reservations_today'] }}</h3>
					<a href="{{ route('super.reports.index') }}" class="btn btn-sm btn-outline-info mt-1">Rapports</a>
				</div>
			</div>
		</div>
	</div>

	<div class="row">
		<div class="col-md-8">
			<div class="card border-0 shadow-sm">
				<div class="card-header bg-transparent py-2 d-flex justify-content-between align-items-center">
					<h5 class="mb-0 card-title">
						<i class="bi bi-activity me-2"></i>Activité récente (24h)
					</h5>
					<span class="badge bg-primary" id="super-activities-count-badge">{{ $recentActivities->count() }}</span>
				</div>
				<div class="card-body py-2" id="super-activities-container">
					@include('super.partials.recent-activities', ['recentActivities' => $recentActivities])
				</div>
			</div>
		</div>
		<div class="col-md-4">
			<div class="card border-0 shadow-sm">
				<div class="card-header bg-transparent">
					<h5 class="mb-0">Actions rapides</h5>
				</div>
				<div class="card-body">
					<div class="d-grid gap-2">
						<a href="{{ route('super.hotels.index') }}" class="btn btn-primary">
							<i class="bi bi-building me-2"></i>Gérer les hôtels
						</a>
						<a href="{{ route('super.hotel-data.index') }}" class="btn btn-outline-danger">
							<i class="bi bi-database me-2"></i>Données des hôtels
						</a>
						<a href="{{ route('super.users.index') }}" class="btn btn-outline-primary">
							<i class="bi bi-people me-2"></i>Gérer les utilisateurs
						</a>
						<a href="{{ route('super.activity') }}" class="btn btn-outline-secondary">
							<i class="bi bi-clock-history me-2"></i>Voir l'activité
						</a>
						<a href="{{ route('super.reports.index') }}" class="btn btn-outline-info">
							<i class="bi bi-graph-up me-2"></i>Rapports
						</a>
					</div>
				</div>
			</div>
		</div>
	</div>

</x-app-layout>

<style>
/* ======================================
   STYLES POUR LES ACTIVITÉS RÉCENTES
   ====================================== */

/* Effet hover sur les items d'activité */
.list-group-item:hover {
	background-color: var(--hover-bg, #f8f9fa);
	transition: background-color 0.2s ease;
}

/* Animation de l'icône d'activité */
.activity-icon i {
	transition: transform 0.2s ease;
}

.list-group-item:hover .activity-icon i {
	transform: scale(1.1);
}

/* Style pour les badges de propriétés */
.badge.bg-light {
	border: 1px solid #dee2e6;
	font-weight: 500;
}

/* Amélioration de la lisibilité du temps écoulé */
.text-nowrap {
	white-space: nowrap;
	font-size: 0.8rem;
}

/* Séparateur visuel entre les activités */
.list-group-item:not(:last-child) {
	border-bottom: 1px solid #f0f0f0 !important;
}

/* Animation de fade-in pour les nouvelles activités */
@keyframes fadeInActivity {
	from {
		opacity: 0;
		transform: translateY(-10px);
	}
	to {
		opacity: 1;
		transform: translateY(0);
	}
}

.list-group-item {
	animation: fadeInActivity 0.3s ease-out;
}

/* Responsive : Ajustement pour petits écrans */
@media (max-width: 768px) {
	.activity-icon {
		display: none;
	}
	
	.list-group-item .d-flex {
		flex-direction: column;
	}
	
	.text-nowrap {
		white-space: normal;
		margin-top: 0.5rem;
	}
}
</style>
