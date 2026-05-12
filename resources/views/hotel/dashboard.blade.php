<x-app-layout>
	<x-slot name="bodyAttributes"> data-no-full-reload</x-slot>
	<x-slot name="header">Administration de l'hôtel</x-slot>

	<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
		<div>
			<h4 class="mb-0"><i class="bi bi-briefcase me-2"></i>Tableau de bord Admin Hôtel</h4>
			<p class="text-muted small mb-0">{{ auth()->user()->hotel->name }}</p>
            <p class="text-muted small mb-0" id="hotel-dashboard-last-updated">Dernière mise à jour: --:--:--</p>
		</div>
		<div class="d-flex gap-2 flex-wrap">
			<a href="{{ route('hotel.reservations.index') }}" class="btn btn-primary shadow-sm">
				<i class="bi bi-list-ul me-1"></i>Enregistrements
			</a>
			<a href="{{ route('hotel.rooms.index') }}" class="btn btn-outline-primary shadow-sm">
				<i class="bi bi-door-open me-1"></i>Chambres
			</a>
			<a href="{{ route('hotel.assignations-nettoyage.index') }}" class="btn btn-outline-primary shadow-sm">
				<i class="bi bi-person-plus me-1"></i>Assignations
			</a>
			<a href="{{ route('hotel.qr') }}" class="btn btn-outline-secondary shadow-sm">
				<i class="bi bi-qr-code me-1"></i>QR Code
			</a>
		</div>
	</div>

	<!-- Actions rapides -->
	<div class="row mb-4">
		<div class="col-md-6 mb-3 mb-md-0">
			<div class="card h-100 border-0 shadow-sm border-danger border-2">
				<div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
					<div class="d-flex align-items-center">
						<i class="bi bi-tools text-danger me-3" style="font-size: 2rem;"></i>
						<div>
							<h5 class="mb-1">Signaler une panne</h5>
							<p class="text-muted small mb-0">Déclarer rapidement un incident technique à traiter par la maintenance.</p>
						</div>
					</div>
					<button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#reportPanneModal">
						<i class="bi bi-exclamation-triangle me-1"></i>Signaler
					</button>
				</div>
			</div>
		</div>
		<div class="col-md-6">
			<div class="card h-100 border-0 shadow-sm border-info border-2">
				<div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
					<div class="d-flex align-items-center">
						<i class="bi bi-door-open text-info me-3" style="font-size: 2rem;"></i>
						<div>
							<h5 class="mb-1">Parc hôtelier</h5>
							<p class="text-muted small mb-0">Gérer les chambres, types et assignations de nettoyage.</p>
						</div>
					</div>
					<a href="{{ route('hotel.rooms.index') }}" class="btn btn-info text-white">
						<i class="bi bi-tools me-1"></i>Gérer
					</a>
				</div>
			</div>
		</div>
	</div>

	<div class="row g-3 mb-4">
		<div class="col-md-3">
			<div class="card border-0 shadow-sm">
				<div class="card-body text-center">
					<i class="bi bi-calendar-check text-info" style="font-size: 2rem;"></i>
					<h3 class="mt-2 mb-0" id="hotel-stat-total">{{ $stats['total'] }}</h3>
					<p class="mb-0 text-muted">Total enregistrements</p>
				</div>
			</div>
		</div>
		<div class="col-md-3">
			<div class="card border-0 shadow-sm">
				<div class="card-body text-center">
					<i class="bi bi-clock text-warning" style="font-size: 2rem;"></i>
					<h3 class="mt-2 mb-0" id="hotel-stat-pending">{{ $stats['pending'] }}</h3>
					<p class="mb-0 text-muted">En attente</p>
				</div>
			</div>
		</div>
		<div class="col-md-3">
			<div class="card border-0 shadow-sm">
				<div class="card-body text-center">
					<i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
					<h3 class="mt-2 mb-0" id="hotel-stat-validated">{{ $stats['validated'] }}</h3>
					<p class="mb-0 text-muted">Validées</p>
				</div>
			</div>
		</div>
		<div class="col-md-3">
			<div class="card border-0 shadow-sm">
				<div class="card-body text-center">
					<i class="bi bi-people text-primary" style="font-size: 2rem;"></i>
					<h3 class="mt-2 mb-0" id="hotel-stat-groups">{{ $stats['groups'] }}</h3>
					<p class="mb-0 text-muted">Groupes actifs</p>
				</div>
			</div>
		</div>
	</div>

	<div class="row">
		<div class="col-md-8 mb-4">
			<div class="card border-0 shadow-sm">
				<div class="card-header bg-transparent py-2 d-flex justify-content-between align-items-center">
					<h5 class="mb-0 card-title">Enregistrements récents</h5>
					<a href="{{ route('hotel.reservations.index') }}" class="btn btn-sm btn-outline-primary">Voir toutes</a>
				</div>
				<div class="card-body py-2" id="hotel-recent-reservations-container">
					@include('hotel.partials.recent-reservations', ['recentReservations' => $recentReservations])
				</div>
			</div>
		</div>
		<div class="col-md-4 mb-4">
			<div class="card border-0 shadow-sm">
				<div class="card-header bg-transparent py-2">
					<h5 class="mb-0 card-title">Actions rapides</h5>
				</div>
				<div class="card-body py-2">
					<div class="d-grid gap-2">
						<a href="{{ route('hotel.qr') }}" class="btn btn-primary">
							<i class="bi bi-qr-code me-2"></i>Générer QR Code
						</a>
						<a href="{{ route('hotel.reservations.index') }}" class="btn btn-outline-primary">
							<i class="bi bi-list-ul me-2"></i>Voir tous les enregistrements
						</a>
						<a href="{{ route('hotel.assignations-nettoyage.index') }}" class="btn btn-outline-primary">
							<i class="bi bi-person-plus me-2"></i>Assignation chambres à nettoyer
						</a>
						<a href="{{ route('hotel.rooms.index') }}" class="btn btn-outline-secondary">
							<i class="bi bi-door-open me-2"></i>Gérer les chambres
						</a>
					</div>
				</div>
			</div>
		</div>
	</div>

    <div class="modal fade" id="reportPanneModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <form action="{{ route('maintenance.pannes.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header bg-danger text-white border-0">
                        <h5 class="modal-title"><i class="bi bi-tools me-2"></i>Signaler un problème technique</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row mb-4 text-center">
                            <div class="col-6">
                                <label class="w-100 cursor-pointer">
                                    <input type="radio" name="location_type" value="room" class="btn-check" id="hotelLocRoom" checked>
                                    <div class="card border-2 p-3 location-select-card">
                                        <i class="bi bi-door-closed fs-1 mb-2 text-primary"></i>
                                        <h6 class="mb-0">Chambre</h6>
                                    </div>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="w-100 cursor-pointer">
                                    <input type="radio" name="location_type" value="area" class="btn-check" id="hotelLocArea">
                                    <div class="card border-2 p-3 location-select-card">
                                        <i class="bi bi-building fs-1 mb-2 text-success"></i>
                                        <h6 class="mb-0">Espace commun</h6>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div id="hotelDivSelectRoom" class="mb-3">
                            <label class="form-label fw-bold">Numéro de chambre</label>
                            <select name="room_id" class="form-select form-select-lg">
                                <option value="">Choisir la chambre...</option>
                                @foreach(\App\Models\Room::where('hotel_id', auth()->user()->hotel_id)->orderBy('room_number')->get() as $r)
                                    <option value="{{ $r->id }}">Chambre {{ $r->room_number }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="hotelDivSelectArea" class="mb-3" style="display:none;">
                            <label class="form-label fw-bold">Espace commun</label>
                            <select name="maintenance_area_id" class="form-select form-select-lg">
                                <option value="">Choisir l'espace...</option>
                                @foreach(\App\Modules\Maintenance\Models\MaintenanceArea::where('hotel_id', auth()->user()->hotel_id)->get()->groupBy('category') as $cat => $areas)
                                    <optgroup label="{{ $cat }}">
                                        @foreach($areas as $a)
                                            <option value="{{ $a->id }}">{{ $a->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-bold">Type de problème</label>
                                <select name="panne_type_id" id="hotelSelPanneType" class="form-select" required>
                                    <option value="">Que se passe-t-il ?</option>
                                    @foreach(\App\Models\PanneType::where('hotel_id', auth()->user()->hotel_id)->get() as $pt)
                                        <option value="{{ $pt->id }}" data-cat="{{ $pt->panne_category_id }}">{{ $pt->name }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="panne_category_id" id="hotelHidPanneCat">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Niveau de criticité de la panne</label>
                                <select name="criticality" class="form-select" required>
                                    <option value="important" selected>Importante</option>
                                    <option value="urgent">Urgente</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Photo de la panne</label>
                            <input type="file" name="photo" class="form-control" accept="image/*" capture="environment">
                            <div class="form-text">Photo optionnelle. Le jour et l'heure du signalement sont enregistrés automatiquement.</div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-bold">Description du problème</label>
                            <textarea name="description" rows="3" class="form-control" placeholder="Expliquez brièvement le souci..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-0">
                        <button type="button" class="btn btn-link text-muted" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-danger px-4 shadow-sm">
                            <i class="bi bi-send me-2"></i>Envoyer au service technique
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

	<script>
	(function() {
		document.addEventListener('DOMContentLoaded', function() {
			var refreshUrl = "{{ route('hotel.dashboard.refresh') }}";
			var container = document.getElementById('hotel-recent-reservations-container');
			function poll() {
				if (!refreshUrl || !container) return;
				fetch(refreshUrl, { method: 'GET', headers: { 'Accept': 'application/json' } })
					.then(function(r) { return r.json(); })
					.then(function(data) {
						if (!data.success) return;
						var s = data.stats;
						if (s) {
							var el = document.getElementById('hotel-stat-total'); if (el) el.textContent = s.total;
							el = document.getElementById('hotel-stat-pending'); if (el) el.textContent = s.pending;
							el = document.getElementById('hotel-stat-validated'); if (el) el.textContent = s.validated;
							el = document.getElementById('hotel-stat-groups'); if (el) el.textContent = s.groups;
						}
						if (container && data.recent_reservations_html !== undefined) container.innerHTML = data.recent_reservations_html;
					})
					.catch(function(err) { console.error('Hotel dashboard refresh:', err); });
			}
			// Phase 2: dashboard sur cadence 60s via PollingManager, fallback local inclus.
			function applyDashboardData(data) {
				if (!data || !data.success) return;
				var s = data.stats;
				if (s) {
					var el = document.getElementById('hotel-stat-total'); if (el) el.textContent = s.total;
					el = document.getElementById('hotel-stat-pending'); if (el) el.textContent = s.pending;
					el = document.getElementById('hotel-stat-validated'); if (el) el.textContent = s.validated;
					el = document.getElementById('hotel-stat-groups'); if (el) el.textContent = s.groups;
				}
				if (container && data.recent_reservations_html !== undefined) container.innerHTML = data.recent_reservations_html;
                markLastUpdated();
			}

            function markLastUpdated() {
                var lastUpdatedEl = document.getElementById('hotel-dashboard-last-updated');
                if (!lastUpdatedEl) return;
                var now = new Date();
                lastUpdatedEl.textContent = 'Dernière mise à jour: ' + now.toLocaleTimeString();
            }

			if (window.AppPolling && typeof window.AppPolling.register === 'function') {
				var hook = document.getElementById('hotel-dashboard-poll-hook');
				if (!hook) {
					hook = document.createElement('div');
					hook.id = 'hotel-dashboard-poll-hook';
					hook.style.display = 'none';
					hook.setAttribute('data-poll-url', refreshUrl);
					hook.setAttribute('data-poll-format', 'json');
					hook.setAttribute('data-poll-interval-key', 'dashboard');
					hook.addEventListener('poll:response', function(evt) {
						applyDashboardData(evt.detail || {});
					});
					document.body.appendChild(hook);
				}
				window.AppPolling.register(hook);
			} else {
				poll();
				setInterval(function() {
					if (!document.hidden) {
						poll();
					}
				}, 60000);
			}

            const rbRoom = document.getElementById('hotelLocRoom');
            const rbArea = document.getElementById('hotelLocArea');
            const dRoom = document.getElementById('hotelDivSelectRoom');
            const dArea = document.getElementById('hotelDivSelectArea');
            const sType = document.getElementById('hotelSelPanneType');
            const hCat = document.getElementById('hotelHidPanneCat');

            function updateHotelLoc() {
                if (!rbRoom || !rbArea || !dRoom || !dArea) return;
                if (rbRoom.checked) {
                    dRoom.style.display = 'block';
                    dArea.style.display = 'none';
                } else {
                    dRoom.style.display = 'none';
                    dArea.style.display = 'block';
                }
            }

            if (rbRoom && rbArea) {
                rbRoom.addEventListener('change', updateHotelLoc);
                rbArea.addEventListener('change', updateHotelLoc);
                updateHotelLoc();
            }

            if (sType) {
                sType.addEventListener('change', function() {
                    const cat = this.options[this.selectedIndex].getAttribute('data-cat');
                    if (hCat) hCat.value = cat;
                });
            }
		});
	})();
	</script>
    <style>
        .location-select-card { border-radius: 12px; transition: all 0.2s; border-color: #dee2e6; }
        .location-select-card:hover { background-color: #f8f9fa; border-color: #adb5bd; }
        .btn-check:checked + .location-select-card { border-color: #dc3545; background-color: #fff5f5; border-width: 2px; }
        .cursor-pointer { cursor: pointer; }
    </style>
</x-app-layout>
