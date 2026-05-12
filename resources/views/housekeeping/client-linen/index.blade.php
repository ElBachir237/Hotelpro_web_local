<x-app-layout>
    <x-slot name="header">Linge client – Chambre</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0"><i class="bi bi-basket me-2"></i>Linge client déposé (trouvé en chambre)</h4>
            <p class="text-muted small mb-0">{{ $hotel->name }}</p>
        </div>
        <a href="{{ route('housekeeping.client-linen.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Enregistrer un dépôt
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Liste des dépôts</h5>
            <a href="{{ route('housekeeping.dashboard') }}" class="btn btn-outline-secondary btn-sm">Retour au tableau de bord</a>
        </div>
        <div class="card-body p-0">
            @if($items->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-basket empty-state-icon"></i>
                    <p class="mt-2 mb-0">Aucun linge client enregistré pour l’instant.</p>
                    <a href="{{ route('housekeeping.client-linen.create') }}" class="btn btn-primary mt-3">Enregistrer un premier dépôt</a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date dépôt</th>
                                <th>Envoyé par</th>
                                <th>Client / Chambre</th>
                                <th>Linge (types et quantités)</th>
                                <th>Statut</th>
                                <th>Remarque Buanderie</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $item)
                                <tr data-client-linen-id="{{ $item->id }}">
                                    <td>{{ $item->received_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td>
                                        @if($item->receivedByUser)
                                            <strong>{{ $item->receivedByUser->name }}</strong><br>
                                            <span class="text-muted small">{{ $item->receivedByUser->email }}</span>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($item->client_name)
                                            <strong>{{ $item->client_name }}</strong><br>
                                        @endif
                                        @if($item->room)
                                            <span class="text-muted small">Chambre {{ $item->room->room_number }}</span>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($item->lines->isEmpty())
                                            <span class="text-muted">—</span>
                                        @else
                                            @foreach($item->lines as $line)
                                                {{ $line->quantity }} {{ $line->itemType->name ?? '?' }}@if(!$loop->last), @endif
                                            @endforeach
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge
                                            @if($item->status === \App\Modules\Laundry\Models\ClientLinen::STATUS_PICKED_UP) bg-secondary
                                            @elseif($item->status === \App\Modules\Laundry\Models\ClientLinen::STATUS_READY_FOR_PICKUP) bg-success
                                            @elseif($item->status === \App\Modules\Laundry\Models\ClientLinen::STATUS_AT_LAUNDRY) bg-info
                                            @else bg-warning text-dark
                                            @endif">
                                            {{ $item->status_label }}
                                        </span>
                                    </td>
                                    <td class="small">
                                        @if($item->laundry_receive_status === 'non_conform' && $item->laundry_receive_notes)
                                            <span class="text-warning" title="{{ $item->laundry_receive_notes }}">{{ Str::limit($item->laundry_receive_notes, 60) }}</span>
                                        @elseif($item->laundry_receive_notes)
                                            <span class="text-muted">{{ Str::limit($item->laundry_receive_notes, 60) }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex justify-content-end align-items-center gap-1 flex-wrap">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-secondary js-show-client-linen-details-housekeeping"
                                                data-client-linen-id="{{ $item->id }}"
                                                title="Voir les détails du dépôt"
                                            >
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            @if($item->status === \App\Modules\Laundry\Models\ClientLinen::STATUS_READY_FOR_PICKUP)
                                                <span class="text-success small"><i class="bi bi-check-circle me-1"></i>Prêt pour retrait client</span>
                                            @elseif($item->status === \App\Modules\Laundry\Models\ClientLinen::STATUS_PICKED_UP)
                                                <span class="text-muted small">Récupéré le {{ $item->picked_up_at?->format('d/m/Y H:i') ?? '—' }}</span>
                                            @elseif($item->status === \App\Modules\Laundry\Models\ClientLinen::STATUS_AT_LAUNDRY)
                                                <span class="text-muted small">À la buanderie</span>
                                            @else
                                                <span class="text-muted small">En attente buanderie</span>
                                            @endif
                                        </div>

                                        {{-- Détails cachés pour le modal --}}
                                        <div class="d-none js-client-linen-details-housekeeping" data-client-linen-id="{{ $item->id }}">
                                            <p class="mb-1">
                                                <strong>Source :</strong> Chambre
                                            </p>
                                            <p class="mb-1">
                                                <strong>Déposé le :</strong> {{ $item->received_at?->format('d/m/Y H:i') ?? '—' }}
                                            </p>
                                            @if($item->receivedByUser)
                                                <p class="mb-1">
                                                    <strong>Envoyé par :</strong> {{ $item->receivedByUser->name }} ({{ $item->receivedByUser->email }})
                                                </p>
                                            @endif
                                            @if($item->client_name)
                                                <p class="mb-1">
                                                    <strong>Client :</strong> {{ $item->client_name }}
                                                </p>
                                            @endif
                                            @if($item->room)
                                                <p class="mb-1">
                                                    <strong>Chambre :</strong> {{ $item->room->room_number }}
                                                </p>
                                            @endif
                                            @if($item->lines->isNotEmpty())
                                                <p class="mb-1"><strong>Linge trouvé :</strong></p>
                                                <ul class="mb-1">
                                                    @foreach($item->lines as $line)
                                                        <li>{{ $line->quantity }} × {{ $line->itemType->name ?? '?' }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                            @if($item->notes)
                                                <p class="mb-1">
                                                    <strong>Notes service des étages :</strong> {{ $item->notes }}
                                                </p>
                                            @endif
                                            @if($item->laundry_receive_status || $item->laundry_receive_notes)
                                                <p class="mb-1">
                                                    <strong>Retour buanderie :</strong>
                                                    @if($item->laundry_receive_status === 'conform')
                                                        Quantité conforme
                                                    @elseif($item->laundry_receive_status === 'non_conform')
                                                        Écart constaté
                                                    @else
                                                        —
                                                    @endif
                                                </p>
                                                @if($item->laundry_receive_notes)
                                                    <p class="mb-1">
                                                        <strong>Remarque buanderie :</strong> {{ $item->laundry_receive_notes }}
                                                    </p>
                                                @endif
                                            @endif
                                            <p class="mb-0">
                                                <strong>Statut actuel :</strong> {{ $item->status_label }}
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <p class="text-muted small mt-3">
        <i class="bi bi-info-circle me-1"></i>Le linge déposé ici est récupéré par la buanderie. En cas d’écart, la buanderie peut laisser une remarque visible dans la colonne « Remarque Buanderie ».
    </p>

    <!-- Modal détails linge client (housekeeping) -->
    <div class="modal fade" id="clientLinenDetailsHousekeepingModal" tabindex="-1" aria-labelledby="clientLinenDetailsHousekeepingLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="clientLinenDetailsHousekeepingLabel">
                        <i class="bi bi-basket me-2"></i>Détails du dépôt linge client – Chambre
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div id="clientLinenDetailsHousekeepingBody" class="small"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .table tbody tr.row-highlight-housekeeping,
        .table tbody tr.row-highlight-housekeeping td {
            background-color: #fff3cd !important;
            box-shadow: inset 0 0 0 2px #ffc107;
        }
    </style>
    <script>
        (function () {
            var highlightDone = false;
            function applyHighlight() {
                if (highlightDone) return;
                var search = window.location.search || '';
                var id = new URLSearchParams(search).get('highlight');
                if (!id) return;
                id = String(id).trim();
                var row = document.querySelector('tr[data-client-linen-id=\"' + id + '\"]');
                if (!row) {
                    var rows = document.querySelectorAll('tbody tr[data-client-linen-id]');
                    for (var i = 0; i < rows.length; i++) {
                        if (String(rows[i].getAttribute('data-client-linen-id')) === id) {
                            row = rows[i];
                            break;
                        }
                    }
                }
                if (row) {
                    highlightDone = true;
                    row.classList.add('row-highlight-housekeeping');
                    row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    setTimeout(function () {
                        row.classList.remove('row-highlight-housekeeping');
                    }, 10000);
                }
            }

            function initDetailsModal() {
                var modalEl = document.getElementById('clientLinenDetailsHousekeepingModal');
                if (!modalEl) return;
                var bodyEl = document.getElementById('clientLinenDetailsHousekeepingBody');
                var modal = new bootstrap.Modal(modalEl);

                document.querySelectorAll('.js-show-client-linen-details-housekeeping').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var id = btn.getAttribute('data-client-linen-id');
                        var details = document.querySelector('.js-client-linen-details-housekeeping[data-client-linen-id=\"' + id + '\"]');
                        if (details && bodyEl) {
                            bodyEl.innerHTML = details.innerHTML;
                            modal.show();
                        }
                    });
                });
            }

            function run() {
                setTimeout(applyHighlight, 100);
                initDetailsModal();
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', run);
                window.addEventListener('load', run);
            } else {
                run();
            }
        })();
    </script>
</x-app-layout>
