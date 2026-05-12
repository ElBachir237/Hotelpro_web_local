<x-app-layout>
	<x-slot name="header">Détails de l'enregistrement #{{ $reservation->id }}</x-slot>
	
	<div class="row">
		<div class="col-md-8">
			<!-- Informations client -->
			<div class="card border-0 shadow-sm mb-4">
				<div class="card-header bg-transparent">
					<div class="d-flex justify-content-between align-items-center">
						<h5 class="mb-0">Informations client</h5>
						<span class="badge bg-{{ $reservation->status === 'validated' ? 'success' : ($reservation->status === 'rejected' ? 'danger' : 'warning') }}">
							{{ ucfirst($reservation->status) }}
						</span>
					</div>
				</div>
				<div class="card-body">
					<div class="row">
						<div class="col-md-6">
							<div class="mb-3">
								<strong>Nom complet:</strong><br>
								<span class="text-muted">{{ $reservation->data['nom'] ?? 'Non renseigné' }}</span>
							</div>
							<div class="mb-3">
								<strong>Email:</strong><br>
								<span class="text-muted">{{ $reservation->data['email'] ?? 'Non renseigné' }}</span>
							</div>
							<div class="mb-3">
								<strong>Téléphone:</strong><br>
								<span class="text-muted">{{ $reservation->data['telephone'] ?? 'Non renseigné' }}</span>
							</div>
						</div>
						<div class="col-md-6">
							<div class="mb-3">
								<strong>Date de naissance:</strong><br>
								<span class="text-muted">{{ $reservation->data['date_naissance'] ?? 'Non renseigné' }}</span>
							</div>
							<div class="mb-3">
								<strong>Nationalité:</strong><br>
								<span class="text-muted">{{ $reservation->data['nationalite'] ?? 'Non renseigné' }}</span>
							</div>
							<div class="row">
								<div class="col-6">
									<div class="mb-3">
										<strong>Venant de:</strong><br>
										<span class="text-muted">{{ $reservation->data['venant_de'] ?? 'Non renseigné' }}</span>
									</div>
								</div>
								<div class="col-6">
									<div class="mb-3">
										<strong>Se rendant à:</strong><br>
										<span class="text-muted">{{ $reservation->data['se_rendant_a'] ?? 'Non renseigné' }}</span>
									</div>
								</div>
							</div>
							<div class="mb-3">
								<strong>Date d'arrivée:</strong><br>
								<span class="text-muted">{{ $reservation->data['date_arrivee'] ?? 'Non renseigné' }}</span>
							</div>
							<div class="mb-3">
								<strong>Type de chambre:</strong><br>
								<span class="text-muted">{{ $reservation->data['type_chambre'] ?? 'Non renseigné' }}</span>
							</div>
							<div class="mb-3">
								<strong>Numéro de chambre:</strong><br>
								@if($reservation->room)
									<span class="badge bg-primary fs-6">
										<i class="bi bi-door-closed me-1"></i>Chambre {{ $reservation->room->room_number }}
									</span>
								@else
									<span class="badge bg-secondary">
										<i class="bi bi-clock me-1"></i>Non assignée
									</span>
								@endif
							</div>
						</div>
					</div>
					
					@if(isset($reservation->data['commentaires']) && $reservation->data['commentaires'])
						<div class="mb-3">
							<strong>Commentaires:</strong><br>
							<div class="bg-light p-3 rounded">
								{{ $reservation->data['commentaires'] }}
							</div>
						</div>
					@endif
					
					{{-- Afficher les champs personnalisés --}}
					@php
						$customFieldsWithValues = $formConfig->getCustomFieldsWithValues($reservation->data);
					@endphp
					@if(count($customFieldsWithValues) > 0)
						<div class="mt-4 pt-3 border-top">
							<strong><i class="bi bi-list-ul me-2"></i>Informations supplémentaires:</strong>
							<div class="row mt-3">
								@foreach($customFieldsWithValues as $item)
									<div class="col-md-6 mb-3">
										<strong>{{ $item['field']->label }}:</strong><br>
										<span class="text-muted">{!! $item['formatted_value'] !!}</span>
									</div>
								@endforeach
							</div>
						</div>
					@endif

					<div class="row mt-3 pt-3 border-top">
						<div class="col-4">
							<div class="mb-3">
								<strong>Nombre de personnes:</strong><br>
								<span class="text-muted">{{ $reservation->data['nombre_personnes'] ?? 'Non renseigné' }}</span>
							</div>
						</div>
						<div class="col-4">
							<div class="mb-3">
								<strong>Adultes:</strong><br>
								<span class="text-muted">{{ $reservation->data['nombre_adultes'] ?? 'Non renseigné' }}</span>
							</div>
						</div>
						<div class="col-4">
							<div class="mb-3">
								<strong>Enfants:</strong><br>
								<span class="text-muted">{{ $reservation->data['nombre_enfants'] ?? '0' }}</span>
							</div>
						</div>
					</div>

					@if(isset($reservation->data['accompagnants']) && is_array($reservation->data['accompagnants']) && count($reservation->data['accompagnants']) > 0)
						<div class="mt-3 pt-3 border-top">
							<strong><i class="bi bi-people me-2"></i>Accompagnants:</strong>
							<div class="ms-3 mt-2">
								@foreach($reservation->data['accompagnants'] as $index => $accompagnant)
									<div class="text-muted mb-2 pb-2 border-bottom border-light">
										<i class="bi bi-person me-1"></i>
										<strong>{{ $accompagnant['nom'] ?? 'Nom non renseigné' }}</strong><br>
										<small class="ms-4">Pièce N°: {{ $accompagnant['prenom'] ?? 'Non renseignée' }}</small>
									</div>
								@endforeach
							</div>
						</div>
					@endif
				</div>
			</div>
			
			<!-- Documents d'identité -->
			@if($reservation->identityDocument)
				<div class="card border-0 shadow-sm mb-4">
					<div class="card-header bg-transparent d-flex justify-content-between align-items-center">
						<h5 class="mb-0">Document d'identité</h5>
						<div class="btn-group btn-group-sm" role="group">
							@if($reservation->identityDocument->front_url)
								<button type="button" class="btn btn-outline-primary btn-sm" onclick="downloadIdentityDocument('{{ $reservation->identityDocument->front_url }}', 'recto', 'pdf')">
									<i class="bi bi-file-earmark-pdf me-1"></i>PDF Recto
								</button>
								<button type="button" class="btn btn-outline-secondary btn-sm" onclick="downloadIdentityDocument('{{ $reservation->identityDocument->front_url }}', 'recto', 'image')">
									<i class="bi bi-image me-1"></i>Image Recto
								</button>
							@endif
							@if($reservation->identityDocument->back_url)
								<button type="button" class="btn btn-outline-primary btn-sm" onclick="downloadIdentityDocument('{{ $reservation->identityDocument->back_url }}', 'verso', 'pdf')">
									<i class="bi bi-file-earmark-pdf me-1"></i>PDF Verso
								</button>
								<button type="button" class="btn btn-outline-secondary btn-sm" onclick="downloadIdentityDocument('{{ $reservation->identityDocument->back_url }}', 'verso', 'image')">
									<i class="bi bi-image me-1"></i>Image Verso
								</button>
							@endif
						</div>
					</div>
					<div class="card-body">
						<div class="row">
							<div class="col-md-12 mb-3">
								<div class="border rounded p-3">
									<h6>{{ ucfirst($reservation->identityDocument->type ?? 'Document') }}</h6>
									@if($reservation->identityDocument->front_url)
										<div class="mb-2">
											<strong>Recto:</strong><br>
											<img src="{{ $reservation->identityDocument->front_url }}" class="img-fluid rounded" style="max-height: 200px;" loading="lazy" alt="Recto de la pièce d'identité">
										</div>
									@endif
									@if($reservation->identityDocument->back_url)
										<div class="mb-2">
											<strong>Verso:</strong><br>
											<img src="{{ $reservation->identityDocument->back_url }}" class="img-fluid rounded" style="max-height: 200px;" loading="lazy" alt="Verso de la pièce d'identité">
										</div>
									@endif
								</div>
							</div>
						</div>
					</div>
				</div>
			@endif
			
			<!-- Champs Personnalisés -->
			@php
				$customFields = $reservation->hotel->formFields()->where('active', true)->get();
				$hasCustomFields = false;
				foreach ($customFields as $field) {
					if (isset($reservation->data[$field->key]) && !empty($reservation->data[$field->key])) {
						$hasCustomFields = true;
						break;
					}
				}
			@endphp
			@if($hasCustomFields)
			<div class="card border-0 shadow-sm mb-4">
				<div class="card-header bg-transparent">
					<h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Informations Supplémentaires</h5>
				</div>
				<div class="card-body">
					<div class="row">
						@foreach($customFields as $field)
							@if(isset($reservation->data[$field->key]) && $reservation->data[$field->key] !== null && $reservation->data[$field->key] !== '')
								<div class="col-md-6 mb-3">
									<strong>{{ $field->label }}:</strong><br>
									<span class="text-muted">
										@if($field->type === 'checkbox')
											{{ $reservation->data[$field->key] ? 'Oui' : 'Non' }}
										@elseif($field->type === 'date' && $reservation->data[$field->key])
											{{ \Carbon\Carbon::parse($reservation->data[$field->key])->format('d/m/Y') }}
										@else
											{{ $reservation->data[$field->key] }}
										@endif
									</span>
								</div>
							@endif
						@endforeach
					</div>
				</div>
			</div>
			@endif
			
			<!-- Signature -->
			@if($reservation->signature && $reservation->signature->image_base64)
				<div class="card border-0 shadow-sm">
					<div class="card-header bg-transparent">
						<h5 class="mb-0">Signature du Client</h5>
					</div>
					<div class="card-body">
						<div class="mb-3">
							@php
								$signatureSrc = $reservation->signature->image_base64;
								// Si la signature ne contient pas déjà le préfixe data:image, l'ajouter
								if (!str_starts_with($signatureSrc, 'data:image')) {
									$signatureSrc = 'data:image/png;base64,' . $signatureSrc;
								}
							@endphp
							<img src="{{ $signatureSrc }}" class="img-fluid border rounded" style="max-height: 150px;" alt="Signature du client" loading="lazy">
						</div>
					</div>
				</div>
			@endif
		</div>
		
		<div class="col-md-4">
			<!-- Actions -->
			<div class="card border-0 shadow-sm mb-4">
				<div class="card-header bg-transparent">
					<h6 class="mb-0">Actions</h6>
				</div>
				<div class="card-body">
					<!-- Bouton Modifier (uniquement si en attente) -->
					@php
						$canModify = $reservation->status === 'pending';
					@endphp
					
					@if($canModify)
						<div class="d-grid mb-2">
							<a href="{{ route('reception.reservations.edit', $reservation->id) }}" class="btn btn-outline-primary">
								<i class="bi bi-pencil-square me-2"></i>Modifier les informations
							</a>
						</div>
					@else
						<div class="alert alert-info mb-2">
							<small><i class="bi bi-lock me-1"></i>Les modifications sont verrouillées lorsque l'enregistrement n'est plus en attente.</small>
						</div>
					@endif
					
					@if($reservation->status === 'pending')
						@if(!$reservation->can_validate)
							<div class="alert alert-warning mb-2">
								<strong>Validation impossible</strong> – Complétez les informations personnelles suivantes avant de pouvoir valider :<br>
								@php
									$labelsMissing = ['nom' => 'Nom', 'prenom' => 'Prénom(s)', 'sexe' => 'Sexe', 'date_naissance' => 'Date de naissance', 'lieu_naissance' => 'Lieu de naissance', 'nationalite' => 'Nationalité'];
									$missingKeys = app(\App\Services\ReservationStatusService::class)->getMissingPersonalKeys($reservation);
								@endphp
								<ul class="mb-2 mt-1">
									@foreach($missingKeys as $key)
										<li>{{ $labelsMissing[$key] ?? $key }}</li>
									@endforeach
								</ul>
								<a href="{{ route('reception.reservations.edit', $reservation->id) }}" class="btn btn-primary btn-sm">Modifier l'enregistrement</a>
							</div>
						@endif
						<div class="d-grid gap-2">
							@if($reservation->can_validate)
								<form id="formValidateReservation" action="{{ route('reception.reservations.validate', $reservation->id) }}" method="POST" class="d-inline">
									@csrf
									<button type="button" class="btn btn-success w-100 mb-2" data-bs-toggle="modal" data-bs-target="#modalConfirmValidate">
										<i class="bi bi-check-lg me-2"></i>Valider l'enregistrement
									</button>
								</form>
							@endif
							<button type="button" class="btn btn-danger w-100" data-bs-toggle="modal" data-bs-target="#modalReject">
								<i class="bi bi-x-lg me-2"></i>Rejeter
							</button>
						</div>
						@if($reservation->can_validate)
						<!-- Modal : confirmer la validation -->
						<div class="modal fade" id="modalConfirmValidate" tabindex="-1">
							<div class="modal-dialog">
								<div class="modal-content">
									<div class="modal-header">
										<h5 class="modal-title">Confirmer la validation</h5>
										<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
									</div>
									<div class="modal-body">
										<p class="mb-2">Cette action est <strong>irréversible</strong>. Un email de bienvenue sera envoyé au client.</p>
										<p class="mb-0 text-muted small">Voulez-vous valider cet enregistrement ?</p>
									</div>
									<div class="modal-footer">
										<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
										<button type="button" class="btn btn-success" id="btnConfirmValidateSubmit" onclick="this.disabled=true; document.getElementById('formValidateReservation').submit();">
											<i class="bi bi-check-lg me-1"></i>Valider l'enregistrement
										</button>
									</div>
								</div>
							</div>
						</div>
						@endif
						<!-- Modal Rejet -->
						<div class="modal fade" id="modalReject" tabindex="-1">
							<div class="modal-dialog">
								<div class="modal-content">
									<form action="{{ route('reception.reservations.reject', $reservation->id) }}" method="POST">
										@csrf
										<div class="modal-header">
											<h5 class="modal-title">Rejeter l'enregistrement</h5>
											<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
										</div>
										<div class="modal-body">
											<p class="text-danger"><strong>Cette action est irréversible.</strong></p>
											<div class="mb-3">
												<label class="form-label">Motif du rejet (optionnel)</label>
												<textarea name="reason" class="form-control" rows="2" placeholder="Raison du rejet..."></textarea>
											</div>
										</div>
										<div class="modal-footer">
											<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
											<button type="submit" class="btn btn-danger" onclick="this.disabled=true; this.form.submit();">
												<i class="bi bi-x-circle me-1"></i>Rejeter définitivement
											</button>
										</div>
									</form>
								</div>
							</div>
						</div>
					@elseif($reservation->status === 'validated')
						<div class="d-grid gap-2">
							{{-- Bouton Check-in : uniquement si enregistrement validé ET chambre assignée --}}
							@if($reservation->room_id)
								<form action="{{ route('reception.reservations.check-in', $reservation->id) }}" method="POST">
									@csrf
									<button type="submit" class="btn btn-success w-100" onclick="return confirm('⚠️ ATTENTION: Le check-in est IRRÉVERSIBLE. Après cette action, aucune modification ne sera possible.\n\nEffectuer le check-in du client dans la chambre {{ $reservation->room->room_number }} ?')">
										<i class="bi bi-box-arrow-in-right me-2"></i>Check-in (Irréversible)
									</button>
								</form>
							@else
								<div class="alert alert-warning mb-2">
									<small><i class="bi bi-exclamation-triangle me-1"></i>Aucune chambre assignée - Assignez une chambre pour effectuer le check-in</small>
								</div>
								<a href="{{ route('reception.reservations.assign-room', $reservation->id) }}" class="btn btn-primary w-100">
									<i class="bi bi-door-open me-2"></i>Assigner une chambre
								</a>
							@endif
							<a href="{{ route('reception.police-sheet.preview', $reservation) }}" class="btn btn-outline-primary">
								<i class="bi bi-eye me-2"></i>Aperçu feuille police
							</a>
							<a href="{{ route('reception.police-sheet.generate', $reservation) }}" class="btn btn-primary" target="_blank">
								<i class="bi bi-printer me-2"></i>Imprimer feuille police
							</a>
						</div>
					@elseif($reservation->status === 'checked_in')
						<div class="d-grid gap-2">
							<div class="alert alert-success mb-2">
								<small><i class="bi bi-check-circle me-1"></i>Client en séjour</small>
								@if($reservation->checked_in_at)
									<br><small class="text-muted">Check-in: {{ $reservation->checked_in_at->format('d/m/Y H:i') }}</small>
								@endif
							</div>
							@if($reservation->room)
								<div class="mb-2">
									<span class="badge bg-primary fs-6 w-100 p-2">
										<i class="bi bi-door-open me-1"></i>Chambre {{ $reservation->room->room_number }}
									</span>
								</div>
								{{-- Bouton Check-out : modal avec motif optionnel (départ anticipé) --}}
								<button type="button" class="btn btn-warning w-100" data-bs-toggle="modal" data-bs-target="#modalCheckout">
									<i class="bi bi-box-arrow-right me-2"></i>Check-out
								</button>
								@if(isset($availableRoomsForRelogement) && $availableRoomsForRelogement->isNotEmpty())
									<button type="button" class="btn btn-outline-warning w-100" data-bs-toggle="modal" data-bs-target="#modalRelogement">
										<i class="bi bi-arrow-left-right me-2"></i>Déloger (changement de chambre)
									</button>
								@endif
								<div class="modal fade" id="modalCheckout" tabindex="-1">
									<div class="modal-dialog">
										<div class="modal-content">
											<form action="{{ route('reception.reservations.check-out', $reservation->id) }}" method="POST">
												@csrf
												<div class="modal-header">
													<h5 class="modal-title">Check-out – Chambre {{ $reservation->room->room_number }}</h5>
													<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
												</div>
												<div class="modal-body">
													<p>La chambre sera libérée et le housekeeping sera notifié. <strong>Action irréversible.</strong></p>
													<div class="mb-3">
														<label class="form-label">Motif (optionnel, ex. départ anticipé)</label>
														<textarea name="checkout_motif" class="form-control" rows="2" placeholder="Motif si départ avant la date prévue..."></textarea>
													</div>
												</div>
												<div class="modal-footer">
													<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
													<button type="submit" class="btn btn-warning">Confirmer le check-out</button>
												</div>
											</form>
										</div>
									</div>
								</div>
								@if(isset($availableRoomsForRelogement) && $availableRoomsForRelogement->isNotEmpty())
									<div class="modal fade" id="modalRelogement" tabindex="-1">
										<div class="modal-dialog modal-lg">
											<div class="modal-content">
												<form action="{{ route('reception.relogements.store') }}" method="POST" id="formRelogement">
													@csrf
													<input type="hidden" name="reservation_id" value="{{ $reservation->id }}">
													<div class="modal-header">
														<h5 class="modal-title"><i class="bi bi-arrow-left-right me-2"></i>Déloger le client (changement de chambre)</h5>
														<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
													</div>
													<div class="modal-body">
														<p class="text-muted small">Le client sera déplacé vers une autre chambre. Un email de notification lui sera envoyé automatiquement.</p>
														
														<div class="row mb-4 bg-light p-3 rounded mx-0">
															<div class="col-md-6 border-end">
																<label class="form-label fw-bold text-muted small text-uppercase">Client</label>
																<p class="mb-0 fw-bold">{{ $reservation->data['nom'] ?? '' }} {{ $reservation->data['prenom'] ?? '' }}</p>
															</div>
															<div class="col-md-6 ps-md-4">
																<label class="form-label fw-bold text-muted small text-uppercase">Chambre actuelle</label>
																<p class="mb-0 fw-bold">Chambre {{ $reservation->room->room_number ?? '-' }} <span class="badge bg-secondary ms-2">{{ $reservation->roomType->name ?? '-' }}</span></p>
															</div>
														</div>

														<div class="mb-4">
															<label class="form-label fw-bold">Motif du délogement <span class="text-danger">*</span></label>
															<div class="d-flex gap-4 mt-2">
																<div class="form-check">
																	<input class="form-check-input" type="radio" name="reason" id="reasonPanne" value="Panne Technique" required>
																	<label class="form-check-label" for="reasonPanne">
																		<i class="bi bi-tools me-1"></i> Panne Technique
																	</label>
																</div>
																<div class="form-check">
																	<input class="form-check-input" type="radio" name="reason" id="reasonStanding" value="Changement de standing">
																	<label class="form-check-label" for="reasonStanding">
																		<i class="bi bi-stars me-1"></i> Changement de standing
																	</label>
																</div>

															</div>
														</div>

														<div class="mb-4">
															<label class="form-label fw-bold">Description / Observation <span class="text-danger">*</span></label>
															<textarea name="observation" class="form-control" rows="3" required placeholder="Détaillez la raison du changement (obligatoire)..."></textarea>
															<div class="form-text">Précisez la panne ou la raison du changement de standing.</div>
														</div>

														<div class="mb-3">
															<label class="form-label fw-bold">Nouvelle chambre & Type <span class="text-danger">*</span></label>
															<select name="new_room_id" class="form-select form-select-lg" required>
																<option value="">-- Sélectionner la nouvelle chambre --</option>
																@foreach($availableRoomsForRelogement as $room)
																	<option value="{{ $room->id }}">
																		Chambre {{ $room->room_number }} — {{ $room->roomType->name ?? 'N/A' }} 
																		({{ number_format($room->roomType->price ?? 0, 0, ',', ' ') }} FCFA/nuit)
																	</option>
																@endforeach
															</select>
															<div class="form-text mt-2">
																<i class="bi bi-info-circle me-1"></i>
																Seules les chambres <strong>disponibles</strong> et <strong>propres</strong> sont affichées.
															</div>
														</div>
													</div>
													<div class="modal-footer bg-light">
														<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
														<button type="submit" class="btn btn-warning btn-lg px-4" id="btnSubmitRelogement">
															<i class="bi bi-check-circle me-2"></i>Confirmer le délogement
														</button>
													</div>
												</form>
											</div>
										</div>
									</div>
									<script>
										document.getElementById('formRelogement').addEventListener('submit', function(e) {
											const btn = document.getElementById('btnSubmitRelogement');
											btn.disabled = true;
											btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Traitement...';
										});
									</script>
								@endif
							@else
								<div class="alert alert-warning mb-2">
									<small><i class="bi bi-exclamation-triangle me-1"></i>Aucune chambre assignée - Impossible d'effectuer le check-out</small>
								</div>
							@endif
							<a href="{{ route('reception.police-sheet.preview', $reservation) }}" class="btn btn-outline-primary">
								<i class="bi bi-eye me-2"></i>Aperçu feuille police
							</a>
							<a href="{{ route('reception.police-sheet.generate', $reservation) }}" class="btn btn-primary" target="_blank">
								<i class="bi bi-printer me-2"></i>Imprimer feuille police
							</a>
						</div>
					@elseif($reservation->status === 'checked_out')
						<div class="d-grid gap-2">
							<div class="alert alert-info mb-2">
								<small><i class="bi bi-check-circle me-1"></i>Client parti</small>
								@if($reservation->checked_out_at)
									<br><small class="text-muted">Check-out: {{ $reservation->checked_out_at->format('d/m/Y H:i') }}</small>
								@endif
							</div>
							<a href="{{ route('reception.police-sheet.preview', $reservation) }}" class="btn btn-outline-primary">
								<i class="bi bi-eye me-2"></i>Aperçu feuille police
							</a>
							<a href="{{ route('reception.police-sheet.generate', $reservation) }}" class="btn btn-primary" target="_blank">
								<i class="bi bi-printer me-2"></i>Imprimer feuille police
							</a>
						</div>
					@elseif($reservation->status === 'rejected')
						<div class="alert alert-danger">
							<i class="bi bi-x-circle me-2"></i>Enregistrement rejeté (irréversible)
						</div>
					@endif
					
					<hr>
					<div class="d-grid gap-2">
						<a href="{{ route('reception.reservations.index') }}" class="btn btn-outline-secondary">
							<i class="bi bi-arrow-left me-2"></i>Retour à la liste
						</a>
					</div>
				</div>
			</div>
			
			<!-- Informations -->
			<div class="card border-0 shadow-sm">
				<div class="card-header bg-transparent">
					<h6 class="mb-0">Informations</h6>
				</div>
				<div class="card-body">
					<div class="mb-3">
						<strong>ID:</strong><br>
						<code>{{ $reservation->id }}</code>
					</div>
					<div class="mb-3">
						<strong>Hôtel:</strong><br>
						<span class="text-muted">{{ $reservation->hotel->name }}</span>
					</div>
					<div class="mb-3">
						<strong>Date de soumission:</strong><br>
						<span class="text-muted">{{ $reservation->created_at->format('d/m/Y H:i') }}</span>
					</div>
					<div class="mb-3">
						<strong>Dernière modification:</strong><br>
						<span class="text-muted">{{ $reservation->updated_at->format('d/m/Y H:i') }}</span>
					</div>
				</div>
			</div>
		</div>
	</div>

	@if($reservation->status === 'pending' && $reservation->can_validate)
	<script>
	(function() {
		var btn = document.getElementById('btnValidateReservation');
		var form = document.getElementById('formValidateReservation');
		var modalConfirm = document.getElementById('modalConfirmValidate');
		var btnConfirmSubmit = document.getElementById('btnConfirmValidateSubmit');
		if (btn && modalConfirm && typeof bootstrap !== 'undefined') {
			btn.addEventListener('click', function() { new bootstrap.Modal(modalConfirm).show(); });
		}
		if (btnConfirmSubmit && form) {
			btnConfirmSubmit.addEventListener('click', function() {
				var m = modalConfirm && typeof bootstrap !== 'undefined' ? bootstrap.Modal.getInstance(modalConfirm) : null;
				if (m) m.hide();
				form.submit();
			});
		}
	})();
	</script>
	@endif

	<!-- Script pour le téléchargement des pièces d'identité -->
	<script>
	// Charger jsPDF dynamiquement pour éviter les problèmes de source maps
	(function() {
		const script = document.createElement('script');
		script.src = 'https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js';
		script.onload = function() {
			console.log('jsPDF chargé avec succès');
		};
		script.onerror = function() {
			console.error('Erreur lors du chargement de jsPDF');
		};
		document.head.appendChild(script);
	})();
	</script>
	<script>
	// Fonction pour télécharger les pièces d'identité
	function downloadIdentityDocument(imageUrl, side, format) {
		const clientName = "{{ $reservation->data['nom'] ?? 'Client' }} {{ $reservation->data['prenom'] ?? '' }}".trim().replace(/\s+/g, '_').replace(/[^a-zA-Z0-9_]/g, '');
		const reservationId = "{{ $reservation->id }}";
		const filename = `piece_identite_${clientName}_${side}_${reservationId}`;

		console.log('Téléchargement demandé:', { imageUrl, side, format, clientName, filename });

		if (format === 'image') {
			// Téléchargement direct de l'image
			fetch(imageUrl)
				.then(response => {
					if (!response.ok) {
						throw new Error(`HTTP ${response.status}: ${response.statusText}`);
					}
					return response.blob();
				})
				.then(blob => {
					const url = window.URL.createObjectURL(blob);
					const a = document.createElement('a');
					a.style.display = 'none';
					a.href = url;
					a.download = `${filename}.jpg`;
					document.body.appendChild(a);
					a.click();
					window.URL.revokeObjectURL(url);
					document.body.removeChild(a);
					console.log('Image téléchargée avec succès:', filename);
				})
				.catch(error => {
					console.error('Erreur lors du téléchargement de l\'image:', error);
					alert('Erreur lors du téléchargement de l\'image: ' + error.message);
				});
		} else if (format === 'pdf') {
			// Attendre que jsPDF soit chargé
			if (typeof window.jspdf === 'undefined') {
				console.log('jsPDF pas encore chargé, attente...');
				setTimeout(() => downloadIdentityDocument(imageUrl, side, format), 500);
				return;
			}

			// Conversion en PDF
			const img = new Image();
			img.crossOrigin = 'anonymous';
			img.onload = function() {
				try {
					console.log('Image chargée, dimensions:', img.width, 'x', img.height);
					const { jsPDF } = window.jspdf;
					const pdf = new jsPDF({
						orientation: img.width > img.height ? 'landscape' : 'portrait',
						unit: 'mm',
						format: 'a4'
					});

					// Calculer les dimensions pour maintenir le ratio
					const imgWidth = img.width;
					const imgHeight = img.height;
					const pdfWidth = pdf.internal.pageSize.getWidth();
					const pdfHeight = pdf.internal.pageSize.getHeight();

					let ratio = Math.min(pdfWidth / imgWidth, pdfHeight / imgHeight);
					let newWidth = imgWidth * ratio;
					let newHeight = imgHeight * ratio;

					// Centrer l'image
					let x = (pdfWidth - newWidth) / 2;
					let y = (pdfHeight - newHeight) / 2;

					// Ajouter l'image au PDF
					pdf.addImage(img, 'JPEG', x, y, newWidth, newHeight);

					// Télécharger le PDF
					pdf.save(`${filename}.pdf`);
					console.log('PDF généré et téléchargé:', filename);
				} catch (error) {
					console.error('Erreur lors de la génération du PDF:', error);
					alert('Erreur lors de la génération du PDF: ' + error.message);
				}
			};
			img.onerror = function() {
				console.error('Erreur lors du chargement de l\'image pour PDF');
				alert('Erreur lors du chargement de l\'image. L\'image pourrait ne pas être accessible.');
			};
			img.src = imageUrl;
		}
	}
	</script>
</x-app-layout>
