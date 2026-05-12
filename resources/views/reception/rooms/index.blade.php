<x-app-layout>
    <x-slot name="bodyAttributes"> data-no-full-reload</x-slot>
    <x-slot name="header">Tableau des Chambres</x-slot>

    <div class="mb-4">
        <h4 class="mb-0"><i class="bi bi-grid-3x3-gap icon-lg me-2"></i>État des Chambres en Temps Réel</h4>
        <p class="text-muted">Cliquez sur une chambre pour consulter le détail et l'historique de ses états.</p>
        <p class="text-muted small mb-0" id="reception-rooms-last-updated">Dernière mise à jour: --:--:--</p>
    </div>

    <!-- Statistiques en temps réel -->
    <div class="row g-3 mb-4">
        <div class="col-md-2">
            <div class="stat-card">
                <i class="bi bi-key stat-icon icon-primary"></i>
                <div class="stat-value" id="stat-total">{{ $stats['total'] }}</div>
                <div class="stat-label">Total</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <i class="bi bi-check-circle stat-icon icon-success"></i>
                <div class="stat-value" id="stat-available">{{ $stats['available'] }}</div>
                <div class="stat-label">Disponibles</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <i class="bi bi-person-fill stat-icon icon-danger"></i>
                <div class="stat-value" id="stat-occupied">{{ $stats['occupied'] }}</div>
                <div class="stat-label">Occupées</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <i class="bi bi-calendar-check stat-icon icon-warning"></i>
                <div class="stat-value" id="stat-reserved">{{ $stats['reserved'] }}</div>
                <div class="stat-label">Réservées</div>
            </div>
        </div>
        <!-- <div class="col-md-2">
            <div class="stat-card">
                <i class="bi bi-brush stat-icon icon-info"></i>
                <div class="stat-value" id="stat-cleaning">{{ $stats['cleaning'] ?? 0 }}</div>
                <div class="stat-label">En nettoyage</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <i class="bi bi-tools stat-icon icon-secondary"></i>
                <div class="stat-value" id="stat-maintenance">{{ $stats['maintenance'] }}</div>
                <div class="stat-label">Maintenance</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <i class="bi bi-exclamation-triangle stat-icon text-warning"></i>
                <div class="stat-value" id="stat-issue">{{ $stats['issue'] ?? 0 }}</div>
                <div class="stat-label">Pannes signalées</div>
            </div>
        </div> -->
    </div>

    <!-- Filtres Rapides -->
    <div class="modern-card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end" id="filterForm">
                <div class="col-md-4">
                    <label class="form-label small fw-bold">
                        <i class="bi bi-door-open icon-sm me-1"></i>Type de Chambre
                    </label>
                    <select name="room_type_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Tous les types</option>
                        @foreach($roomTypes as $type)
                            <option value="{{ $type->id }}" {{ request('room_type_id') == $type->id ? 'selected' : '' }}>
                                {{ $type->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">
                        <i class="bi bi-building icon-sm me-1"></i>Étage
                    </label>
                    <select name="floor" class="form-select" onchange="this.form.submit()">
                        <option value="">Tous les étages</option>
                        @foreach($floors as $floor)
                            <option value="{{ $floor }}" {{ request('floor') == $floor ? 'selected' : '' }}>
                                {{ $floor }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">
                        <i class="bi bi-toggles icon-sm me-1"></i>Statut
                    </label>
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">Tous les statuts</option>
                        <option value="available" {{ request('status') == 'available' ? 'selected' : '' }}>Disponible</option>
                        <option value="occupied" {{ request('status') == 'occupied' ? 'selected' : '' }}>Occupée</option>
                        <option value="reserved" {{ request('status') == 'reserved' ? 'selected' : '' }}>Réservée</option>
                        <option value="cleaning" {{ request('status') == 'cleaning' ? 'selected' : '' }}>En nettoyage</option>
                        <option value="maintenance" {{ request('status') == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                        <option value="issue" {{ request('status') == 'issue' ? 'selected' : '' }}>En attente de maintenance (problème signalé)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('reception.rooms.index') }}" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-arrow-clockwise"></i> Réinitialiser
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Grille des Chambres - Vue Rapide -->
    <div class="modern-card">
        <div class="card-header">
            <i class="bi bi-grid-3x3-gap"></i> Vue en Grille
            <span class="badge bg-primary ms-2" id="rooms-count-badge">{{ $rooms->count() }} chambres</span>
        </div>
        <div class="card-body" id="rooms-grid-container">
            @include('reception.rooms.partials.grid', ['rooms' => $rooms])
        </div>
    </div>

    <!-- Légende -->
    <div class="mt-4">
        <div class="d-flex gap-3 flex-wrap justify-content-center">
            <div class="legend-item">
                <span class="legend-color bg-success"></span> Disponible
            </div>
            <div class="legend-item">
                <span class="legend-color bg-danger"></span> Occupée
            </div>
            <div class="legend-item">
                <span class="legend-color bg-warning"></span> Réservée
            </div>
            <div class="legend-item">
                <span class="legend-color bg-info"></span> En nettoyage
            </div>
            <div class="legend-item">
                <span class="legend-color bg-warning"></span> En attente de maintenance
            </div>
            <div class="legend-item">
                <span class="legend-color bg-secondary"></span> Maintenance
            </div>
        </div>
    </div>

    <!-- Modal de détails / historique de la chambre -->
    <div class="modal fade" id="roomDetailsModal" tabindex="-1" aria-labelledby="roomDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-toggles icon-lg me-2"></i>
                    Chambre <span id="modalRoomNumber"></span> — Détails des états
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-3">
                    Historique des changements d'état (occupation, nettoyage, technique) pour cette chambre.
                </p>
                <div id="roomHistoryContent">
                    <p class="text-muted mb-0">Chargement de l'historique...</p>
                </div>
            </div>
        </div>
    </div>
    </div>

    <style>
.room-card {
    background: var(--card-bg, #ffffff);
    border-radius: 12px;
    padding: 1rem;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid;
    min-height: 140px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
}

.room-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 16px rgba(0,0,0,0.15);
}

.room-available {
    border-color: #198754;
    background: linear-gradient(135deg, var(--card-bg, #ffffff) 0%, #d1f2e4 100%);
}

.room-occupied {
    border-color: #dc3545;
    background: linear-gradient(135deg, var(--card-bg, #ffffff) 0%, #f8d7da 100%);
}

.room-reserved {
    border-color: #ffc107;
    background: linear-gradient(135deg, var(--card-bg, #ffffff) 0%, #fff3cd 100%);
}

.room-cleaning {
    border-color: #0dcaf0;
    background: linear-gradient(135deg, var(--card-bg, #ffffff) 0%, #cff4fc 100%);
}

.room-issue {
    border-color: #ffc107;
    background: linear-gradient(135deg, var(--card-bg, #ffffff) 0%, #fff3cd 100%);
}

.room-maintenance {
    border-color: #6c757d;
    background: linear-gradient(135deg, var(--card-bg, #ffffff) 0%, #e9ecef 100%);
}

.room-number {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--text-primary, #2c3e50);
    margin-bottom: 0.25rem;
}

.room-type {
    font-size: 0.75rem;
    color: var(--text-secondary, #6c757d);
    margin-bottom: 0.25rem;
}

.room-floor {
    font-size: 0.7rem;
    color: var(--text-secondary, #9ca3af);
}

.room-status-badge {
    font-size: 0.7rem;
    font-weight: 600;
    margin-top: 0.5rem;
    padding: 0.25rem 0.5rem;
    border-radius: 6px;
    background: rgba(52, 120, 165, 0.8);
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.875rem;
}

.legend-color {
    width: 20px;
    height: 20px;
    border-radius: 4px;
    display: inline-block;
}

/* Animation pour le changement de statut */
@keyframes statusChange {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

.room-card.changing {
    animation: statusChange 0.5s ease-in-out;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var modalEl = document.getElementById('roomDetailsModal');
    if (!modalEl) return;
    var roomDetailsModal = new bootstrap.Modal(modalEl);
    var historyContainer = document.getElementById('roomHistoryContent');
    var modalRoomNumberEl = document.getElementById('modalRoomNumber');

    var roomsGridContainer = document.getElementById('rooms-grid-container');
    var roomsCountBadge = document.getElementById('rooms-count-badge');
    var refreshUrl = "{{ route('reception.rooms.refresh', request()->query()) }}";

    function attachRoomCardHandlers() {
        document.querySelectorAll('.room-card[data-room-id]').forEach(function(card) {
            card.addEventListener('click', function() {
                var roomId = this.getAttribute('data-room-id');
                var roomNumber = this.getAttribute('data-room-number') || roomId;
                if (!roomId) return;
                openRoomDetails(roomId, roomNumber, roomDetailsModal, historyContainer, modalRoomNumberEl);
            });
            card.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.click();
                }
            });
        });
    }

    function pollRooms() {
        if (!refreshUrl) return;
        fetch(refreshUrl, {
            method: 'GET',
            headers: {
                'Accept': 'application/json'
            }
        })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                if (!data.success) {
                    return;
                }

                if (data.stats) {
                    if (typeof data.stats.total !== 'undefined') {
                        var el = document.getElementById('stat-total');
                        if (el) el.textContent = data.stats.total;
                    }
                    if (typeof data.stats.available !== 'undefined') {
                        var el2 = document.getElementById('stat-available');
                        if (el2) el2.textContent = data.stats.available;
                    }
                    if (typeof data.stats.occupied !== 'undefined') {
                        var el3 = document.getElementById('stat-occupied');
                        if (el3) el3.textContent = data.stats.occupied;
                    }
                    if (typeof data.stats.reserved !== 'undefined') {
                        var el4 = document.getElementById('stat-reserved');
                        if (el4) el4.textContent = data.stats.reserved;
                    }
                    if (typeof data.stats.maintenance !== 'undefined') {
                        var el5 = document.getElementById('stat-maintenance');
                        if (el5) el5.textContent = data.stats.maintenance;
                    }
                    if (typeof data.stats.issue !== 'undefined') {
                        var el6 = document.getElementById('stat-issue');
                        if (el6) el6.textContent = data.stats.issue;
                    }
                }

                if (roomsGridContainer && typeof data.rooms_html === 'string') {
                    roomsGridContainer.innerHTML = data.rooms_html;
                    attachRoomCardHandlers();
                }

                if (roomsCountBadge && typeof data.rooms_count !== 'undefined') {
                    roomsCountBadge.textContent = data.rooms_count + ' chambres';
                }
                markLastUpdated();
            })
            .catch(function(err) {
                console.error('Erreur lors du rafraîchissement des chambres:', err);
            });
    }

    function markLastUpdated() {
        var lastUpdatedEl = document.getElementById('reception-rooms-last-updated');
        if (!lastUpdatedEl) return;
        var now = new Date();
        lastUpdatedEl.textContent = 'Dernière mise à jour: ' + now.toLocaleTimeString();
    }

    attachRoomCardHandlers();
    // Phase 2: utiliser le manager global (réception = 20s) avec fallback local.
    var fallbackPollTimer = null;
    function startRoomsPolling() {
        if (window.AppPolling && typeof window.AppPolling.register === 'function') {
            var hook = document.getElementById('reception-rooms-poll-hook');
            if (!hook) {
                hook = document.createElement('div');
                hook.id = 'reception-rooms-poll-hook';
                hook.style.display = 'none';
                hook.setAttribute('data-poll-url', refreshUrl);
                hook.setAttribute('data-poll-format', 'json');
                hook.setAttribute('data-poll-interval-key', 'reception');
                hook.addEventListener('poll:response', function(evt) {
                    var data = evt.detail || {};
                    if (!data.success) return;

                    if (data.stats) {
                        if (typeof data.stats.total !== 'undefined') {
                            var el = document.getElementById('stat-total');
                            if (el) el.textContent = data.stats.total;
                        }
                        if (typeof data.stats.available !== 'undefined') {
                            var el2 = document.getElementById('stat-available');
                            if (el2) el2.textContent = data.stats.available;
                        }
                        if (typeof data.stats.occupied !== 'undefined') {
                            var el3 = document.getElementById('stat-occupied');
                            if (el3) el3.textContent = data.stats.occupied;
                        }
                        if (typeof data.stats.reserved !== 'undefined') {
                            var el4 = document.getElementById('stat-reserved');
                            if (el4) el4.textContent = data.stats.reserved;
                        }
                        if (typeof data.stats.maintenance !== 'undefined') {
                            var el5 = document.getElementById('stat-maintenance');
                            if (el5) el5.textContent = data.stats.maintenance;
                        }
                        if (typeof data.stats.issue !== 'undefined') {
                            var el6 = document.getElementById('stat-issue');
                            if (el6) el6.textContent = data.stats.issue;
                        }
                    }

                    if (roomsGridContainer && typeof data.rooms_html === 'string') {
                        roomsGridContainer.innerHTML = data.rooms_html;
                        attachRoomCardHandlers();
                    }

                    if (roomsCountBadge && typeof data.rooms_count !== 'undefined') {
                        roomsCountBadge.textContent = data.rooms_count + ' chambres';
                    }
                    markLastUpdated();
                });
                document.body.appendChild(hook);
            }
            window.AppPolling.register(hook);
            return;
        }

        // Fallback legacy (20s) si AppPolling indisponible.
        pollRooms();
        fallbackPollTimer = setInterval(function() {
            if (!document.hidden) {
                pollRooms();
            }
        }, 20000);
    }
    startRoomsPolling();

    window.openRoomDetails = function(roomId, roomNumber, modalInstance, historyEl, numberEl) {
        if (!historyEl || !numberEl) return;
        numberEl.textContent = roomNumber;
        historyEl.innerHTML = '<p class="text-muted mb-0">Chargement de l\'historique...</p>';
        modalInstance.show();

        fetch('/reception/rooms/' + roomId + '/history', {
        method: 'GET',
        headers: {
            'Accept': 'application/json'
        }
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                historyEl.innerHTML = '<p class="text-danger mb-0">' + (data.message || 'Impossible de charger l\'historique.') + '</p>';
                return;
            }

            const history = data.history || [];
            if (history.length === 0) {
                historyEl.innerHTML = '<p class="text-muted mb-0">Aucun changement d\'état enregistré pour cette chambre.</p>';
                return;
            }

            var html = '<div class="list-group list-group-flush">';
            history.forEach(function(item) {
                var typeLabel = item.state_type === 'technical'
                    ? 'État technique'
                    : (item.state_type === 'cleaning' ? 'État de nettoyage' : "État d'occupation");

                var actor = item.user_name
                    ? item.user_name + (item.user_email ? ' (' + item.user_email + ')' : '')
                    : 'Système';

                var previousText = (item.previous_label != null ? item.previous_label : (item.previous_value || '—'));
                var newText = (item.new_label != null ? item.new_label : (item.new_value || '—'));
                var serviceBadge = item.service ? ' &mdash; <span class="badge bg-secondary">' + item.service + '</span>' : '';
                var notesHtml = item.notes
                    ? '<div class="small text-muted mt-1"><i class="bi bi-chat-text me-1"></i>' + item.notes + '</div>'
                    : '';

                html += ''
                    + '<div class="list-group-item">'
                    + '  <div class="d-flex justify-content-between">'
                    + '    <div>'
                    + '      <div class="small text-muted">' + typeLabel + '</div>'
                    + '      <div><strong>Ancien état:</strong> ' + previousText + '</div>'
                    + '      <div><strong>Nouvel état:</strong> ' + newText + '</div>'
                    + '      <div class="small mt-1"><strong>Modifié par:</strong> ' + actor + serviceBadge + '</div>'
                    +        notesHtml
                    + '    </div>'
                    + '    <div class="text-end small text-muted">'
                    + '      <div>' + (item.changed_at_full || '') + '</div>'
                    + '      <div>' + (item.changed_at_human || '') + '</div>'
                    + '    </div>'
                    + '  </div>'
                    + '</div>';
            });
            html += '</div>';

            historyEl.innerHTML = html;
        })
        .catch(error => {
            console.error('Error:', error);
            historyEl.innerHTML = '<p class="text-danger mb-0">Erreur lors du chargement de l\'historique.</p>';
        });
    };
});
</script>

</x-app-layout>
