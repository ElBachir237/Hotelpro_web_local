<x-app-layout>
    <x-slot name="header">Linge client</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0"><i class="bi bi-basket me-2"></i>Linge client</h4>
            <p class="text-muted small mb-0">{{ $hotel->name }}</p>
        </div>
        <a href="{{ route('laundry.dashboard') }}" class="btn btn-outline-secondary">Tableau de bord</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Onglets Réception / Chambre -->
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link {{ $source === 'reception' ? 'active' : '' }}" href="{{ route('laundry.client-linen.index', ['source' => 'reception'] + request()->only(['status', 'date_from', 'date_to'])) }}">
                <i class="bi bi-receipt me-1"></i>Réception
                @if($statsReception['pending_pickup'] > 0)
                    <span class="badge bg-warning ms-1">{{ $statsReception['pending_pickup'] }}</span>
                @endif
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $source === 'room' ? 'active' : '' }}" href="{{ route('laundry.client-linen.index', ['source' => 'room'] + request()->only(['status', 'date_from', 'date_to'])) }}">
                <i class="bi bi-door-open me-1"></i>Chambre
                @if($statsRoom['pending_pickup'] > 0)
                    <span class="badge bg-warning ms-1">{{ $statsRoom['pending_pickup'] }}</span>
                @endif
            </a>
        </li>
    </ul>

    <!-- Filtres -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <input type="hidden" name="source" value="{{ $source }}">
                <div class="col-md-3">
                    <label class="form-label">Statut</label>
                    <select name="status" class="form-select">
                        <option value="">Tous</option>
                        @foreach(\App\Modules\Laundry\Models\ClientLinen::statusLabels() as $value => $label)
                            <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Du</label>
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Au</label>
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary me-2">Filtrer</button>
                    <a href="{{ route('laundry.client-linen.index', ['source' => $source]) }}" class="btn btn-outline-secondary">Réinitialiser</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent">
            <strong>{{ $source === 'reception' ? 'Linge client – Réception' : 'Linge client – Chambre' }}</strong> ({{ $items->total() }})
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover table-striped align-middle mb-0 app-table" aria-label="Linge client">
                    <thead class="table-light">
                        <tr>
                            <th scope="col"><i class="bi bi-calendar-event me-1 text-muted"></i>Date / Envoyé par</th>
                            @if($source === 'room')
                                <th scope="col"><i class="bi bi-door-open me-1 text-muted"></i>Chambre</th>
                            @endif
                            <th scope="col"><i class="bi bi-person-lines-fill me-1 text-muted"></i>Client / Linge</th>
                            <th scope="col"><i class="bi bi-tag me-1 text-muted"></i>Statut</th>
                            <th scope="col"><i class="bi bi-card-text me-1 text-muted"></i>Notes / Remarques</th>
                            <th scope="col" class="text-end" style="width: 220px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr>
                                <td>
                                    <span>{{ $item->received_at->format('d/m/Y H:i') }}</span>
                                    <br>
                                    <small class="text-muted">
                                        {{ $item->receivedByUser->name ?? '-' }}
                                        @if(($item->receivedByUser->email ?? null))
                                            <br>{{ $item->receivedByUser->email }}
                                        @endif
                                    </small>
                                </td>
                                @if($source === 'room')
                                    <td>
                                        @if($item->room)
                                            <strong>{{ $item->room->room_number }}</strong>
                                        @else
                                            -
                                        @endif
                                    </td>
                                @endif
                                <td>
                                    @if($item->client_name)
                                        <strong>{{ $item->client_name }}</strong><br>
                                    @endif
                                    @if($item->lines->isEmpty())
                                        <span class="text-muted">—</span>
                                    @else
                                        <span class="text-muted">
                                            @foreach($item->lines as $line)
                                                {{ $line->quantity }} {{ $line->itemType->name ?? '?' }}@if(!$loop->last), @endif
                                            @endforeach
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge
                                        @if($item->status === 'pending_pickup') bg-warning text-dark
                                        @elseif($item->status === 'at_laundry') bg-info
                                        @elseif($item->status === 'ready_for_pickup') bg-primary
                                        @elseif($item->status === 'picked_up') bg-success
                                        @else bg-secondary
                                        @endif
                                    ">{{ $item->status_label }}</span>
                                    @if($item->laundry_receive_status)
                                        <br>
                                        @if($item->laundry_receive_status === 'conform')
                                            <small class="text-success">Réception buanderie : Conforme</small>
                                        @else
                                            <small class="text-warning">Réception buanderie : Écart (voir notes)</small>
                                        @endif
                                    @endif
                                </td>
                                <td class="small">
                                    @php
                                        $hasAnyNote = !empty($item->notes) || !empty($item->laundry_receive_notes);
                                    @endphp
                                    @if($item->notes)
                                        <div>
                                            <strong>Notes dépôt :</strong>
                                            {{ \Illuminate\Support\Str::limit($item->notes, 80) }}
                                        </div>
                                    @endif
                                    @if($item->laundry_receive_notes)
                                        <div>
                                            <strong>Buanderie :</strong>
                                            <span class="{{ $item->laundry_receive_status === 'non_conform' ? 'text-warning' : 'text-muted' }}">
                                                {{ \Illuminate\Support\Str::limit($item->laundry_receive_notes, 80) }}
                                            </span>
                                        </div>
                                    @endif
                                    @unless($hasAnyNote)
                                        <span class="text-muted">—</span>
                                    @endunless
                                </td>
                                <td class="text-end">
                                    {{-- Détails cachés injectés dans les modals (réception et détails) --}}
                                    <div class="d-none js-linen-details" data-client-linen-id="{{ $item->id }}" id="linen-details-{{ $item->id }}">
                                        <p class="mb-1">
                                            <strong>Source :</strong>
                                            {{ $item->source_label }}
                                        </p>
                                        <p class="mb-1">
                                            <strong>Déposé le :</strong>
                                            {{ $item->received_at->format('d/m/Y H:i') }}
                                        </p>
                                        <p class="mb-1">
                                            <strong>Envoyé par :</strong>
                                            {{ $item->receivedByUser->name ?? '-' }}
                                            @if(($item->receivedByUser->email ?? null))
                                                ({{ $item->receivedByUser->email }})
                                            @endif
                                        </p>
                                        @if($item->room)
                                            <p class="mb-1">
                                                <strong>Chambre :</strong>
                                                {{ $item->room->room_number }}
                                            </p>
                                        @endif
                                        @if($item->client_name)
                                            <p class="mb-1">
                                                <strong>Client :</strong>
                                                {{ $item->client_name }}
                                            </p>
                                        @endif
                                        @if($item->lines->isNotEmpty())
                                            <p class="mb-1"><strong>Linge envoyé :</strong></p>
                                            <ul class="mb-1">
                                                @foreach($item->lines as $line)
                                                    <li>{{ $line->quantity }} × {{ $line->itemType->name ?? '?' }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                        @if($item->notes)
                                            <p class="mb-1">
                                                <strong>Notes dépôt :</strong>
                                                {{ $item->notes }}
                                            </p>
                                        @endif
                                        @if($item->laundry_receive_status)
                                            <p class="mb-1">
                                                <strong>Réception buanderie :</strong>
                                                @if($item->laundry_receive_status === 'conform')
                                                    Quantité conforme
                                                @else
                                                    Écart constaté
                                                @endif
                                                @if($item->laundry_received_at_laundry)
                                                    — le {{ $item->laundry_received_at_laundry->format('d/m/Y H:i') }}
                                                @endif
                                            </p>
                                        @endif
                                        @if($item->laundry_receive_notes)
                                            <p class="mb-1">
                                                <strong>Remarque buanderie :</strong>
                                                {{ $item->laundry_receive_notes }}
                                            </p>
                                        @endif
                                        <p class="mb-1">
                                            <strong>Statut actuel :</strong>
                                            {{ $item->status_label }}
                                            @if($item->status === \App\Modules\Laundry\Models\ClientLinen::STATUS_PICKED_UP && $item->picked_up_at)
                                                (récupéré le {{ $item->picked_up_at->format('d/m/Y H:i') }})
                                            @endif
                                        </p>
                                    </div>
                                    <div class="d-inline-flex justify-content-end align-items-center gap-1 flex-wrap">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-warning js-report-lost-found"
                                            data-bs-toggle="tooltip"
                                            title="Signaler un objet trouvÃ© dans ce linge"
                                            data-room-id="{{ $item->room_id }}"
                                            data-room-number="{{ $item->room->room_number ?? '' }}"
                                            data-guest-name="{{ $item->client_name ?? '' }}"
                                        >
                                            <i class="bi bi-search"></i>
                                        </button>
                                        @if($item->status === \App\Modules\Laundry\Models\ClientLinen::STATUS_PICKED_UP)
                                            <span class="text-muted small" title="Récupéré par le client">
                                                <i class="bi bi-check2-circle me-1"></i>{{ $item->picked_up_at?->format('d/m/Y') }}
                                            </span>
                                        @else
                                            @php
                                                $allowedNext = $item->source === \App\Modules\Laundry\Models\ClientLinen::SOURCE_RECEPTION
                                                    ? \App\Modules\Laundry\Models\ClientLinen::allowedNextStatusesForReception($item->status)
                                                    : \App\Modules\Laundry\Models\ClientLinen::allowedNextStatusesForRoom($item->status);
                                            @endphp
                                            @if(count($allowedNext) > 0)
                                                @if(count($allowedNext) === 1)
                                                    @php $nextStatus = $allowedNext[0]; @endphp
                                                    @if($item->status === \App\Modules\Laundry\Models\ClientLinen::STATUS_PENDING_PICKUP && $nextStatus === \App\Modules\Laundry\Models\ClientLinen::STATUS_AT_LAUNDRY)
                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-primary js-open-laundry-receive-modal"
                                                            data-bs-toggle="tooltip"
                                                            title="Confirmer la réception en buanderie"
                                                            data-action="{{ route('laundry.client-linen.update-status', $item) }}"
                                                        >
                                                            <i class="bi bi-box-arrow-in-down"></i>
                                                        </button>
                                                    @else
                                                        <form action="{{ route('laundry.client-linen.update-status', $item) }}" method="POST" class="d-inline">
                                                            @csrf
                                                            <input type="hidden" name="status" value="{{ $nextStatus }}">
                                                            <button
                                                                type="submit"
                                                                class="btn btn-sm btn-primary"
                                                                data-bs-toggle="tooltip"
                                                                title="{{ \App\Modules\Laundry\Models\ClientLinen::statusLabels()[$nextStatus] }}"
                                                            >
                                                                <i class="bi bi-arrow-right-circle"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                @else
                                                    <div class="dropdown">
                                                        <button
                                                            class="btn btn-sm btn-outline-primary dropdown-toggle"
                                                            type="button"
                                                            data-bs-toggle="dropdown"
                                                            aria-expanded="false"
                                                        >
                                                            <i class="bi bi-arrow-repeat"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                            @foreach($allowedNext as $value)
                                                                <li>
                                                                    <form action="{{ route('laundry.client-linen.update-status', $item) }}" method="POST" class="d-inline">
                                                                        @csrf
                                                                        <input type="hidden" name="status" value="{{ $value }}">
                                                                        <button type="submit" class="dropdown-item">
                                                                            {{ \App\Modules\Laundry\Models\ClientLinen::statusLabels()[$value] }}
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                @endif
                                            @elseif($source === 'reception')
                                                <span class="text-muted small">
                                                    En attente retrait client (réception)
                                                </span>
                                            @elseif($source === 'room')
                                                <span class="text-muted small">
                                                    En attente retrait client (Chambre)
                                                </span>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $source === 'room' ? 5 : 4 }}">
                                    <x-super.empty-table
                                        icon="bi-basket"
                                        title="Aucun linge client"
                                        :message="'Aucun linge client ' . ($source === 'reception' ? 'déposé à la réception' : 'signalé en chambre') . ' pour le moment.'"
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($items->hasPages())
            <div class="card-footer bg-transparent">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    <!-- Modal réception buanderie (conformité / notes) -->
    <div class="modal fade" id="laundryReceiveModal" tabindex="-1" aria-labelledby="laundryReceiveModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="laundryReceiveModalLabel"><i class="bi bi-basket me-2"></i>Confirmer la réception en buanderie</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <form method="POST" id="laundryReceiveForm">
                    @csrf
                    <input type="hidden" name="status" value="at_laundry">
                    <div class="modal-body">
                        <div id="laundryReceiveDetails" class="mb-3 small"></div>
                        <p class="text-muted small mb-3">
                            Indiquez si le linge reçu est conforme à l\'envoi. En cas d\'écart (quantité différente, linge manquant, etc.), précisez une remarque détaillée.
                        </p>
                        <div class="mb-3">
                            <label class="form-label d-block">Conformité de la réception <span class="text-danger">*</span></label>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="laundry_receive_status" id="laundryReceiveConform" value="conform" checked>
                                <label class="form-check-label" for="laundryReceiveConform">Quantité conforme</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="laundry_receive_status" id="laundryReceiveNonConform" value="non_conform">
                                <label class="form-check-label" for="laundryReceiveNonConform">Écart constaté</label>
                            </div>
                        </div>
                        <div class="mb-3" id="laundryReceiveNotesGroup">
                            <label class="form-label">Notes buanderie</label>
                            <textarea name="laundry_receive_notes" id="laundryReceiveNotes" class="form-control" rows="3" placeholder="Ex : Reçu 3 draps au lieu de 4, 1 serviette manquante..."></textarea>
                            <small class="text-muted">Obligatoire si un écart est constaté. Si conforme, vous pouvez laisser vide (sera enregistré comme « Bien reçu »).</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Confirmer la réception</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal détails linge client -->
    <div class="modal fade" id="clientLinenDetailsModal" tabindex="-1" aria-labelledby="clientLinenDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="clientLinenDetailsModalLabel">
                        <i class="bi bi-basket me-2"></i>Détails du linge client
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div id="clientLinenDetailsBody" class="small"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Signaler objet trouvÃ© (Laundry context) -->
    <div class="modal fade" id="laundryLostFoundModal" tabindex="-1" aria-labelledby="laundryLostFoundModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="laundryLostFoundModalLabel"><i class="bi bi-search me-2"></i>Signaler un objet trouvÃ©</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <form id="laundryLostFoundForm" method="POST" action="{{ route('reception.lost-found.store') }}">
                    @csrf
                    <input type="hidden" name="room_id" id="lfRoomId" value="">
                    <input type="hidden" name="found_at" value="{{ now()->format('Y-m-d') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small">Chambre concernÃ©e</label>
                            <input type="text" id="lfRoomNumber" class="form-control form-control-sm" readonly disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Description de l'objet <span class="text-danger">*</span></label>
                            <textarea name="description" class="form-control form-control-sm" rows="3" required placeholder="Ex: Bracelet en argent trouvÃ© dans la poche..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Lieu trouvÃ© (Linge client)</label>
                            <input type="text" name="location" class="form-control form-control-sm" value="TrouvÃ© dans le linge client" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Nom du client</label>
                            <input type="text" name="guest_name" id="lfGuestName" class="form-control form-control-sm" placeholder="Nom du client">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Notes complÃ©mentaires</label>
                            <textarea name="notes" class="form-control form-control-sm" rows="2"></textarea>
                        </div>
                        <div id="lfFormError" class="alert alert-danger small d-none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-warning btn-sm">Signaler l'objet</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Modal Signaler objet trouvÃ©
        const lfModalEl = document.getElementById('laundryLostFoundModal');
        if (lfModalEl) {
            const lfBootstrapModal = new bootstrap.Modal(lfModalEl);
            const lfForm = document.getElementById('laundryLostFoundForm');
            const lfErrEl = document.getElementById('lfFormError');

            document.querySelectorAll('.js-report-lost-found').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.getElementById('lfRoomId').value = btn.getAttribute('data-room-id') || '';
                    document.getElementById('lfRoomNumber').value = btn.getAttribute('data-room-number') || 'Non dÃ©finie';
                    document.getElementById('lfGuestName').value = btn.getAttribute('data-guest-name') || '';
                    lfErrEl.classList.add('d-none');
                    lfForm.reset();
                    // Re-remplir aprÃ¨s reset car reset() efface tout
                    document.getElementById('lfRoomId').value = btn.getAttribute('data-room-id') || '';
                    document.getElementById('lfRoomNumber').value = btn.getAttribute('data-room-number') || 'Non dÃ©finie';
                    document.getElementById('lfGuestName').value = btn.getAttribute('data-guest-name') || '';
                    
                    lfBootstrapModal.show();
                });
            });

            lfForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const fd = new FormData(this);
                fetch(this.action, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }).then(r => r.json().then(d => ({ ok: r.ok, data: d })))
                .then(res => {
                    if (res.ok) {
                        lfBootstrapModal.hide();
                        alert('Objet trouvÃ© signalÃ© avec succÃ¨s.');
                    } else {
                        lfErrEl.textContent = res.data.message || 'Erreur.';
                        lfErrEl.classList.remove('d-none');
                    }
                }).catch(() => {
                    lfErrEl.textContent = 'Erreur rÃ©seau.';
                    lfErrEl.classList.remove('d-none');
                });
            });
        }

        // Modal rÃ©ception buanderie
        const receiveModalEl = document.getElementById('laundryReceiveModal');
        if (receiveModalEl) {
            const receiveBootstrapModal = new bootstrap.Modal(receiveModalEl);
            const form = document.getElementById('laundryReceiveForm');
            const notesField = document.getElementById('laundryReceiveNotes');
            const notesGroup = document.getElementById('laundryReceiveNotesGroup');
            const conformRadio = document.getElementById('laundryReceiveConform');
            const nonConformRadio = document.getElementById('laundryReceiveNonConform');
            const detailsBox = document.getElementById('laundryReceiveDetails');

            document.querySelectorAll('.js-open-laundry-receive-modal').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const action = btn.getAttribute('data-action');
                    if (action) {
                        form.setAttribute('action', action);
                    }
                    const tr = btn.closest('tr');
                    if (tr && detailsBox) {
                        const details = tr.querySelector('.js-linen-details');
                        detailsBox.innerHTML = details ? details.innerHTML : '';
                    }
                    conformRadio.checked = true;
                    nonConformRadio.checked = false;
                    notesField.value = '';
                    if (notesGroup) {
                        notesGroup.classList.remove('d-none');
                        notesField.removeAttribute('required');
                    }
                    receiveBootstrapModal.show();
                });
            });

            function updateNotesVisibility() {
                if (!notesGroup || !notesField) return;
                if (nonConformRadio.checked) {
                    notesGroup.classList.remove('d-none');
                    notesField.setAttribute('required', 'required');
                } else {
                    notesField.removeAttribute('required');
                    // On laisse visible pour permettre une note facultative, mais non obligatoire
                }
            }

            conformRadio.addEventListener('change', updateNotesVisibility);
            nonConformRadio.addEventListener('change', updateNotesVisibility);
            updateNotesVisibility();

            form.addEventListener('submit', function (e) {
                if (nonConformRadio.checked && notesField.value.trim() === '') {
                    e.preventDefault();
                    alert('Merci de préciser les détails de l\'écart constaté.');
                }
            });
        }

        // Modal détails linge client
        const detailsModalEl = document.getElementById('clientLinenDetailsModal');
        if (detailsModalEl) {
            const detailsModal = new bootstrap.Modal(detailsModalEl);
            const detailsBody = document.getElementById('clientLinenDetailsBody');

            document.querySelectorAll('.js-show-client-linen-details').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const id = btn.getAttribute('data-client-linen-id');
                    const details = document.querySelector('.js-linen-details[data-client-linen-id=\"' + id + '\"]');
                    if (details && detailsBody) {
                        detailsBody.innerHTML = details.innerHTML;
                        detailsModal.show();
                    }
                });
            });
        }

        // Activer les tooltips Bootstrap sur les boutons d'action
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle=\"tooltip\"]'));
        tooltipTriggerList.forEach(function (tooltipTriggerEl) {
            new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
    </script>
</x-app-layout>
