<x-app-layout>
    <x-slot name="header">Chambres à nettoyer</x-slot>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-0"><i class="bi bi-door-open me-2"></i>Chambres à nettoyer</h4>
            <p class="text-muted small mb-0">{{ $hotel->name }}</p>
        </div>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            @if($floors->isNotEmpty())
                <form method="get" action="{{ route('housekeeping.rooms.index') }}" class="d-flex gap-2 align-items-center">
                    <label class="form-label mb-0 small">Étage</label>
                    <select name="floor" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach($floors as $f)
                            <option value="{{ $f }}" {{ request('floor') == $f ? 'selected' : '' }}>{{ $f }}</option>
                        @endforeach
                    </select>
                    @if(request('state'))
                        <input type="hidden" name="state" value="{{ request('state') }}">
                    @endif
                </form>
            @endif
            <button type="button" class="btn btn-outline-primary btn-sm" id="btn-refresh-rooms" title="Rafraîchir">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
            <a href="{{ route('housekeeping.dashboard') }}" class="btn btn-outline-secondary btn-sm">Tableau de bord</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-3">
                    <i class="bi bi-hourglass-split text-warning" style="font-size: 1.5rem;"></i>
                    <h4 class="mt-1 mb-0" id="stat-pending">{{ $stats['pending'] }}</h4>
                    <p class="mb-0 text-muted small">En attente</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-3">
                    <i class="bi bi-person-check text-info" style="font-size: 1.5rem;"></i>
                    <h4 class="mt-1 mb-0" id="stat-assigned">{{ $stats['assigned'] }}</h4>
                    <p class="mb-0 text-muted small">Assignées</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-3">
                    <i class="bi bi-brush text-primary" style="font-size: 1.5rem;"></i>
                    <h4 class="mt-1 mb-0" id="stat-in-progress">{{ $stats['in_progress'] }}</h4>
                    <p class="mb-0 text-muted small">En cours</p>
                </div>
            </div>
        </div>
    </div>

    <div id="rooms-grid">
        @include('housekeeping.rooms.partials.grid')
    </div>

    <!-- Chambres prêtes (nettoyage terminé → Marquer disponible ou Signaler panne) -->
    @if($readyRooms->isNotEmpty())
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-transparent">
                <h5 class="mb-0"><i class="bi bi-check-circle text-success me-2"></i>Chambres prêtes</h5>
                <p class="text-muted small mb-0 mt-1">Nettoyage terminé. Marquez la chambre disponible ou signalez une panne.</p>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    @foreach($readyRooms as $room)
                        <div class="col-6 col-md-4 col-lg-3">
                            <div class="card border shadow-sm h-100">
                                <div class="card-body py-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <strong>{{ $room->room_number }}</strong>
                                        <span class="badge bg-success">Prête</span>
                                    </div>
                                    <p class="text-muted small mb-2">{{ $room->roomType->name ?? '–' }}</p>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <form action="{{ route('housekeeping.rooms.mark-available', $room) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">Disponible</button>
                                        </form>
                                        @if(isset($panneCategories) && $panneCategories->isNotEmpty() && isset($panneTypes) && $panneTypes->isNotEmpty())
                                            <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#reportMaintenanceModal" data-room-id="{{ $room->id }}" data-room-number="{{ $room->room_number }}">Panne</button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Fin de nettoyage (checklist + questions + valider) -->
    <div class="modal fade" id="hkFinishModal" tabindex="-1" aria-labelledby="hkFinishModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="hkFinishModalLabel">
                        <i class="bi bi-clipboard-check me-2"></i>Terminer – Chambre <span id="hkModalRoomNumber">–</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <form id="hkFinishForm" method="POST" action="">
                        @csrf
                        <input type="hidden" name="notes" id="hkNotesHidden" value="">
                        <input type="hidden" name="client_linen_flagged" id="hkLinenFlag" value="0">
                        <input type="hidden" name="client_linen_description" id="hkLinenDesc" value="">

                        <p class="small text-muted mb-2">
                            <a href="#" id="hkChecklistLink" target="_blank" class="text-primary"><i class="bi bi-list-check me-1"></i>Compléter la checklist détaillée</a> (optionnel)
                        </p>

                        <div class="card bg-light border-0 mb-3">
                            <div class="card-body py-2">
                                <h6 class="card-title small fw-bold mb-2">Checklist</h6>
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" id="hkCb1">
                                    <label class="form-check-label small" for="hkCb1">Chambre nettoyée et désinfectée</label>
                                </div>
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" id="hkCb2">
                                    <label class="form-check-label small" for="hkCb2">Lit refait (coins hôpitaux)</label>
                                </div>
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" id="hkCb3">
                                    <label class="form-check-label small" for="hkCb3">Minibar et amenities réapprovisionnés</label>
                                </div>
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" id="hkCb4">
                                    <label class="form-check-label small" for="hkCb4">Salle de bain nickel</label>
                                </div>
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" id="hkCb5">
                                    <label class="form-check-label small" for="hkCb5">Amenities remplies</label>
                                </div>
                            </div>
                        </div>

                        <div class="border border-warning rounded p-3 mb-3 bg-light">
                            <h6 class="small fw-bold mb-2"><i class="bi bi-exclamation-triangle text-warning me-1"></i>Questions importantes</h6>

                            <div class="mb-3">
                                <p class="small fw-semibold mb-1">Panne à signaler ?</p>
                                <div class="d-flex gap-2 align-items-center flex-wrap">
                                    <button type="button" class="btn btn-sm btn-danger" id="hkPanneOui">OUI → Signaler</button>
                                    <button type="button" class="btn btn-sm btn-success" id="hkPanneNon">NON</button>
                                    <span class="badge bg-success d-none" id="hkPanneBadge"><i class="bi bi-check-circle me-1"></i>Panne signalée</span>
                                </div>
                            </div>

                            <div class="mb-3">
                                <p class="small fw-semibold mb-1">Linge client oublié à envoyer à la buanderie ?</p>
                                <div class="d-flex gap-2 align-items-center flex-wrap">
                                    <button type="button" class="btn btn-sm btn-primary" id="hkLingeOui">OUI → Enregistrer</button>
                                    <button type="button" class="btn btn-sm btn-success" id="hkLingeNon">NON</button>
                                    <span class="badge bg-success d-none" id="hkLingeBadge"><i class="bi bi-check-circle me-1"></i>Linge déclaré</span>
                                </div>
                            </div>

                            <div class="mb-2">
                                <p class="small fw-semibold mb-1">Objets oubliés par le client ?</p>
                                <div class="d-flex gap-2 align-items-center flex-wrap">
                                    <button type="button" class="btn btn-sm btn-secondary" id="hkObjetsOui">OUI → Déclarer</button>
                                    <button type="button" class="btn btn-sm btn-success" id="hkObjetsNon">NON</button>
                                    <span class="badge bg-success d-none" id="hkObjetsBadge"><i class="bi bi-check-circle me-1"></i>Objet déclaré</span>
                                </div>
                                <p class="small text-muted mt-1 mb-0" id="hkObjetsHint">Module objets trouvés à venir.</p>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Notes (optionnel)</label>
                            <textarea class="form-control form-control-sm" id="hkNotesVisible" rows="2" maxlength="1000" placeholder="Informations complémentaires..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-success btn-sm" id="hkValidateBtn">
                        <i class="bi bi-check-double me-1"></i>Tout est bon – Valider
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Sous-modal : Linge client (chambre pré-remplie) -->
    <div class="modal fade" id="hkLingeModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" aria-labelledby="hkLingeModalTitle">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="hkLingeModalTitle"><i class="bi bi-basket me-2"></i>Linge client – Chambre <span id="hkLingeModalRoomNumber">–</span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <form id="hkLingeForm">
                    @csrf
                    <input type="hidden" name="room_id" id="hkLingeRoomId" value="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small">Nom du client (optionnel)</label>
                            <input type="text" name="client_name" class="form-control form-control-sm" maxlength="255" placeholder="Ex: M. Dupont">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Types de linge et quantités <span class="text-danger">*</span></label>
                            <div id="hkLingeLinesContainer" class="border rounded p-2 bg-light mb-2" style="max-height: 200px; overflow-y: auto;"></div>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="hkLingeAddLine"><i class="bi bi-plus-circle me-1"></i>Ajouter une ligne</button>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Notes (optionnel)</label>
                            <textarea name="notes" class="form-control form-control-sm" rows="2" maxlength="1000"></textarea>
                        </div>
                        <div id="hkLingeFormError" class="alert alert-danger small d-none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary btn-sm">Enregistrer et fermer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Sous-modal : Panne (chambre pré-remplie) -->
    @if(isset($panneCategories) && $panneCategories->isNotEmpty() && isset($panneTypes) && $panneTypes->isNotEmpty())
    <div class="modal fade" id="hkPanneModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" aria-labelledby="hkPanneModalTitle">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="hkPanneModalTitle"><i class="bi bi-tools me-2"></i>Signaler une panne – Chambre <span id="hkPanneModalRoomNumber">–</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <form id="hkPanneForm" method="post" action="" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-2">
                            <label class="form-label small">Catégorie <span class="text-danger">*</span></label>
                            <select name="panne_category_id" class="form-select form-select-sm" required>
                                <option value="">— Choisir —</option>
                                @foreach($panneCategories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Type de panne <span class="text-danger">*</span></label>
                            <select name="panne_type_id" class="form-select form-select-sm" required>
                                <option value="">— Choisir —</option>
                                @foreach($panneTypes as $type)
                                    <option value="{{ $type->id }}" data-category="{{ $type->panne_category_id }}">{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Niveau de criticité de la panne <span class="text-danger">*</span></label>
                            <select name="criticality" class="form-select form-select-sm" required>
                                <option value="important" selected>Importante</option>
                                <option value="urgent">Urgente</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Motif <span class="text-danger">*</span></label>
                            <input type="text" name="motif" class="form-control form-control-sm" required maxlength="500" placeholder="Description de la panne">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Photo de la panne</label>
                            <input type="file" name="photo" class="form-control form-control-sm" accept="image/*" capture="environment">
                            <div class="form-text">Photo optionnelle. Le jour et l'heure du signalement sont enregistrés automatiquement.</div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Notes (optionnel)</label>
                            <textarea name="notes" class="form-control form-control-sm" rows="2" maxlength="1000"></textarea>
                        </div>
                        <div id="hkPanneFormError" class="alert alert-danger small d-none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-warning btn-sm">Signaler et fermer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- Sous-modal : Objets oubliÃ©s (functional) -->
    <div class="modal fade" id="hkObjetsModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" aria-labelledby="hkObjetsModalTitle">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-secondary text-white">
                    <h5 class="modal-title" id="hkObjetsModalTitle"><i class="bi bi-search me-2"></i>Objets oubliÃ©s â€“ Chambre <span id="hkObjetsModalRoomNumber">â€“</span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <form id="hkObjetsForm" method="POST" action="{{ route('reception.lost-found.store') }}">
                    @csrf
                    <input type="hidden" name="room_id" id="hkObjetsRoomId" value="">
                    <input type="hidden" name="found_at" value="{{ now()->format('Y-m-d') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small">Description de l'objet <span class="text-danger">*</span></label>
                            <textarea name="description" class="form-control form-control-sm" rows="3" required placeholder="Ex: Chargeur iPhone blanc, montre Casio..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Lieu précis (optionnel)</label>
                            <input type="text" name="location" class="form-control form-control-sm" placeholder="Ex: Sous le lit, tiroir de gauche...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Nom du client (si connu)</label>
                            <input type="text" name="guest_name" class="form-control form-control-sm" placeholder="Ex: M. Dupont">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Notes complémentaires</label>
                            <textarea name="notes" class="form-control form-control-sm" rows="2"></textarea>
                        </div>
                        <div id="hkObjetsFormError" class="alert alert-danger small d-none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-secondary btn-sm">Signaler l'objet</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    (function() {
        var baseUrl = '{{ url("housekeeping/rooms") }}';
        var modal = document.getElementById('hkFinishModal');
        var form = document.getElementById('hkFinishForm');
        var roomNumberEl = document.getElementById('hkModalRoomNumber');
        var checklistLink = document.getElementById('hkChecklistLink');
        var notesHidden = document.getElementById('hkNotesHidden');
        var notesVisible = document.getElementById('hkNotesVisible');
        var linenFlag = document.getElementById('hkLinenFlag');
        var linenDesc = document.getElementById('hkLinenDesc');
        var validateBtn = document.getElementById('hkValidateBtn');
        var csrfToken = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') : '';

        function getCurrentRoomId() { return modal && modal.dataset.currentRoomId ? modal.dataset.currentRoomId : ''; }
        function getCurrentRoomNumber() { return modal && modal.dataset.currentRoomNumber ? modal.dataset.currentRoomNumber : ''; }

        function resetModal() {
            if (!form) return;
            form.action = '';
            roomNumberEl.textContent = '–';
            if (checklistLink) checklistLink.href = '#';
            if (notesVisible) notesVisible.value = '';
            if (notesHidden) notesHidden.value = '';
            if (linenFlag) linenFlag.value = '0';
            if (linenDesc) linenDesc.value = '';
            ['hkPanneBadge','hkLingeBadge','hkObjetsBadge'].forEach(function(id) {
                var el = document.getElementById(id);
                if (el) { el.classList.add('d-none'); }
            });
            [1,2,3,4,5].forEach(function(i) {
                var cb = document.getElementById('hkCb' + i);
                if (cb) cb.checked = false;
            });
        }

        if (modal) {
            modal.addEventListener('show.bs.modal', function(e) {
                var btn = e.relatedTarget;
                if (!btn) return;
                modal._triggerEl = btn;
                var roomId = btn.getAttribute('data-room-id');
                var roomNumber = btn.getAttribute('data-room-number');
                resetModal();
                modal.dataset.currentRoomId = roomId || '';
                modal.dataset.currentRoomNumber = roomNumber || '';
                if (roomId) form.action = baseUrl + '/' + roomId + '/complete-cleaning';
                if (roomNumber) roomNumberEl.textContent = roomNumber;
                if (checklistLink && roomId) checklistLink.href = baseUrl + '/' + roomId + '/checklist';
            });
            modal.addEventListener('hide.bs.modal', function() {
                setTimeout(function() {
                    var target = modal._triggerEl && modal._triggerEl.nodeName ? modal._triggerEl : document.body;
                    try {
                        if (target !== document.body) target.focus();
                        else if (document.body.tabIndex === undefined) document.body.setAttribute('tabindex', '-1');
                        if (document.body.focus) document.body.focus();
                    } catch (e) {}
                }, 0);
            });
        }

        var elLingeOui = document.getElementById('hkLingeOui');
        if (elLingeOui) {
            elLingeOui.addEventListener('click', function() {
                var roomId = getCurrentRoomId();
                var roomNumber = getCurrentRoomNumber();
                if (!roomId) return;
                var rId = document.getElementById('hkLingeRoomId');
                var rNum = document.getElementById('hkLingeModalRoomNumber');
                if (rId) rId.value = roomId;
                if (rNum) rNum.textContent = roomNumber;
                var err = document.getElementById('hkLingeFormError');
                if (err) err.classList.add('d-none');
                hkLingeResetLines();
                hkLingeAddLine();
                var lingeModalEl = document.getElementById('hkLingeModal');
                if (lingeModalEl) new bootstrap.Modal(lingeModalEl).show();
            });
        }
        var elLingeNon = document.getElementById('hkLingeNon');
        if (elLingeNon) {
            elLingeNon.addEventListener('click', function() {
                var b = document.getElementById('hkLingeBadge');
                if (b) b.classList.add('d-none');
            });
        }
        var hkLingeModalEl = document.getElementById('hkLingeModal');
        if (hkLingeModalEl) {
            hkLingeModalEl.addEventListener('hide.bs.modal', function() {
                setTimeout(function() {
                    var trigger = document.getElementById('hkLingeOui');
                    if (trigger) try { trigger.focus(); } catch (e) {}
                }, 0);
            });
        }

        @if(isset($panneCategories) && $panneCategories->isNotEmpty() && isset($panneTypes) && $panneTypes->isNotEmpty())
        var elPanneOui = document.getElementById('hkPanneOui');
        if (elPanneOui) {
            elPanneOui.addEventListener('click', function() {
                var roomId = getCurrentRoomId();
                var roomNumber = getCurrentRoomNumber();
                if (!roomId) return;
                var panneModalEl = document.getElementById('hkPanneModal');
                if (panneModalEl) {
                    panneModalEl.dataset.reportUrl = baseUrl + '/' + roomId + '/report-maintenance';
                }
                var f = document.getElementById('hkPanneForm');
                var rNum = document.getElementById('hkPanneModalRoomNumber');
                if (f) f.action = baseUrl + '/' + roomId + '/report-maintenance';
                if (rNum) rNum.textContent = roomNumber;
                var err = document.getElementById('hkPanneFormError');
                if (err) { err.classList.add('d-none'); err.textContent = ''; }
                if (panneModalEl) new bootstrap.Modal(panneModalEl).show();
            });
        }
        var elPanneNon = document.getElementById('hkPanneNon');
        if (elPanneNon) {
            elPanneNon.addEventListener('click', function() {
                var b = document.getElementById('hkPanneBadge');
                if (b) b.classList.add('d-none');
            });
        }
        @endif

        var elObjetsOui = document.getElementById('hkObjetsOui');
        if (elObjetsOui) {
            elObjetsOui.addEventListener('click', function() {
                var roomId = getCurrentRoomId();
                var roomNumber = getCurrentRoomNumber();
                if (!roomId) return;
                var rId = document.getElementById('hkObjetsRoomId');
                var rNum = document.getElementById('hkObjetsModalRoomNumber');
                if (rId) rId.value = roomId;
                if (rNum) rNum.textContent = roomNumber;
                var err = document.getElementById('hkObjetsFormError');
                if (err) { err.classList.add('d-none'); err.textContent = ''; }
                var objModalEl = document.getElementById('hkObjetsModal');
                if (objModalEl) new bootstrap.Modal(objModalEl).show();
            });
        }
        var elObjetsNon = document.getElementById('hkObjetsNon');
        if (elObjetsNon) {
            elObjetsNon.addEventListener('click', function() {
                var b = document.getElementById('hkObjetsBadge');
                if (b) b.classList.add('d-none');
            });
        }
        var hkObjetsFormEl = document.getElementById('hkObjetsForm');
        if (hkObjetsFormEl) {
            hkObjetsFormEl.addEventListener('submit', function(e) {
                e.preventDefault();
                var form = this;
                var fd = new FormData(form);
                var errEl = document.getElementById('hkObjetsFormError');
                fetch(form.action, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }).then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); })
                .then(function(res) {
                    if (res.ok) {
                        var objM = document.getElementById('hkObjetsModal');
                        if (objM && bootstrap.Modal.getInstance(objM)) bootstrap.Modal.getInstance(objM).hide();
                        var badge = document.getElementById('hkObjetsBadge');
                        if (badge) badge.classList.remove('d-none');
                        if (errEl) errEl.classList.add('d-none');
                    } else {
                        if (errEl) { errEl.textContent = res.data.message || 'Erreur lors de l\'enregistrement.'; errEl.classList.remove('d-none'); }
                    }
                }).catch(function() {
                    if (errEl) { errEl.textContent = 'Erreur réseau.'; errEl.classList.remove('d-none'); }
                });
            });
        }

        var itemTypes = @json(isset($itemTypes) ? $itemTypes->map(fn($t) => ['id' => $t->id, 'name' => $t->name, 'code' => $t->code])->values() : []);
        var hkLingeLineIndex = 0;
        function hkLingeResetLines() {
            var c = document.getElementById('hkLingeLinesContainer');
            if (!c) return;
            c.innerHTML = '';
            hkLingeLineIndex = 0;
        }
        function hkLingeAddLine() {
            var c = document.getElementById('hkLingeLinesContainer');
            if (!c) return;
            var idx = hkLingeLineIndex++;
            var opts = '<option value="">— Choisir —</option>';
            itemTypes.forEach(function(t) {
                opts += '<option value="' + t.id + '">' + (t.name || '') + (t.code ? ' (' + t.code + ')' : '') + '</option>';
            });
            var row = document.createElement('div');
            row.className = 'd-flex align-items-center gap-2 mb-2';
            row.innerHTML = '<select name="lines[' + idx + '][laundry_item_type_id]" class="form-select form-select-sm flex-grow-1" required>' + opts + '</select>' +
                '<input type="number" name="lines[' + idx + '][quantity]" class="form-control form-control-sm" style="width:70px" value="1" min="1" required>' +
                '<button type="button" class="btn btn-sm btn-outline-danger hk-linge-remove-line"><i class="bi bi-x"></i></button>';
            c.appendChild(row);
            row.querySelector('.hk-linge-remove-line').addEventListener('click', function() { row.remove(); });
        }
        document.getElementById('hkLingeAddLine').addEventListener('click', hkLingeAddLine);

        document.getElementById('hkLingeForm').addEventListener('submit', function(e) {
            e.preventDefault();
            var fd = new FormData(this);
            fd.append('_token', csrfToken);
            var errEl = document.getElementById('hkLingeFormError');
            fetch('{{ route("housekeeping.client-linen.store") }}', {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); })
            .then(function(res) {
                if (res.ok && res.data.success) {
                    var lingeM = document.getElementById('hkLingeModal');
                    if (lingeM && bootstrap.Modal.getInstance(lingeM)) bootstrap.Modal.getInstance(lingeM).hide();
                    var badge = document.getElementById('hkLingeBadge');
                    if (badge) badge.classList.remove('d-none');
                    if (errEl) errEl.classList.add('d-none');
                } else {
                    if (errEl) { errEl.textContent = res.data.message || 'Erreur lors de l\'enregistrement.'; errEl.classList.remove('d-none'); }
                }
            }).catch(function() {
                if (errEl) { errEl.textContent = 'Erreur réseau.'; errEl.classList.remove('d-none'); }
            });
        });

        @if(isset($panneCategories) && $panneCategories->isNotEmpty() && isset($panneTypes) && $panneTypes->isNotEmpty())
        var hkPanneFormEl = document.getElementById('hkPanneForm');
        if (hkPanneFormEl) {
            hkPanneFormEl.addEventListener('submit', function(e) {
                e.preventDefault();
                var form = this;
                var panneModal = document.getElementById('hkPanneModal');
                var url = (panneModal && panneModal.dataset.reportUrl) ? panneModal.dataset.reportUrl : form.action;
                if (!url || url.indexOf('report-maintenance') === -1) {
                    var errEl = document.getElementById('hkPanneFormError');
                    if (errEl) { errEl.textContent = 'Chambre non définie. Fermez et rouvrez le formulaire depuis « OUI → Signaler ».'; errEl.classList.remove('d-none'); }
                    return;
                }
                var fd = new FormData(form);
                if (!fd.get('_token') && csrfToken) fd.append('_token', csrfToken);
                var errEl = document.getElementById('hkPanneFormError');
                var submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) { submitBtn.disabled = true; }
                fetch(url, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken || '' }
                }).then(function(r) {
                    var ct = r.headers.get('content-type');
                    if (ct && ct.indexOf('application/json') !== -1) {
                        return r.json().then(function(d) { return { ok: r.ok, status: r.status, data: d }; });
                    }
                    return { ok: false, status: r.status, data: { message: r.status === 419 ? 'Session expirée. Rechargez la page.' : 'Réponse serveur invalide.' } };
                }).then(function(res) {
                    if (res.ok && res.data && res.data.success) {
                        var panneM = document.getElementById('hkPanneModal');
                        if (panneM && bootstrap.Modal.getInstance(panneM)) bootstrap.Modal.getInstance(panneM).hide();
                        var badge = document.getElementById('hkPanneBadge');
                        if (badge) badge.classList.remove('d-none');
                        if (errEl) errEl.classList.add('d-none');
                        form.reset();
                    } else {
                        var msg = (res.data && res.data.message) ? res.data.message : 'Erreur.';
                        if (res.data && res.data.errors) {
                            var first = Object.keys(res.data.errors)[0];
                            if (first) msg = res.data.errors[first][0] || msg;
                        }
                        if (errEl) { errEl.textContent = msg; errEl.classList.remove('d-none'); }
                    }
                    if (submitBtn) submitBtn.disabled = false;
                }).catch(function() {
                    if (errEl) { errEl.textContent = 'Erreur réseau ou serveur. Vérifiez votre connexion.'; errEl.classList.remove('d-none'); }
                    if (submitBtn) submitBtn.disabled = false;
                });
            });
        }
        var hkPanneModalEl = document.getElementById('hkPanneModal');
        if (hkPanneModalEl) {
            hkPanneModalEl.addEventListener('hide.bs.modal', function() {
                setTimeout(function() {
                    var trigger = document.getElementById('hkPanneOui');
                    if (trigger) try { trigger.focus(); } catch (e) {}
                }, 0);
            });
        }
        @endif

        if (validateBtn && form) {
            validateBtn.addEventListener('click', function() {
                if (notesVisible) notesHidden.value = notesVisible.value;
                linenFlag.value = '0';
                linenDesc.value = '';
                if (!confirm('Confirmer la fin de nettoyage pour cette chambre ?')) return;
                form.submit();
            });
        }
    })();
    </script>

    @if(isset($panneCategories) && $panneCategories->isNotEmpty() && isset($panneTypes) && $panneTypes->isNotEmpty())
        <!-- Modal Signaler panne (chambre prête) -->
        <div class="modal fade" id="reportMaintenanceModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="" method="POST" id="reportMaintenanceForm" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">Signaler une panne – Chambre <span id="report-room-number"></span></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Catégorie <span class="text-danger">*</span></label>
                                <select name="panne_category_id" class="form-select" required>
                                    <option value="">— Choisir —</option>
                                    @foreach($panneCategories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Type de panne <span class="text-danger">*</span></label>
                                <select name="panne_type_id" class="form-select" required>
                                    <option value="">— Choisir —</option>
                                    @foreach($panneTypes as $type)
                                        <option value="{{ $type->id }}" data-category="{{ $type->panne_category_id }}">{{ $type->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Niveau de criticité de la panne <span class="text-danger">*</span></label>
                                <select name="criticality" class="form-select" required>
                                    <option value="important" selected>Importante</option>
                                    <option value="urgent">Urgente</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Motif <span class="text-danger">*</span></label>
                                <input type="text" name="motif" class="form-control" required maxlength="500" placeholder="Description de la panne">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Photo de la panne</label>
                                <input type="file" name="photo" class="form-control" accept="image/*" capture="environment">
                                <div class="form-text">Photo optionnelle. Le jour et l'heure du signalement sont enregistrés automatiquement.</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Notes (optionnel)</label>
                                <textarea name="notes" class="form-control" rows="2" maxlength="1000"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-warning">Signaler la panne</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>
        document.getElementById('reportMaintenanceModal').addEventListener('show.bs.modal', function(e) {
            var btn = e.relatedTarget;
            var roomId = btn.getAttribute('data-room-id');
            var roomNumber = btn.getAttribute('data-room-number');
            var form = document.getElementById('reportMaintenanceForm');
            form.action = '{{ url("housekeeping/rooms") }}/' + roomId + '/report-maintenance';
            document.getElementById('report-room-number').textContent = roomNumber;
        });
        </script>
    @endif

    <script>
    (function() {
        var btn = document.getElementById('btn-refresh-rooms');
        if (btn) {
            btn.addEventListener('click', function() {
                var xhr = new XMLHttpRequest();
                xhr.open('GET', '{{ route("housekeeping.rooms.refresh") }}' + (window.location.search ? '&' + window.location.search.slice(1) : ''), true);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            var data = JSON.parse(xhr.responseText);
                            if (data.success && data.rooms_html) {
                                document.getElementById('rooms-grid').innerHTML = data.rooms_html;
                            }
                            if (data.stats) {
                                var el = document.getElementById('stat-pending'); if (el) el.textContent = data.stats.pending;
                                el = document.getElementById('stat-assigned'); if (el) el.textContent = data.stats.assigned;
                                el = document.getElementById('stat-in-progress'); if (el) el.textContent = data.stats.in_progress;
                            }
                        } catch (e) {}
                    }
                };
                xhr.send();
            });
        }
    })();
    </script>
</x-app-layout>
