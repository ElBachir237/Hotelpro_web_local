<x-app-layout>
    <x-slot name="bodyAttributes"> data-no-full-reload</x-slot>
    <x-slot name="header">Service des étages</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0"><i class="bi bi-brush me-2"></i>Tableau de bord Housekeeping</h4>
            <p class="text-muted small mb-0">{{ $hotel->name }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('housekeeping.rooms.index') }}" class="btn btn-primary shadow-sm">
                <i class="bi bi-door-open me-1"></i>Chambres à nettoyer
            </a>
            <a href="{{ route('housekeeping.client-linen.create') }}" class="btn btn-outline-primary shadow-sm">
                <i class="bi bi-basket me-1"></i>Linge client (dépôt)
            </a>
            {{-- Nouveau bouton de panne en haut --}}
            <button type="button" class="btn btn-danger shadow-sm" data-bs-toggle="modal" data-bs-target="#reportPanneModal">
                <i class="bi bi-exclamation-triangle me-1"></i>Signaler une panne
            </button>
        </div>
    </div>

    <!-- Actions rapides : Linge & Pannes -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="card h-100 border-0 shadow-sm border-primary border-2">
                <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-basket text-primary me-3" style="font-size: 2rem;"></i>
                        <div>
                            <h5 class="mb-1">Linge client (Trouvé)</h5>
                            <p class="text-muted small mb-0">Enregistrer du linge trouvé en chambre.</p>
                        </div>
                    </div>
                    <a href="{{ route('housekeeping.client-linen.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>Enregistrer
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm border-danger border-2">
                <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-tools text-danger me-3" style="font-size: 2rem;"></i>
                        <div>
                            <h5 class="mb-1">Signalement de panne</h5>
                            <p class="text-muted small mb-0">Signaler un problème technique urgent.</p>
                        </div>
                    </div>
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#reportPanneModal">
                        <i class="bi bi-exclamation-triangle me-1"></i>Signaler
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistiques -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-hourglass-split text-warning" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0" id="housekeeping-stat-pending">{{ $stats['pending'] }}</h3>
                    <p class="mb-0 text-muted">En attente</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-brush text-info" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0" id="housekeeping-stat-in-progress">{{ $stats['in_progress'] }}</h3>
                    <p class="mb-0 text-muted">En cours</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-calendar-day text-secondary" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0" id="housekeeping-stat-tasks-today">{{ $stats['total_tasks_today'] }}</h3>
                    <p class="mb-0 text-muted">Tâches aujourd'hui</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 mb-0" id="housekeeping-stat-done-today">{{ $stats['done_today'] }}</h3>
                    <p class="mb-0 text-muted">Terminées aujourd'hui</p>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <!-- Chambres en attente -->
        <div class="col-lg-6 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-hourglass-split me-2"></i>À nettoyer (<span id="housekeeping-pending-count">{{ $roomsPending->count() }}</span>)</h5>
                    <span id="housekeeping-pending-link">@if($roomsPending->count() > 0)<a href="{{ route('housekeeping.rooms.index', ['state' => 'pending']) }}" class="btn btn-sm btn-outline-primary">Voir tout</a>@endif</span>
                </div>
                <div class="card-body" id="housekeeping-rooms-pending-container">
                    @include('housekeeping.partials.rooms-pending', ['rooms' => $roomsPending->take(10)])
                </div>
            </div>
        </div>

        <!-- Chambres en cours -->
        <div class="col-lg-6 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-brush me-2"></i>En cours (<span id="housekeeping-in-progress-count">{{ $roomsInProgress->count() }}</span>)</h5>
                    <span id="housekeeping-in-progress-link">@if($roomsInProgress->count() > 0)<a href="{{ route('housekeeping.rooms.index', ['state' => 'in_progress']) }}" class="btn btn-sm btn-outline-info">Voir tout</a>@endif</span>
                </div>
                <div class="card-body" id="housekeeping-rooms-in-progress-container">
                    @include('housekeeping.partials.rooms-in-progress', ['rooms' => $roomsInProgress->take(10)])
                </div>
            </div>
        </div>
    </div>

    {{-- Modale de signalement de panne --}}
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
                                    <input type="radio" name="location_type" value="room" class="btn-check" id="locRoom" checked>
                                    <div class="card border-2 p-3 location-select-card">
                                        <i class="bi bi-door-closed fs-1 mb-2 text-primary"></i>
                                        <h6 class="mb-0">Chambre</h6>
                                    </div>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="w-100 cursor-pointer">
                                    <input type="radio" name="location_type" value="area" class="btn-check" id="locArea">
                                    <div class="card border-2 p-3 location-select-card">
                                        <i class="bi bi-building fs-1 mb-2 text-success"></i>
                                        <h6 class="mb-0">Espace commun</h6>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div id="divSelectRoom" class="mb-3">
                            <label class="form-label fw-bold">Numéro de chambre</label>
                            <select name="room_id" class="form-select form-select-lg">
                                <option value="">Choisir la chambre...</option>
                                @foreach(\App\Models\Room::where('hotel_id', auth()->user()->hotel_id)->orderBy('room_number')->get() as $r)
                                    <option value="{{ $r->id }}">Chambre {{ $r->room_number }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="divSelectArea" class="mb-3" style="display:none;">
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
                                <select name="panne_type_id" id="selPanneType" class="form-select" required>
                                    <option value="">Que se passe-t-il ?</option>
                                    @foreach(\App\Models\PanneType::where('hotel_id', auth()->user()->hotel_id)->get() as $pt)
                                        <option value="{{ $pt->id }}" data-cat="{{ $pt->panne_category_id }}">{{ $pt->name }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="panne_category_id" id="hidPanneCat">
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

    <style>
        .location-select-card { border-radius: 12px; transition: all 0.2s; border-color: #dee2e6; }
        .location-select-card:hover { background-color: #f8f9fa; border-color: #adb5bd; }
        .btn-check:checked + .location-select-card { border-color: #dc3545; background-color: #fff5f5; border-width: 2px; }
        .cursor-pointer { cursor: pointer; }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const rbRoom = document.getElementById('locRoom');
            const rbArea = document.getElementById('locArea');
            const dRoom = document.getElementById('divSelectRoom');
            const dArea = document.getElementById('divSelectArea');
            const sType = document.getElementById('selPanneType');
            const hCat = document.getElementById('hidPanneCat');

            function updateLoc() {
                if (rbRoom.checked) {
                    dRoom.style.display = 'block';
                    dArea.style.display = 'none';
                } else {
                    dRoom.style.display = 'none';
                    dArea.style.display = 'block';
                }
            }

            if (rbRoom && rbArea) {
                rbRoom.addEventListener('change', updateLoc);
                rbArea.addEventListener('change', updateLoc);
            }
            
            if (sType) {
                sType.addEventListener('change', function() {
                    const cat = this.options[this.selectedIndex].getAttribute('data-cat');
                    if (hCat) hCat.value = cat;
                });
            }
        });
    </script>

    <p class="text-muted small">
        <i class="bi bi-info-circle me-1"></i>
        Les chambres libérées par la réception (check-out) apparaissent ici en « À nettoyer ». Après avoir terminé le nettoyage, la chambre redevient disponible pour l'enregistrement.
    </p>

</x-app-layout>
