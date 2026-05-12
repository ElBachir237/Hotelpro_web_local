<x-app-layout>
    <x-slot name="bodyAttributes"> data-no-full-reload</x-slot>
    <x-slot name="header">{{ __('Tableau de bord Réception') }}</x-slot>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 reception-dashboard-compact">
        <div>
            <h4 class="mb-0 fs-5"><i class="bi bi-front me-2"></i>Tableau de bord Réception</h4>
            <p class="text-muted small mb-0">{{ auth()->user()->hotel->name }}</p>
            <p class="text-muted small mb-0" id="reception-dashboard-last-updated">Dernière mise à jour: --:--:--</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('reception.reservations.index') }}" class="btn btn-primary shadow-sm btn-sm">
                <i class="bi bi-list-ul me-1"></i>Enregistrements
            </a>
            <a href="{{ route('reception.rooms.index') }}" class="btn btn-outline-primary shadow-sm btn-sm">
                <i class="bi bi-door-open me-1"></i>État des chambres
            </a>
            <a href="{{ route('reception.guests.staying') }}" class="btn btn-outline-primary shadow-sm btn-sm">
                <i class="bi bi-person-check me-1"></i>Clients en séjour
            </a>
            <button type="button" class="btn btn-outline-secondary shadow-sm btn-sm" id="reception-dashboard-refresh-btn">
                <i class="bi bi-arrow-clockwise me-1"></i>Actualiser
            </button>
        </div>
    </div>

    <div class="py-2">
        <div class="container-fluid">
            <!-- Actions rapides -->
            <div class="row mb-3">
                <div class="col-md-6 mb-3 mb-md-0">
                    <div class="card h-100 border-0 shadow-sm border-danger border-2 reception-quick-card">
                        <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-tools text-danger me-3" style="font-size: 1.5rem;"></i>
                                <div>
                                    <h5 class="mb-1 fs-6">Signaler une panne</h5>
                                    <p class="text-muted small mb-0">Remonter rapidement un incident technique au service maintenance.</p>
                                </div>
                            </div>
                            <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#reportPanneModal">
                                <i class="bi bi-exclamation-triangle me-1"></i>Signaler
                            </button>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 border-0 shadow-sm border-info border-2 reception-quick-card">
                        <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-basket text-info me-3" style="font-size: 1.5rem;"></i>
                                <div>
                                    <h5 class="mb-1 fs-6">Service pressing</h5>
                                    <p class="text-muted small mb-0">Enregistrer et suivre les dépôts de linge des clients.</p>
                                </div>
                            </div>
                            <a href="{{ route('reception.client-linen.index') }}" class="btn btn-info text-white btn-sm">
                                <i class="bi bi-plus-circle me-1"></i>Enregistrer
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistiques rapides -->
            <div class="row g-2 mb-3 reception-dashboard-stats">
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-3">
                            <i class="bi bi-box-arrow-in-right text-primary" style="font-size: 1.5rem;"></i>
                            <h3 class="mt-1 mb-0 fs-4" id="reception-stat-arrivees">{{ $stats['arrivees_aujourd_hui'] }}</h3>
                            <p class="mb-0 text-muted small">Arrivées aujourd'hui</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-3">
                            <i class="bi bi-box-arrow-right text-warning" style="font-size: 1.5rem;"></i>
                            <h3 class="mt-1 mb-0 fs-4" id="reception-stat-departs">{{ $stats['departs_aujourd_hui'] }}</h3>
                            <p class="mb-0 text-muted small">Départs aujourd'hui</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-3">
                            <i class="bi bi-door-open text-info" style="font-size: 1.5rem;"></i>
                            <h3 class="mt-1 mb-0 fs-4"><span id="reception-stat-chambres-occupees">{{ $stats['chambres_occupees'] }}</span> / <span id="reception-stat-chambres-total">{{ $stats['chambres_total'] }}</span></h3>
                            <p class="mb-0 text-muted small">Occupation chambres</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-3">
                            <i class="bi bi-clock-history text-danger" style="font-size: 1.5rem;"></i>
                            <h3 class="mt-1 mb-0 fs-4">{{ $stats['en_attente'] }}</h3>
                            <p class="mb-0 text-muted small">En attente</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Nouvelles demandes (prioritaire) - même bloc que le rafraîchissement AJAX -->
            <div id="reception-nouvelles-demandes-container">
                @include('reception.partials.dashboard-nouvelles-demandes', ['nouvellesDemandes' => $nouvellesDemandes])
            </div>

            <!-- Arrivées du jour -->
            <div id="reception-arrivees-container">
                @include('reception.partials.dashboard-arrivees', ['arriveesAujourdhui' => $arriveesAujourdhui])
            </div>

            <!-- Départs du jour -->
            <div id="reception-departs-container">
                @include('reception.partials.dashboard-departs', ['departsAujourdhui' => $departsAujourdhui])
            </div>
            
		</div>
	</div>

	<!-- Modals dashboard : Valider / Rejeter (soumission AJAX, pas de rechargement) -->
	<div class="modal fade" id="dashboardModalConfirmValidate" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Confirmer la validation</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<p class="mb-0">Cette action est <strong>irréversible</strong>. Un email de bienvenue sera envoyé au client. Valider cet enregistrement ?</p>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
					<button type="button" class="btn btn-success" id="dashboardBtnConfirmValidateDo">Valider</button>
				</div>
			</div>
		</div>
	</div>
	<div class="modal fade" id="dashboardModalReject" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Rejeter l'enregistrement</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<p class="text-danger mb-2"><strong>Cette action est irréversible.</strong></p>
					<div class="mb-3">
						<label class="form-label">Motif du rejet (optionnel)</label>
						<textarea id="dashboardRejectReason" class="form-control" rows="2" placeholder="Raison du rejet..."></textarea>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
					<button type="button" class="btn btn-danger" id="dashboardBtnRejectDo">Rejeter définitivement</button>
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
                                    <input type="radio" name="location_type" value="room" class="btn-check" id="receptionLocRoom" checked>
                                    <div class="card border-2 p-3 location-select-card">
                                        <i class="bi bi-door-closed fs-1 mb-2 text-primary"></i>
                                        <h6 class="mb-0">Chambre</h6>
                                    </div>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="w-100 cursor-pointer">
                                    <input type="radio" name="location_type" value="area" class="btn-check" id="receptionLocArea">
                                    <div class="card border-2 p-3 location-select-card">
                                        <i class="bi bi-building fs-1 mb-2 text-success"></i>
                                        <h6 class="mb-0">Espace commun</h6>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div id="receptionDivSelectRoom" class="mb-3">
                            <label class="form-label fw-bold">Numéro de chambre</label>
                            <select name="room_id" class="form-select form-select-lg">
                                <option value="">Choisir la chambre...</option>
                                @foreach(\App\Models\Room::where('hotel_id', auth()->user()->hotel_id)->orderBy('room_number')->get() as $r)
                                    <option value="{{ $r->id }}">Chambre {{ $r->room_number }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="receptionDivSelectArea" class="mb-3" style="display:none;">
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
                                <select name="panne_type_id" id="receptionSelPanneType" class="form-select" required>
                                    <option value="">Que se passe-t-il ?</option>
                                    @foreach(\App\Models\PanneType::where('hotel_id', auth()->user()->hotel_id)->get() as $pt)
                                        <option value="{{ $pt->id }}" data-cat="{{ $pt->panne_category_id }}">{{ $pt->name }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="panne_category_id" id="receptionHidPanneCat">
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
    
    @push('scripts')
    <script>
    (function() {
        var refreshUrl = "{{ route('reception.dashboard.refresh') }}";
        var csrfToken = (document.querySelector('meta[name="csrf-token"]') && document.querySelector('meta[name="csrf-token"]').getAttribute('content')) || '{{ csrf_token() }}';
        var currentValidateUrl = null;
        var currentRejectUrl = null;

        function refreshDashboard() {
            if (!refreshUrl) return;
            fetch(refreshUrl, { method: 'GET', headers: { 'Accept': 'application/json' } })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (!data.success) return;
                    var s = data.stats;
                    if (s) {
                        var el = document.getElementById('reception-stat-arrivees'); if (el) el.textContent = s.arrivees_aujourd_hui;
                        el = document.getElementById('reception-stat-departs'); if (el) el.textContent = s.departs_aujourd_hui;
                        el = document.getElementById('reception-stat-chambres-occupees'); if (el) el.textContent = s.chambres_occupees;
                        el = document.getElementById('reception-stat-chambres-total'); if (el) el.textContent = s.chambres_total;
                    }
                    var c = document.getElementById('reception-nouvelles-demandes-container');
                    if (c && data.nouvelles_demandes_html !== undefined) c.innerHTML = data.nouvelles_demandes_html || '';
                    c = document.getElementById('reception-arrivees-container');
                    if (c && data.arrivees_html !== undefined) c.innerHTML = data.arrivees_html;
                    c = document.getElementById('reception-departs-container');
                    if (c && data.departs_html !== undefined) c.innerHTML = data.departs_html;
                    markLastUpdated();
                })
                .catch(function(err) { console.error('Reception dashboard refresh:', err); });
        }

        function markLastUpdated() {
            var lastUpdatedEl = document.getElementById('reception-dashboard-last-updated');
            if (!lastUpdatedEl) return;
            var now = new Date();
            lastUpdatedEl.textContent = 'Dernière mise à jour: ' + now.toLocaleTimeString();
        }

        function doFetch(url, body, successMessage) {
            var headers = { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' };
            if (csrfToken) body.append('_token', csrfToken);
            fetch(url, { method: 'POST', body: body, headers: headers })
                .then(function(r) { return r.json().catch(function() { return {} }); })
                .then(function(data) {
                    if (data.success) {
                        if (typeof bootstrap !== 'undefined') {
                            var m1 = bootstrap.Modal.getInstance(document.getElementById('dashboardModalConfirmValidate'));
                            var m2 = bootstrap.Modal.getInstance(document.getElementById('dashboardModalReject'));
                            if (m1) m1.hide(); if (m2) m2.hide();
                        }
                        refreshDashboard();
                    } else {
                        alert('Erreur: ' + (data.message || 'Échec'));
                    }
                })
                .catch(function() { alert('Erreur de connexion'); });
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('reception-dashboard-refresh-btn') && document.getElementById('reception-dashboard-refresh-btn').addEventListener('click', refreshDashboard);

            // Phase 2: dashboard réception sur cadence 60s via PollingManager.
            if (window.AppPolling && typeof window.AppPolling.register === 'function') {
                var hook = document.getElementById('reception-dashboard-poll-hook');
                if (!hook) {
                    hook = document.createElement('div');
                    hook.id = 'reception-dashboard-poll-hook';
                    hook.style.display = 'none';
                    hook.setAttribute('data-poll-url', refreshUrl);
                    hook.setAttribute('data-poll-format', 'json');
                    hook.setAttribute('data-poll-interval-key', 'dashboard');
                    hook.addEventListener('poll:response', function(evt) {
                        var data = evt.detail || {};
                        if (!data.success) return;
                        var s = data.stats;
                        if (s) {
                            var el = document.getElementById('reception-stat-arrivees'); if (el) el.textContent = s.arrivees_aujourd_hui;
                            el = document.getElementById('reception-stat-departs'); if (el) el.textContent = s.departs_aujourd_hui;
                            el = document.getElementById('reception-stat-chambres-occupees'); if (el) el.textContent = s.chambres_occupees;
                            el = document.getElementById('reception-stat-chambres-total'); if (el) el.textContent = s.chambres_total;
                        }
                        var c = document.getElementById('reception-nouvelles-demandes-container');
                        if (c && data.nouvelles_demandes_html !== undefined) c.innerHTML = data.nouvelles_demandes_html || '';
                        c = document.getElementById('reception-arrivees-container');
                        if (c && data.arrivees_html !== undefined) c.innerHTML = data.arrivees_html;
                        c = document.getElementById('reception-departs-container');
                        if (c && data.departs_html !== undefined) c.innerHTML = data.departs_html;
                        markLastUpdated();
                    });
                    document.body.appendChild(hook);
                }
                window.AppPolling.register(hook);
            }

            document.body.addEventListener('click', function(e) {
                var btn = e.target.closest('.dashboard-btn-validate');
                if (btn) {
                    e.preventDefault();
                    currentValidateUrl = btn.getAttribute('data-validate-url');
                    if (currentValidateUrl && typeof bootstrap !== 'undefined') {
                        new bootstrap.Modal(document.getElementById('dashboardModalConfirmValidate')).show();
                    }
                }
                btn = e.target.closest('.dashboard-btn-reject');
                if (btn) {
                    e.preventDefault();
                    currentRejectUrl = btn.getAttribute('data-reject-url');
                    var reasonEl = document.getElementById('dashboardRejectReason');
                    if (reasonEl) reasonEl.value = '';
                    if (currentRejectUrl && typeof bootstrap !== 'undefined') {
                        new bootstrap.Modal(document.getElementById('dashboardModalReject')).show();
                    }
                }
            });

            document.getElementById('dashboardBtnConfirmValidateDo') && document.getElementById('dashboardBtnConfirmValidateDo').addEventListener('click', function() {
                if (!currentValidateUrl) return;
                var fd = new FormData();
                if (csrfToken) fd.append('_token', csrfToken);
                doFetch(currentValidateUrl, fd);
                currentValidateUrl = null;
            });

            document.getElementById('dashboardBtnRejectDo') && document.getElementById('dashboardBtnRejectDo').addEventListener('click', function() {
                if (!currentRejectUrl) return;
                var fd = new FormData();
                if (csrfToken) fd.append('_token', csrfToken);
                var reasonEl = document.getElementById('dashboardRejectReason');
                if (reasonEl && reasonEl.value.trim()) fd.append('reason', reasonEl.value.trim());
                doFetch(currentRejectUrl, fd);
                currentRejectUrl = null;
            });

            const rbRoom = document.getElementById('receptionLocRoom');
            const rbArea = document.getElementById('receptionLocArea');
            const dRoom = document.getElementById('receptionDivSelectRoom');
            const dArea = document.getElementById('receptionDivSelectArea');
            const sType = document.getElementById('receptionSelPanneType');
            const hCat = document.getElementById('receptionHidPanneCat');

            function updateReceptionLoc() {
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
                rbRoom.addEventListener('change', updateReceptionLoc);
                rbArea.addEventListener('change', updateReceptionLoc);
                updateReceptionLoc();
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
        .reception-dashboard-compact p.small {
            font-size: 0.8rem;
        }
        .reception-quick-card .card-body {
            padding: 0.9rem 1rem;
        }
        .reception-dashboard-stats .card {
            border-radius: 0.7rem;
        }
        .location-select-card { border-radius: 12px; transition: all 0.2s; border-color: #dee2e6; }
        .location-select-card:hover { background-color: #f8f9fa; border-color: #adb5bd; }
        .btn-check:checked + .location-select-card { border-color: #dc3545; background-color: #fff5f5; border-width: 2px; }
        .cursor-pointer { cursor: pointer; }
    </style>
    @endpush
</x-app-layout>
