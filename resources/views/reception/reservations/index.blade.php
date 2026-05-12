<x-app-layout>
	<x-slot name="header">Enregistrements - {{ $hotel->name }}</x-slot>
	
	<!-- Les notifications sont maintenant gérées globalement dans le layout -->

	<!-- Filtres et statistiques -->
	<div class="row mb-4">
		<div class="col-md-2">
			<div class="card border-0 shadow-sm text-center">
				<div class="card-body">
					<i class="bi bi-clock text-warning" style="font-size: 2rem;"></i>
					<h4 class="mt-2">{{ $stats['pending'] }}</h4>
					<p class="text-muted mb-0">En attente</p>
					<a href="{{ route('reception.reservations.index', ['status' => 'pending']) }}" class="btn btn-sm btn-outline-warning mt-2">Filtrer</a>
				</div>
			</div>
		</div>
		<div class="col-md-2">
			<div class="card border-0 shadow-sm text-center">
				<div class="card-body">
					<i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
					<h4 class="mt-2">{{ $stats['validated'] }}</h4>
					<p class="text-muted mb-0">Validées</p>
					<a href="{{ route('reception.reservations.index', ['status' => 'validated']) }}" class="btn btn-sm btn-outline-success mt-2">Filtrer</a>
				</div>
			</div>
		</div>
		<div class="col-md-2">
			<div class="card border-0 shadow-sm text-center">
				<div class="card-body">
					<i class="bi bi-door-open text-info" style="font-size: 2rem;"></i>
					<h4 class="mt-2">{{ $stats['checked_in'] }}</h4>
					<p class="text-muted mb-0">En séjour</p>
					<a href="{{ route('reception.reservations.index', ['status' => 'checked_in']) }}" class="btn btn-sm btn-outline-info mt-2">Filtrer</a>
				</div>
			</div>
		</div>
		<div class="col-md-2">
			<div class="card border-0 shadow-sm text-center">
				<div class="card-body">
					<i class="bi bi-door-closed text-secondary" style="font-size: 2rem;"></i>
					<h4 class="mt-2">{{ $stats['checked_out'] }}</h4>
					<p class="text-muted mb-0">Parti</p>
					<a href="{{ route('reception.reservations.index', ['status' => 'checked_out']) }}" class="btn btn-sm btn-outline-secondary mt-2">Filtrer</a>
				</div>
			</div>
		</div>
		<div class="col-md-2">
			<div class="card border-0 shadow-sm text-center">
				<div class="card-body">
					<i class="bi bi-x-circle text-danger" style="font-size: 2rem;"></i>
					<h4 class="mt-2">{{ $stats['rejected'] }}</h4>
					<p class="text-muted mb-0">Rejetées</p>
					<a href="{{ route('reception.reservations.index', ['status' => 'rejected']) }}" class="btn btn-sm btn-outline-danger mt-2">Filtrer</a>
				</div>
			</div>
		</div>
		<div class="col-md-2">
			<div class="card border-0 shadow-sm text-center">
				<div class="card-body">
					<i class="bi bi-calendar-check text-info" style="font-size: 2rem;"></i>
					<h4 class="mt-2">{{ $stats['total'] }}</h4>
					<p class="text-muted mb-0">Total</p>
					<a href="{{ route('reception.reservations.index') }}" class="btn btn-sm btn-outline-info mt-2">Toutes</a>
				</div>
			</div>
		</div>
	</div>

	<div class="card border-0 shadow-sm">
		<div class="card-header bg-transparent">
			<h5 class="mb-0">Liste des enregistrements</h5>
		</div>
		<div class="card-body">
			<form method="GET" action="{{ route('reception.reservations.index') }}" class="row g-2 mb-3">
				<div class="col-md-4">
					<input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Nom, téléphone, email, numéro">
				</div>
				<div class="col-md-2">
					<select name="status" class="form-select">
						<option value="">Tous statuts</option>
						@foreach(['pending' => 'En attente', 'validated' => 'Validée', 'checked_in' => 'En séjour', 'checked_out' => 'Parti', 'rejected' => 'Rejetée'] as $value => $label)
							<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
						@endforeach
					</select>
				</div>
				<div class="col-md-2">
					<input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
				</div>
				<div class="col-md-2">
					<input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
				</div>
				<div class="col-md-2 d-flex gap-2">
					<button class="btn btn-primary w-100" type="submit">Rechercher</button>
					<a href="{{ route('reception.reservations.index') }}" class="btn btn-outline-secondary">Reset</a>
				</div>
				<div class="col-12">
					<div class="form-check">
						<input class="form-check-input" type="checkbox" value="1" id="include_archived_reception" name="include_archived" @checked(request()->boolean('include_archived'))>
						<label class="form-check-label small text-muted" for="include_archived_reception">
							Inclure l'historique (sinon la liste affiche les 24 dernières heures)
						</label>
					</div>
				</div>
			</form>

			@if($reservations->count() > 0)
				<div class="table-responsive">
					<table id="receptionReservationsTable" class="table table-sm table-hover table-striped align-middle mb-0 app-table" aria-label="Liste des enregistrements">
						<thead class="table-light">
							<tr>
								<th scope="col" class="text-black"><i class="bi bi-calendar-event me-1 text-muted"></i>Date</th>
								<th scope="col" class="text-black"><i class="bi bi-person me-1 text-muted"></i>Client</th>
								<th scope="col" class="text-black d-none d-lg-table-cell"><i class="bi bi-envelope me-1 text-muted"></i>Email</th>
								<th scope="col" class="text-black d-none d-md-table-cell"><i class="bi bi-telephone me-1 text-muted"></i>Téléphone</th>
								<th scope="col" class="text-black table-cell-state"><i class="bi bi-tag me-1 text-muted"></i>Statut</th>
								<th scope="col" class="text-black text-end table-actions-cell" style="width: 120px;"><i class="bi bi-gear me-1 text-muted"></i>Actions</th>
							</tr>
						</thead>
						<tbody>
							@foreach($reservations as $reservation)
								<tr class="text-black">
									<td class="text-black">{{ $reservation->created_at->format('d/m/Y H:i') }}</td>
									<td class="text-black">{{ $reservation->data['nom'] ?? 'N/A' }}</td>
									<td class="text-black d-none d-lg-table-cell">{{ $reservation->data['email'] ?? 'N/A' }}</td>
									<td class="text-black d-none d-md-table-cell">{{ $reservation->data['telephone'] ?? 'N/A' }}</td>
									<td class="text-black table-cell-state">
										@if($reservation->status === 'validated')
											<span class="badge bg-success text-black">Validée</span>
										@elseif($reservation->status === 'checked_in')
											<span class="badge bg-info text-black">En séjour</span>
										@elseif($reservation->status === 'checked_out')
											<span class="badge bg-secondary text-black">Parti</span>
										@elseif($reservation->status === 'rejected')
											<span class="badge bg-danger text-black">Rejetée</span>
										@else
											<span class="badge bg-warning text-black">En attente</span>
											@if(!$reservation->can_validate)
												<i class="bi bi-exclamation-triangle-fill text-danger ms-1" title="Infos manquantes : {{ implode(', ', app(\App\Services\ReservationStatusService::class)->getMissingPersonalKeys($reservation)) }}" data-bs-toggle="tooltip"></i>
											@else
												<i class="bi bi-check-all text-success ms-1" title="Prêt pour validation" data-bs-toggle="tooltip"></i>
											@endif
										@endif
									</td>
									<td class="text-end table-actions-cell">
										<div class="d-flex justify-content-end align-items-center gap-2">
											@if($reservation->status === 'pending' && $reservation->can_validate)
												<button type="button" class="btn btn-sm btn-success reception-modal-validate" 
													data-validate-url="{{ route('reception.reservations.validate', $reservation->id) }}"
													data-csrf="{{ csrf_token() }}" title="Valider immédiatement">
													<i class="bi bi-check-lg"></i> Valider
												</button>
											@elseif($reservation->status === 'validated')
												@if($reservation->room_id)
													<button type="button" class="btn btn-sm btn-info text-black reception-modal-checkin" 
														data-checkin-url="{{ route('reception.reservations.check-in', $reservation->id) }}"
														data-room-number="{{ $reservation->room->room_number ?? 'N/A' }}"
														data-csrf="{{ csrf_token() }}" title="Effectuer le check-in">
														<i class="bi bi-box-arrow-in-right"></i> Check-in
													</button>
												@else
													<a href="{{ route('reception.reservations.assign-room', $reservation->id) }}" class="btn btn-sm btn-outline-primary" title="Assigner une chambre">
														<i class="bi bi-door-open"></i> Chambre
													</a>
												@endif
											@endif
											<div class="dropdown">
												<button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown" aria-label="Menu actions" title="Menu actions">
													<i class="bi bi-three-dots"></i>
												</button>
												<ul class="dropdown-menu">
													<li><a class="dropdown-item" href="{{ route('reception.reservations.show', $reservation->id) }}">Voir détails</a></li>
													@if($reservation->status === 'pending')
														@if($reservation->can_validate)
															<li>
																<button type="button" class="dropdown-item text-success reception-modal-validate" style="border: none; background: none; width: 100%; text-align: left; cursor: pointer;"
																	data-validate-url="{{ route('reception.reservations.validate', $reservation->id) }}"
																	data-csrf="{{ csrf_token() }}">
																	Valider
																</button>
															</li>
														@else
															<li><a class="dropdown-item text-warning" href="{{ route('reception.reservations.edit', $reservation->id) }}">Compléter les infos (obligatoire pour valider)</a></li>
														@endif
														<li>
															<button type="button" class="dropdown-item text-danger reception-modal-reject" style="border: none; background: none; width: 100%; text-align: left; cursor: pointer;"
																data-reject-url="{{ route('reception.reservations.reject', $reservation->id) }}"
																data-csrf="{{ csrf_token() }}">
																Rejeter
															</button>
														</li>
													@elseif($reservation->status === 'validated')
														@if($reservation->room_id)
															<li>
																<button type="button" class="dropdown-item text-info reception-modal-checkin" style="border: none; background: none; width: 100%; text-align: left; cursor: pointer;"
																	data-checkin-url="{{ route('reception.reservations.check-in', $reservation->id) }}"
																	data-room-number="{{ $reservation->room->room_number ?? 'N/A' }}"
																	data-csrf="{{ csrf_token() }}">
																	Effectuer le check-in
																</button>
															</li>
														@else
															<li><a class="dropdown-item text-primary" href="{{ route('reception.reservations.assign-room', $reservation->id) }}"><i class="bi bi-door-open me-1"></i>Assigner une chambre</a></li>
														@endif
														<li><a class="dropdown-item" href="{{ route('reception.police-sheet.preview', $reservation) }}">Aperçu feuille police</a></li>
														<li><a class="dropdown-item" href="{{ route('reception.police-sheet.generate', $reservation) }}" target="_blank">Imprimer feuille police</a></li>
													@endif
												</ul>
											</div>
										</div>
									</td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			@else
				<x-super.empty-table icon="bi-calendar-x" title="Aucun enregistrement" message="Les enregistrements de l'hôtel apparaîtront ici." />
			@endif
		</div>
	</div>

	<!-- Modal Confirmer Check-in (liste) -->
	<div class="modal fade" id="receptionModalConfirmCheckin" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header bg-info">
					<h5 class="modal-title text-black">Confirmer le Check-in</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<p>Vous êtes sur le point d'effectuer le check-in du client dans la <strong>Chambre <span id="checkinRoomNumber"></span></strong>.</p>
					<p class="text-danger"><strong>Cette action est irréversible.</strong> Le statut de la chambre passera à « Occupée » et les modifications sur l'enregistrement seront verrouillées.</p>
					<p class="mb-0">Voulez-vous continuer ?</p>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
					<form id="receptionFormCheckinList" method="POST" style="display: inline;">
						@csrf
						<button type="submit" class="btn btn-info text-black" onclick="this.disabled=true; this.form.submit();">
							<i class="bi bi-box-arrow-in-right me-1"></i>Confirmer le Check-in
						</button>
					</form>
				</div>
			</div>
		</div>
	</div>

	<!-- Modal Confirmer validation (liste) -->
	<div class="modal fade" id="receptionModalConfirmValidate" tabindex="-1">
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
					<form id="receptionFormValidateList" method="POST" style="display: inline;">
						@csrf
						<button type="submit" class="btn btn-success" onclick="this.disabled=true; this.form.submit();">
							<i class="bi bi-check-lg me-1"></i>Valider l'enregistrement
						</button>
					</form>
				</div>
			</div>
		</div>
	</div>
	<!-- Modal Rejeter (liste) -->
	<div class="modal fade" id="receptionModalReject" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<form id="receptionFormRejectList" method="POST">
					@csrf
					<div class="modal-header">
						<h5 class="modal-title">Rejeter l'enregistrement</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
					</div>
					<div class="modal-body">
						<p class="text-danger mb-2"><strong>Cette action est irréversible.</strong></p>
						<div class="mb-3">
							<label class="form-label">Motif du rejet (optionnel)</label>
							<textarea name="reason" class="form-control" rows="2" placeholder="Raison du rejet..."></textarea>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
						<button type="submit" class="btn btn-danger">Rejeter définitivement</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<script>
	(function() {
		var modalValidate = document.getElementById('receptionModalConfirmValidate');
		var modalReject = document.getElementById('receptionModalReject');
		var modalCheckin = document.getElementById('receptionModalConfirmCheckin');
		
		var formValidate = document.getElementById('receptionFormValidateList');
		var formReject = document.getElementById('receptionFormRejectList');
		var formCheckin = document.getElementById('receptionFormCheckinList');
		
		document.body.addEventListener('click', function(e) {
			// Gestion de la validation (bouton ou icône prête)
			var btnValidate = e.target.closest('.reception-modal-validate') || e.target.closest('.bi-check-all');
			
			if (btnValidate && modalValidate && formValidate) {
				e.preventDefault();
				
				// Si on a cliqué sur l'icône, on doit trouver l'URL dans le bouton d'action de la même ligne
				var url = btnValidate.getAttribute('data-validate-url');
				var csrf = btnValidate.getAttribute('data-csrf');
				
				if (!url) {
					// Recherche du bouton de validation dans la même ligne TR
					var tr = btnValidate.closest('tr');
					var actionBtn = tr ? tr.querySelector('.reception-modal-validate') : null;
					if (actionBtn) {
						url = actionBtn.getAttribute('data-validate-url');
						csrf = actionBtn.getAttribute('data-csrf');
					}
				}
				
				if (url) {
					formValidate.action = url;
					var inputToken = formValidate.querySelector('input[name="_token"]');
					if (inputToken && csrf) inputToken.value = csrf;
					
					if (typeof bootstrap !== 'undefined') { 
						var bsModal = bootstrap.Modal.getInstance(modalValidate) || new bootstrap.Modal(modalValidate);
						bsModal.show(); 
					}
				}
			}
			
			// Gestion du Check-in
			var btnCheckin = e.target.closest('.reception-modal-checkin');
			if (btnCheckin && modalCheckin && formCheckin) {
				e.preventDefault();
				
				var urlCheckin = btnCheckin.getAttribute('data-checkin-url');
				var roomNumber = btnCheckin.getAttribute('data-room-number');
				var csrfCheckin = btnCheckin.getAttribute('data-csrf');
				
				if (urlCheckin) {
					formCheckin.action = urlCheckin;
					document.getElementById('checkinRoomNumber').textContent = roomNumber;
					
					var inputTokenCheckin = formCheckin.querySelector('input[name="_token"]');
					if (inputTokenCheckin && csrfCheckin) inputTokenCheckin.value = csrfCheckin;
					
					if (typeof bootstrap !== 'undefined') { 
						var bsModalCheckin = bootstrap.Modal.getInstance(modalCheckin) || new bootstrap.Modal(modalCheckin);
						bsModalCheckin.show(); 
					}
				}
			}
			
			// Gestion du rejet
			var btnReject = e.target.closest('.reception-modal-reject');
			if (btnReject && modalReject && formReject) {
				e.preventDefault();
				formReject.action = btnReject.getAttribute('data-reject-url');
				var csrfReject = btnReject.getAttribute('data-csrf');
				if (csrfReject) {
					var inputTokenReject = formReject.querySelector('input[name="_token"]');
					if (inputTokenReject) inputTokenReject.value = csrfReject;
				}
				formReject.querySelector('textarea[name="reason"]').value = '';
				if (typeof bootstrap !== 'undefined') { 
					var bsModalReject = bootstrap.Modal.getInstance(modalReject) || new bootstrap.Modal(modalReject);
					bsModalReject.show(); 
				}
			}
		});
	})();
	</script>
</x-app-layout>

<script>
// Wait for jQuery, DataTables and all dependencies to be loaded
function initDataTable() {
	// Vérifier que toutes les dépendances sont chargées
	if (typeof jQuery !== 'undefined' && typeof jQuery.fn.DataTable !== 'undefined') {
		
		@if($reservations->count() > 0)
		try {
			// Configuration de langue française inline pour éviter les erreurs de chargement
			const frenchLanguage = {
				"decimal": ",",
				"emptyTable": "Aucune donnée disponible dans le tableau",
				"info": "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
				"infoEmpty": "Affichage de 0 à 0 sur 0 entrées",
				"infoFiltered": "(filtré à partir de _MAX_ entrées au total)",
				"infoPostFix": "",
				"thousands": " ",
				"lengthMenu": "Afficher _MENU_ entrées",
				"loadingRecords": "Chargement...",
				"processing": "Traitement en cours...",
				"search": "Rechercher:",
				"zeroRecords": "Aucun enregistrement correspondant trouvé",
				"paginate": {
					"first": "Premier",
					"last": "Dernier",
					"next": "Suivant",
					"previous": "Précédent"
				},
				"aria": {
					"sortAscending": ": activer pour trier la colonne par ordre croissant",
					"sortDescending": ": activer pour trier la colonne par ordre décroissant"
				}
			};
			
			// Vérifier si les boutons sont disponibles
			const hasButtons = typeof jQuery.fn.DataTable.Buttons !== 'undefined';
			const hasJSZip = typeof JSZip !== 'undefined' || typeof window.JSZip !== 'undefined';
			const hasPdfMake = typeof pdfMake !== 'undefined' || typeof window.pdfMake !== 'undefined';
			const canUseButtons = hasButtons && hasJSZip && hasPdfMake;
			
			const dtConfig = {
				language: frenchLanguage,
				order: [[0, 'desc']],
				pageLength: 25,
				responsive: true,
				columnDefs: [
					{ orderable: false, targets: [5] }
				],
				// Désactiver explicitement le traitement côté serveur
				processing: false,
				serverSide: false
				// Pas d'option ajax - les données sont déjà dans le DOM (client-side)
			};
			
			// Ajouter les boutons seulement si toutes les dépendances sont disponibles
			if (canUseButtons) {
				dtConfig.dom = '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
							 '<"row"<"col-sm-12"B>>' +
							 '<"row"<"col-sm-12"tr>>' +
							 '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>';
				dtConfig.buttons = [
					{
						extend: 'excel',
						text: '<i class="bi bi-file-earmark-excel me-1"></i> Excel',
						className: 'btn btn-success btn-sm',
						exportOptions: {
							columns: [0, 1, 2, 3, 4]
						}
					},
					{
						extend: 'pdf',
						text: '<i class="bi bi-file-earmark-pdf me-1"></i> PDF',
						className: 'btn btn-danger btn-sm',
						exportOptions: {
							columns: [0, 1, 2, 3, 4]
						}
					},
					{
						extend: 'print',
						text: '<i class="bi bi-printer me-1"></i> Imprimer',
						className: 'btn btn-info btn-sm',
						exportOptions: {
							columns: [0, 1, 2, 3, 4]
						}
					}
				];
			} else {
				dtConfig.dom = '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
							 '<"row"<"col-sm-12"tr>>' +
							 '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>';
			}
			
			jQuery('#receptionReservationsTable').DataTable(dtConfig);
			
		} catch (error) {
			console.error('Erreur lors de l\'initialisation de DataTable:', error);
			// Fallback : initialiser avec configuration minimale
			try {
				jQuery('#receptionReservationsTable').DataTable({
					order: [[0, 'desc']],
					pageLength: 25,
					responsive: true,
					columnDefs: [
						{ orderable: false, targets: [5] }
					],
					processing: false,
					serverSide: false
					// Pas d'option ajax - les données sont déjà dans le DOM (client-side)
				});
			} catch (fallbackError) {
				console.error('Erreur lors de l\'initialisation de fallback:', fallbackError);
			}
		}
		@endif
	} else {
		// Retry after a short delay if libraries aren't loaded yet
		setTimeout(initDataTable, 100);
	}
}

// Start initialization when DOM is ready and all scripts are loaded
function startInit() {
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function() {
			// Attendre que les scripts defer soient chargés
			setTimeout(initDataTable, 1000);
		});
	} else {
		// Attendre que les scripts defer soient chargés
		setTimeout(initDataTable, 1000);
	}
}

startInit();
</script>
