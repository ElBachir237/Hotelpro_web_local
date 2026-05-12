<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <span><i class="bi bi-person-plus me-2"></i>Assignation des Nettoyages</span>
            <span class="badge bg-primary">{{ now()->format('d/m/Y') }}</span>
        </div>
    </x-slot>

    <div class="container-fluid py-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-4">
            <!-- COLONNE 1 : Chambres à assigner -->
            <div class="col-12 col-xl-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0 text-primary">
                            <i class="bi bi-hourglass-split me-2"></i>À Assigner
                        </h5>
                        <span class="badge bg-secondary">{{ $pendingRooms->count() }}</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            @forelse($pendingRooms as $room)
                                <div class="list-group-item p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Chambre {{ $room->room_number }}</h6>
                                            <small class="text-muted">{{ $room->roomType->name }} • Étage {{ $room->floor }}</small>
                                        </div>
                                        <button type="button" 
                                                class="btn btn-sm btn-primary btn-assign" 
                                                data-room-id="{{ $room->id }}"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#assignModal">
                                            Assigner
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="p-4 text-center text-muted">
                                    <i class="bi bi-check2-circle display-4 mb-2 d-block"></i>
                                    Toutes les chambres libérées sont assignées.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <!-- COLONNE 2 : Assignées & En cours -->
            <div class="col-12 col-xl-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="card-title mb-0 text-success">
                            <i class="bi bi-play-circle me-2"></i>Suivi des Nettoyages
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Chambre</th>
                                        <th>Agent assigné</th>
                                        <th>État</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Chambres EN COURS -->
                                    @foreach($inProgressRooms as $room)
                                        <tr>
                                            <td>
                                                <strong>{{ $room->room_number }}</strong><br>
                                                <small class="text-muted">{{ $room->roomType->name }}</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border">
                                                    {{ $room->current_assignment->agent->name ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info text-white">
                                                    <i class="bi bi-brush me-1"></i>En cours
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-warning" 
                                                        title="Forcer la validation (Axe 1)"
                                                        onclick="openForceModal({{ $room->id }}, '{{ $room->room_number }}')">
                                                    <i class="bi bi-shield-lock"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach

                                    <!-- Chambres ASSIGNÉES (Pas encore démarrées) -->
                                    @foreach($assignedRooms as $room)
                                        <tr>
                                            <td>
                                                <strong>{{ $room->room_number }}</strong><br>
                                                <small class="text-muted">{{ $room->roomType->name }}</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border">
                                                    {{ $room->current_assignment->agent->name ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary text-white">Assignée</span>
                                            </td>
                                            <td class="text-end">
                                                <form action="{{ route('hotel.assignations-nettoyage.unassign', $room) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Annuler l'assignation">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach

                                    @if($inProgressRooms->isEmpty() && $assignedRooms->isEmpty())
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">
                                                Aucune assignation active pour le moment.
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Charge de travail des agents -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="card-title mb-0"><i class="bi bi-people me-2"></i>Charge des Agents (Aujourd'hui)</h5>
                    </div>
                    <div class="card-body">
                        <div class="row row-cols-1 row-cols-md-3 g-3">
                            @foreach($agentsWithCharge as $agentData)
                                <div class="col">
                                    <div class="p-3 border rounded bg-light">
                                        <h6 class="mb-1">{{ $agentData->user->name }}</h6>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-muted small">Chambres assignées :</span>
                                            <span class="badge bg-primary rounded-pill">{{ $agentData->assigned_count }}</span>
                                        </div>
                                        <div class="progress mt-2" style="height: 6px;">
                                            @php 
                                                $total = $agentData->assigned_count ?: 1;
                                                $percent = ($agentData->done_count / $total) * 100;
                                            @endphp
                                            <div class="progress-bar bg-success" style="width: {{ $percent }}%"></div>
                                        </div>
                                        <div class="text-end mt-1">
                                            <small class="text-success">{{ $agentData->done_count }} terminées</small>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL D'ASSIGNATION -->
    <div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('hotel.assignations-nettoyage.assign') }}" method="POST" class="modal-content">
                @csrf
                <input type="hidden" name="room_id" id="modal_room_id">
                <div class="modal-header">
                    <h5 class="modal-title">Assigner la chambre <span id="modal_room_number" class="text-primary"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal_loading" class="text-center py-3">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2 text-muted">Chargement des données...</p>
                    </div>
                    
                    <div id="modal_content" style="display: none;">
                        <div class="mb-4 p-3 bg-light rounded border-start border-4 border-info">
                            <p class="mb-1 small text-uppercase fw-bold text-muted">Dernier client</p>
                            <p class="mb-0" id="modal_last_guest">Néant</p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Choisir un agent Housekeeping</label>
                            <div class="list-group" id="agents_list">
                                <!-- Rempli en JS -->
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary" id="btn_confirm_assign" disabled>Confirmer l'assignation</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL FORCER VALIDATION -->
    <div class="modal fade" id="forceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form id="forceForm" method="POST" class="modal-content">
                @csrf
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Déblocage Admin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Vous êtes sur le point de valider le nettoyage de la chambre <strong id="force_room_number"></strong> sans que la checklist ne soit complète.</p>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-danger">Motif du déblocage (obligatoire)</label>
                        <textarea name="force_note" class="form-control" rows="3" required placeholder="Ex: Inspection visuelle ok, urgence check-in..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning">Forcer la validation</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const assignModal = document.getElementById('assignModal');
            const forceModal = document.getElementById('forceModal');

            // --- Logique Assignation ---
            document.querySelectorAll('.btn-assign').forEach(btn => {
                btn.addEventListener('click', function() {
                    const roomId = this.getAttribute('data-room-id');
                    const roomNum = this.closest('.list-group-item').querySelector('h6').innerText.replace('Chambre ', '');
                    
                    document.getElementById('modal_room_id').value = roomId;
                    document.getElementById('modal_room_number').innerText = roomNum;
                    
                    // Reset modal
                    document.getElementById('modal_loading').style.display = 'block';
                    document.getElementById('modal_content').style.display = 'none';
                    document.getElementById('btn_confirm_assign').disabled = true;
                    document.getElementById('agents_list').innerHTML = '';

                    // Fetch data
                    const url = "{{ route('hotel.assignations-nettoyage.modal-data', ':id') }}".replace(':id', roomId);
                    fetch(url)
                        .then(response => response.json())
                        .then(data => {
                            document.getElementById('modal_loading').style.display = 'none';
                            document.getElementById('modal_content').style.display = 'block';

                            // Last guest
                            if(data.last_guest) {
                                document.getElementById('modal_last_guest').innerText = `${data.last_guest.name} (Sorti le ${data.last_guest.checked_out_at})`;
                            } else {
                                document.getElementById('modal_last_guest').innerText = 'Néant';
                            }

                            // Agents
                            if (data.agents.length === 0) {
                                document.getElementById('agents_list').innerHTML = '<div class="alert alert-warning small">Aucun agent housekeeping disponible.</div>';
                            } else {
                                data.agents.forEach(agent => {
                                    const item = document.createElement('label');
                                    item.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center cursor-pointer';
                                    item.innerHTML = `
                                        <div class="form-check w-100">
                                            <input class="form-check-input me-2 agent-radio" type="radio" name="agent_id" value="${agent.id}" id="agent_${agent.id}">
                                            <span class="form-check-label d-block" for="agent_${agent.id}">
                                                <strong>${agent.name}</strong>
                                                <span class="badge bg-primary rounded-pill float-end">${agent.assigned_count}</span>
                                            </span>
                                        </div>
                                    `;
                                    document.getElementById('agents_list').appendChild(item);
                                });

                                // Activer le bouton lors de la sélection
                                document.querySelectorAll('.agent-radio').forEach(radio => {
                                    radio.addEventListener('change', () => {
                                        document.getElementById('btn_confirm_assign').disabled = false;
                                    });
                                });
                            }
                        });
                });
            });

            // --- Logique Force Complete ---
            window.openForceModal = function(roomId, roomNumber) {
                document.getElementById('force_room_number').innerText = roomNumber;
                let actionUrl = "{{ route('hotel.assignations-nettoyage.force-complete', ':id') }}".replace(':id', roomId);
                document.getElementById('forceForm').action = actionUrl;
                const modal = new bootstrap.Modal(document.getElementById('forceModal'));
                modal.show();
            };
        });
    </script>
    <style>
        .cursor-pointer { cursor: pointer; }
        .list-group-item-action:hover { background-color: #f8f9fa; }
    </style>
    @endpush
</x-app-layout>
