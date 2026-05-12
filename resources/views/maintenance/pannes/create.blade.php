<x-app-layout>
    <x-slot name="header">
        Signaler une nouvelle panne
    </x-slot>

    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Signaler une nouvelle panne</h5>
                    </div>
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <strong>Erreurs de validation :</strong>
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if($types->isEmpty())
                            <div class="alert alert-warning">
                                <strong>Configuration requise.</strong> Créez d'abord au moins un type de panne dans
                                <a href="{{ route('maintenance.panne-types.index') }}">Types et catégories de pannes</a>.
                            </div>
                        @else
                            <form id="reportFaultForm" action="{{ route('maintenance.pannes.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="row g-3">
                                    {{-- Photo de la panne --}}
                                    <div class="col-md-6">
                                        <label class="form-label">Photo de la panne</label>
                                        <div class="input-group">
                                            <input type="text" id="image_name" class="form-control" placeholder="Aucune photo choisie" readonly>
                                            <button type="button" class="btn btn-outline-secondary" id="browseBtn">
                                                <i class="bi bi-folder-open me-1"></i>Parcourir
                                            </button>
                                            <button type="button" class="btn btn-outline-primary" id="cameraBtn">
                                                <i class="bi bi-camera me-1"></i>Prendre une photo
                                            </button>
                                            <button type="button" class="btn btn-outline-danger d-none" id="clearBtn" title="Supprimer l'image">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </div>
                                        <input type="file" name="photo" id="image_input" style="display: none;" accept="image/*">
                                        <input type="file" id="camera_input" style="display: none;" accept="image/*" capture="environment">
                                        <small class="text-muted">Photo optionnelle. Vous pouvez la prendre immédiatement ou la télécharger. Formats acceptés: JPG, PNG, WEBP (max 5MB).</small>
                                        <div id="image_preview" class="mt-2 d-none">
                                            <div class="position-relative d-inline-block">
                                                <img src="" alt="Aperçu de l'image" 
                                                     class="rounded shadow-sm" 
                                                     style="max-height: 150px; max-width: 100%; object-fit: cover; border: 2px solid #dee2e6;">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Panne Type Section --}}
                                    <div class="col-md-6">
                                        <label class="form-label">Type de panne <span class="text-danger">*</span></label>
                                        <select name="panne_type_id" id="panne_type_id" class="form-select" required>
                                            <option value="">Sélectionnez un type</option>
                                            @foreach($types as $t)
                                                <option value="{{ $t->id }}" 
                                                        data-category="{{ $t->panne_category_id }}" 
                                                        {{ old('panne_type_id', !empty($panne) ? $panne->panne_type_id : null) == $t->id ? 'selected' : '' }}>
                                                    {{ $t->name }} ({{ $t->panneCategory->name ?? '' }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" name="panne_category_id" id="panne_category_id" value="{{ old('panne_category_id', !empty($panne) ? $panne->panne_category_id : null) }}">
                                    </div>
                                </div>

                                {{-- Location Section with Dropdowns --}}
                                <div class="row g-3 mt-2">
                                    {{-- Chambre Dropdown --}}
                                    <div class="col-md-6">
                                        <label for="room_id" class="form-label">
                                            <i class="bi bi-door-closed me-2 text-primary"></i>Chambre
                                        </label>
                                        <select name="room_id" id="room_id" class="form-select">
                                            <option value="">Aucune chambre sélectionnée</option>
                                            @foreach($rooms as $room)
                                                <option value="{{ $room->id }}" 
                                                        {{ (int)old('room_id', !empty($panne) ? $panne->room_id : (!empty($selectedRoom) ? $selectedRoom->id : null)) === $room->id ? 'selected' : '' }}>
                                                    {{ $room->room_number }}@if($room->roomType) - {{ $room->roomType->name }}@endif
                                                </option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted">Sélectionnez une chambre ou un espace ci-dessous</small>
                                    </div>

                                    {{-- Area Dropdown --}}
                                    <div class="col-md-6">
                                        <label for="maintenance_area_id" class="form-label">
                                            <i class="bi bi-building me-2 text-success"></i>Espace commun
                                        </label>
                                        <select name="maintenance_area_id" id="maintenance_area_id" class="form-select">
                                            <option value="">Aucun espace sélectionné</option>
                                            @foreach($groupedAreas as $category => $areas)
                                                <optgroup label="{{ $category }}">
                                                    @foreach($areas as $area)
                                                        <option value="{{ $area->id }}" 
                                                                {{ (int)old('maintenance_area_id', !empty($panne) ? $panne->maintenance_area_id : (!empty($selectedArea) ? $selectedArea->id : null)) === $area->id ? 'selected' : '' }}>
                                                            {{ $area->name }}
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                        <small class="text-muted">Ou sélectionnez un espace</small>
                                    </div>
                                    
                                    {{-- Hidden field for location_type --}}
                                    <input type="hidden" name="location_type" id="location_type" value="{{ old('location_type', !empty($panne) ? $panne->location_type : '') }}">
                                </div>

                                {{-- Alert pour rappeler la sélection obligatoire --}}
                                <div class="col-12 mt-2">
                                    <div id="location_alert" class="alert alert-info d-none" role="alert">
                                        <i class="bi bi-info-circle me-2"></i>
                                        <strong>Localisation sélectionnée :</strong> 
                                        <span id="location_text"></span>
                                    </div>
                                    <div id="location_error" class="alert alert-warning d-none" role="alert">
                                        <i class="bi bi-exclamation-triangle me-2"></i>
                                        <strong>Attention :</strong> Veuillez sélectionner <strong>une chambre OU un espace</strong>, pas les deux.
                                    </div>
                                </div>

                                {{-- Criticality and Description --}}
                                <div class="col-12 mt-3">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label class="form-label">Niveau de criticité de la panne <span class="text-danger">*</span></label>
                                            <select name="criticality" id="criticality" class="form-select" required>
                                                @foreach(\App\Models\Panne::CRITICALITIES as $value => $label)
                                                    <option value="{{ $value }}" {{ old('criticality', !empty($panne) ? $panne->criticality : \App\Models\Panne::CRITICALITY_IMPORTANT) === $value ? 'selected' : '' }}>
                                                        {{ $label }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <small class="text-muted">Importante : la chambre reste vendable. Urgente : la chambre passe automatiquement en invendable.</small>
                                            <div class="small text-muted mt-2">Le jour et l'heure du signalement sont enregistrés automatiquement.</div>
                                        </div>
                                        <div class="col-12 mt-3">
                                            <label class="form-label">Description détaillée <span class="text-danger">*</span></label>
                                            <textarea name="description" 
                                                      id="description" 
                                                      class="form-control" 
                                                      rows="4" 
                                                      required 
                                                      maxlength="2000" 
                                                      placeholder="Décrivez la panne en détail...">{{ old('description', !empty($panne) ? $panne->description : null) }}</textarea>
                                            <small class="text-muted">
                                                <span id="char_count">0</span> / 2000 caractères
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                {{-- Submit Loading Indicator --}}
                                <div id="loading_indicator" class="col-12 mt-3 d-none">
                                    <div class="alert alert-info d-flex align-items-center">
                                        <div class="spinner-border spinner-border-sm me-2" role="status">
                                            <span class="visually-hidden">Chargement...</span>
                                        </div>
                                        <span>Enregistrement en cours...</span>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </div>
                    @if(!$types->isEmpty())
                    <div class="card-footer text-end">
                        <a href="{{ route('maintenance.pannes.index') }}" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-1"></i>Annuler
                        </a>
                        <button type="submit" class="btn btn-primary" id="submitBtn" form="reportFaultForm">
                            <i class="bi bi-check-circle me-1"></i>Enregistrer le signalement
                        </button>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    (function() {
        'use strict';
        
        document.addEventListener('DOMContentLoaded', function() {
            // ============================================
            // CONFIGURATION ET CONSTANTES
            // ============================================
            const CONFIG = {
                MAX_IMAGE_SIZE: 5 * 1024 * 1024, // 5MB
                ALLOWED_IMAGE_TYPES: ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'],
                IMAGE_STORAGE_KEY: 'maintenance_panne_image_data',
                FORM_STORAGE_KEY: 'maintenance_panne_form_data',
                CHAR_LIMIT: 2000
            };

            // ============================================
            // RÉCUPÉRATION DES ÉLÉMENTS DOM
            // ============================================
            const form = document.getElementById('reportFaultForm');
            if (!form) {
                console.error('Form with ID "reportFaultForm" not found.');
                return;
            }

            // Éléments liés à l'image
            const imageInput = document.getElementById('image_input');
            const cameraInput = document.getElementById('camera_input');
            const imageName = document.getElementById('image_name');
            const clearBtn = document.getElementById('clearBtn');
            const browseBtn = document.getElementById('browseBtn');
            const cameraBtn = document.getElementById('cameraBtn');
            const imagePreview = document.getElementById('image_preview');
            const imagePreviewImg = imagePreview ? imagePreview.querySelector('img') : null;

            // Éléments du formulaire
            const panneTypeSelect = document.getElementById('panne_type_id');
            const panneCategoryIdInput = document.getElementById('panne_category_id');
            const descriptionTextarea = document.getElementById('description');
            const charCount = document.getElementById('char_count');
            const criticalitySelect = document.getElementById('criticality');
            const roomDropdown = document.getElementById('room_id');
            const areaDropdown = document.getElementById('maintenance_area_id');
            const locationTypeInput = document.getElementById('location_type');
            const submitBtn = document.getElementById('submitBtn');
            const loadingIndicator = document.getElementById('loading_indicator');
            const locationAlert = document.getElementById('location_alert');
            const locationText = document.getElementById('location_text');
            const locationError = document.getElementById('location_error');

            // ============================================
            // FONCTIONS DE GESTION DU FORMULAIRE
            // ============================================
            
            /**
             * Sauvegarde l'état du formulaire dans sessionStorage
             */
            function saveFormState() {
                try {
                    const formData = {
                        panne_type_id: panneTypeSelect?.value || '',
                        location_type: locationTypeInput?.value || '',
                        room_id: roomDropdown?.value || '',
                        maintenance_area_id: areaDropdown?.value || '',
                        description: descriptionTextarea?.value || '',
                        criticality: criticalitySelect?.value || '',
                    };
                    sessionStorage.setItem(CONFIG.FORM_STORAGE_KEY, JSON.stringify(formData));
                } catch (e) {
                    console.error('Erreur lors de la sauvegarde du formulaire:', e);
                }
            }

            /**
             * Restaure l'état du formulaire depuis sessionStorage
             */
            function restoreFormState() {
                try {
                    const stored = sessionStorage.getItem(CONFIG.FORM_STORAGE_KEY);
                    if (!stored) return;
                    
                    const formData = JSON.parse(stored);

                    if (panneTypeSelect && formData.panne_type_id) {
                        panneTypeSelect.value = formData.panne_type_id;
                        panneTypeSelect.dispatchEvent(new Event('change'));
                    }
                    if (roomDropdown && formData.room_id) roomDropdown.value = formData.room_id;
                    if (areaDropdown && formData.maintenance_area_id) areaDropdown.value = formData.maintenance_area_id;
                    if (locationTypeInput && formData.location_type) locationTypeInput.value = formData.location_type;
                    if (descriptionTextarea && formData.description) {
                        descriptionTextarea.value = formData.description;
                        updateCharCount();
                    }
                    if (criticalitySelect && formData.criticality) criticalitySelect.value = formData.criticality;
                    
                    // Mettre à jour l'affichage de la localisation
                    updateLocationDisplay();
                } catch (e) {
                    console.error('Erreur lors de la restauration du formulaire:', e);
                }
            }

            /**
             * Nettoie le sessionStorage
             */
            function clearFormStorage() {
                sessionStorage.removeItem(CONFIG.IMAGE_STORAGE_KEY);
                sessionStorage.removeItem(CONFIG.FORM_STORAGE_KEY);
            }

            // ============================================
            // FONCTIONS DE GESTION DE LA LOCALISATION
            // ============================================
            
            /**
             * Met à jour l'affichage de la localisation sélectionnée
             */
            function updateLocationDisplay() {
                const roomValue = roomDropdown?.value;
                const areaValue = areaDropdown?.value;
                
                // Cas 1 : Les deux sont sélectionnés (erreur)
                if (roomValue && areaValue) {
                    locationAlert.classList.add('d-none');
                    locationError.classList.remove('d-none');
                    return;
                }
                
                // Cas 2 : Chambre sélectionnée
                if (roomValue) {
                    const roomText = roomDropdown.options[roomDropdown.selectedIndex].text;
                    locationText.innerHTML = `<i class="bi bi-door-closed me-1"></i>Chambre : <strong>${roomText}</strong>`;
                    locationAlert.classList.remove('d-none');
                    locationError.classList.add('d-none');
                    return;
                }
                
                // Cas 3 : Espace sélectionné
                if (areaValue) {
                    const areaText = areaDropdown.options[areaDropdown.selectedIndex].text;
                    locationText.innerHTML = `<i class="bi bi-building me-1"></i>Espace : <strong>${areaText}</strong>`;
                    locationAlert.classList.remove('d-none');
                    locationError.classList.add('d-none');
                    return;
                }
                
                // Cas 4 : Aucune sélection
                locationAlert.classList.add('d-none');
                locationError.classList.add('d-none');
            }

            /**
             * Gère le changement de sélection de localisation
             */
            function handleLocationChange(changedDropdown) {
                if (changedDropdown === roomDropdown && roomDropdown.value) {
                    // Si chambre sélectionnée, vider l'espace
                    if (areaDropdown) areaDropdown.value = '';
                    // Définir location_type à "room"
                    if (locationTypeInput) locationTypeInput.value = 'room';
                } else if (changedDropdown === areaDropdown && areaDropdown.value) {
                    // Si espace sélectionné, vider la chambre
                    if (roomDropdown) roomDropdown.value = '';
                    // Définir location_type à "area"
                    if (locationTypeInput) locationTypeInput.value = 'area';
                } else {
                    // Aucune sélection
                    if (locationTypeInput) locationTypeInput.value = '';
                }
                
                updateLocationDisplay();
                saveFormState();
            }

            // ============================================
            // FONCTIONS DE GESTION DE L'IMAGE
            // ============================================
            
            /**
             * Valide le fichier image
             */
            function validateImageFile(file) {
                if (!file) return { valid: false, error: 'Aucun fichier sélectionné' };
                
                if (!CONFIG.ALLOWED_IMAGE_TYPES.includes(file.type)) {
                    return { valid: false, error: 'Format non accepté. Utilisez JPG, PNG ou WEBP.' };
                }
                
                if (file.size > CONFIG.MAX_IMAGE_SIZE) {
                    return { valid: false, error: 'La photo est trop volumineuse (max 5MB).' };
                }
                
                return { valid: true };
            }

            /**
             * Sauvegarde l'image dans sessionStorage
             */
            function saveImageToStorage(file) {
                if (!file) {
                    sessionStorage.removeItem(CONFIG.IMAGE_STORAGE_KEY);
                    return;
                }
                
                const validation = validateImageFile(file);
                if (!validation.valid) {
                    alert(validation.error);
                    clearImage();
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(e) {
                    try {
                        const data = {
                            name: file.name,
                            type: file.type,
                            size: file.size,
                            dataUrl: e.target.result
                        };
                        sessionStorage.setItem(CONFIG.IMAGE_STORAGE_KEY, JSON.stringify(data));
                    } catch (error) {
                        console.error('Erreur lors de la sauvegarde de la photo:', error);
                        alert('La photo est trop volumineuse pour être sauvegardée.');
                    }
                };
                reader.onerror = function() {
                    console.error('Erreur lors de la lecture du fichier');
                    alert('Erreur lors de la lecture de la photo.');
                };
                reader.readAsDataURL(file);
            }

            /**
             * Restaure l'image depuis sessionStorage
             */
            async function restoreImageFromStorage() {
                try {
                    const stored = sessionStorage.getItem(CONFIG.IMAGE_STORAGE_KEY);
                    if (!stored) return null;
                    
                    const data = JSON.parse(stored);
                    if (!data?.dataUrl) return null;
                    
                    const response = await fetch(data.dataUrl);
                    const blob = await response.blob();
                    return new File([blob], data.name, { type: data.type });
                } catch (e) {
                    console.error('Erreur de restauration de l\'image:', e);
                    return null;
                }
            }

            /**
             * Charge l'image restaurée dans l'input
             */
            async function loadRestoredImage() {
                const file = await restoreImageFromStorage();
                if (file && imageInput) {
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);
                    imageInput.files = dataTransfer.files;
                    updateImagePreview(file);
                }
            }

            /**
             * Met à jour l'aperçu de l'image
             */
            function updateImagePreview(file) {
                if (!imagePreview || !imagePreviewImg || !imageName) return;
                
                imageName.value = file ? file.name : 'Aucune photo choisie';
                
                if (file) {
                    const objectUrl = URL.createObjectURL(file);
                    imagePreviewImg.src = objectUrl;
                    imagePreview.classList.remove('d-none');
                    clearBtn.classList.remove('d-none');
                    
                    // Libérer l'ancien URL après chargement
                    imagePreviewImg.onload = function() {
                        URL.revokeObjectURL(objectUrl);
                    };
                } else {
                    clearImage();
                }
            }

            /**
             * Efface l'image et son aperçu
             */
            function clearImage() {
                if (imageInput) imageInput.value = '';
                if (cameraInput) cameraInput.value = '';
                if (imageName) imageName.value = 'Aucune photo choisie';
                if (imagePreviewImg) imagePreviewImg.src = '';
                if (imagePreview) imagePreview.classList.add('d-none');
                if (clearBtn) clearBtn.classList.add('d-none');
                sessionStorage.removeItem(CONFIG.IMAGE_STORAGE_KEY);
            }

            // ============================================
            // COMPTEUR DE CARACTÈRES
            // ============================================
            
            /**
             * Met à jour le compteur de caractères
             */
            function updateCharCount() {
                if (descriptionTextarea && charCount) {
                    const count = descriptionTextarea.value.length;
                    charCount.textContent = count;
                    
                    // Changer la couleur selon le remplissage
                    if (count > CONFIG.CHAR_LIMIT * 0.9) {
                        charCount.classList.add('text-danger');
                        charCount.classList.remove('text-warning', 'text-muted');
                    } else if (count > CONFIG.CHAR_LIMIT * 0.7) {
                        charCount.classList.add('text-warning');
                        charCount.classList.remove('text-danger', 'text-muted');
                    } else {
                        charCount.classList.add('text-muted');
                        charCount.classList.remove('text-danger', 'text-warning');
                    }
                }
            }

            // ============================================
            // VALIDATION DU FORMULAIRE
            // ============================================
            
            /**
             * Valide le formulaire avant soumission
             */
            function validateForm() {
                const roomValue = roomDropdown?.value;
                const areaValue = areaDropdown?.value;
                const locationTypeValue = locationTypeInput?.value;
                
                // Vérifier le type de panne
                if (!panneTypeSelect?.value) {
                    alert('Veuillez sélectionner un type de panne.');
                    panneTypeSelect?.focus();
                    return false;
                }
                
                // Vérifier qu'au moins une localisation est sélectionnée
                if (!roomValue && !areaValue) {
                    alert('Veuillez sélectionner une chambre OU un espace.');
                    roomDropdown?.focus();
                    return false;
                }
                
                // Vérifier que les deux ne sont pas sélectionnés
                if (roomValue && areaValue) {
                    alert('Veuillez sélectionner une chambre OU un espace, pas les deux.');
                    roomDropdown?.focus();
                    return false;
                }
                
                // Vérifier que location_type est défini
                if (!locationTypeValue) {
                    alert('Erreur: Le type de localisation n\'est pas défini.');
                    return false;
                }
                
                // Vérifier la description
                if (!descriptionTextarea?.value.trim()) {
                    alert('Veuillez décrire la panne.');
                    descriptionTextarea?.focus();
                    return false;
                }
                
                // Vérifier la criticité
                if (!criticalitySelect?.value) {
                    alert('Veuillez sélectionner un niveau de criticité de la panne.');
                    criticalitySelect?.focus();
                    return false;
                }
                
                return true;
            }

            /**
             * Affiche/masque l'indicateur de chargement
             */
            function toggleLoadingState(isLoading) {
                if (submitBtn) {
                    submitBtn.disabled = isLoading;
                    if (isLoading) {
                        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enregistrement...';
                    } else {
                        submitBtn.innerHTML = '<i class="bi bi-check-circle me-1"></i>Enregistrer le signalement';
                    }
                }
                
                if (loadingIndicator) {
                    if (isLoading) {
                        loadingIndicator.classList.remove('d-none');
                    } else {
                        loadingIndicator.classList.add('d-none');
                    }
                }
            }

            // ============================================
            // ÉVÉNEMENTS
            // ============================================
            
            // Événements liés à l'image
            if (browseBtn) {
                browseBtn.addEventListener('click', () => imageInput?.click());
            }

            if (cameraBtn) {
                cameraBtn.addEventListener('click', () => cameraInput?.click());
            }
            
            if (clearBtn) {
                clearBtn.addEventListener('click', clearImage);
            }
            
            if (imageInput) {
                imageInput.addEventListener('change', function() {
                    const file = this.files[0];
                    if (file) {
                        const validation = validateImageFile(file);
                        if (!validation.valid) {
                            alert(validation.error);
                            clearImage();
                            return;
                        }
                        updateImagePreview(file);
                        saveImageToStorage(file);
                    } else {
                        clearImage();
                    }
                });
            }

            if (cameraInput) {
                cameraInput.addEventListener('change', function() {
                    const file = this.files[0];
                    if (!file) {
                        return;
                    }

                    const validation = validateImageFile(file);
                    if (!validation.valid) {
                        alert(validation.error);
                        clearImage();
                        return;
                    }

                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);
                    if (imageInput) {
                        imageInput.files = dataTransfer.files;
                    }

                    updateImagePreview(file);
                    saveImageToStorage(file);
                });
            }

            // Événement de changement de type de panne
            if (panneTypeSelect && panneCategoryIdInput) {
                panneTypeSelect.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];
                    panneCategoryIdInput.value = selectedOption?.getAttribute('data-category') || '';
                    saveFormState();
                });
            }

            // Événements de localisation - Gestion exclusive
            if (roomDropdown) {
                roomDropdown.addEventListener('change', function() {
                    handleLocationChange(this);
                });
            }
            
            if (areaDropdown) {
                areaDropdown.addEventListener('change', function() {
                    handleLocationChange(this);
                });
            }

            // Événement criticité
            if (criticalitySelect) {
                criticalitySelect.addEventListener('change', saveFormState);
            }

            // Événement du compteur de caractères
            if (descriptionTextarea) {
                descriptionTextarea.addEventListener('input', function() {
                    updateCharCount();
                    saveFormState();
                });
            }

            // Événement de soumission du formulaire
            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    if (!validateForm()) {
                        return false;
                    }
                    
                    toggleLoadingState(true);
                    
                    // Soumettre le formulaire
                    this.submit();
                    
                    // Nettoyer le storage après un délai
                    setTimeout(clearFormStorage, 500);
                });
            }

            // ============================================
            // INITIALISATION
            // ============================================
            
            // Restaurer l'état du formulaire
            restoreFormState();
            
            // Restaurer l'image
            loadRestoredImage();
            
            // Initialiser l'affichage de la localisation
            updateLocationDisplay();
            
            // Initialiser le compteur de caractères
            updateCharCount();
            
            // Déclencher l'événement change pour le type de panne si déjà sélectionné
            if (panneTypeSelect?.value) {
                panneTypeSelect.dispatchEvent(new Event('change'));
            }
            
            // Si une chambre ou un espace est déjà sélectionné au chargement, mettre à jour location_type
            if (roomDropdown?.value && locationTypeInput) {
                locationTypeInput.value = 'room';
            } else if (areaDropdown?.value && locationTypeInput) {
                locationTypeInput.value = 'area';
            }
        });
    })();
    </script>
    @endpush
</x-app-layout>