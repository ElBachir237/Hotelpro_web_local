@php $prefix = $context['areasRoutePrefix'] ?? 'maintenance.areas'; @endphp
<x-app-layout>
    <x-slot name="header">Ajouter un espace – {{ $categoryLabel }}</x-slot>

    <div class="mb-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route($prefix . '.index') }}">Espaces</a></li>
                <li class="breadcrumb-item"><a href="{{ route($prefix . '.category', $category) }}">{{ $categoryLabel }}</a></li>
                <li class="breadcrumb-item active">Ajouter</li>
            </ol>
        </nav>
        <h4 class="mb-0 d-flex align-items-center">
            <i class="bi bi-plus-circle-fill me-2 text-primary"></i>
            Nouvel espace – {{ $categoryLabel }}
        </h4>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route($prefix . '.store', $category) }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-md-8">
                <!-- Identification -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-transparent fw-bold"><i class="bi bi-info-circle me-2"></i>Identification</div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label fw-semibold">Nom de l'espace <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="{{ old('name') }}" required placeholder="Ex: Piscine extérieure, Bar Rooftop...">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-semibold">Code / Référence</label>
                                <input type="text" name="code" class="form-control" value="{{ old('code') }}" placeholder="Auto-généré si vide">
                            </div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Détails utiles : superficie, équipements...">{{ old('description') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Localisation -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-transparent fw-bold"><i class="bi bi-geo-alt me-2"></i>Localisation</div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-semibold">Étage / Niveau <span class="text-danger">*</span></label>
                                <input type="text" name="floor" class="form-control" value="{{ old('floor') }}" required placeholder="RDC, 1er, S-Sol...">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-semibold">Bâtiment / Aile</label>
                                <input type="text" name="building" class="form-control" value="{{ old('building') }}" placeholder="Aile Est, Bâtiment B...">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-semibold">Zone / Secteur</label>
                                <input type="text" name="zone" class="form-control" value="{{ old('zone') }}" placeholder="Côté jardin, Zone fumeurs...">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Paramètres par défaut -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-transparent fw-bold"><i class="bi bi-tools me-2"></i>Configuration Maintenance</div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Catégorie de panne par défaut</label>
                                <select name="panne_category_id" class="form-select">
                                    <option value="">-- Aucune --</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ old('panne_category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Type de panne par défaut</label>
                                <select name="panne_type_id" class="form-select">
                                    <option value="">-- Aucun --</option>
                                    @foreach($types as $t)
                                        <option value="{{ $t->id }}" data-category="{{ $t->panne_category_id }}" {{ old('panne_type_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <!-- Media -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-transparent fw-bold"><i class="bi bi-camera me-2"></i>Photo / Plan</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Image de l'espace</label>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                            <small class="text-muted">JPG, PNG. Max 5 Mo.</small>
                        </div>
                    </div>
                </div>

                <!-- Système -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-transparent fw-bold"><i class="bi bi-gear me-2"></i>Paramètres système</div>
                    <div class="card-body">
                        <div class="mb-3 form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="is_active">Espace actif</label>
                            <br><small class="text-muted">Désactiver pour masquer cet espace des signalements.</small>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Ordre d'affichage</label>
                            <input type="number" name="display_order" class="form-control" value="{{ old('display_order', '0') }}" min="0">
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-lg me-2"></i>Enregistrer l'espace</button>
                    <a href="{{ route($prefix . '.category', $category) }}" class="btn btn-outline-secondary">Annuler</a>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
