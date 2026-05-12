<x-app-layout>
    <x-slot name="header">Modifier le point de checklist</x-slot>

    <div class="mb-4">
        <a href="{{ route('hotel.checklist-templates.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form action="{{ route('hotel.checklist-templates.update', $checklistTemplate) }}" method="post">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Type de chambre <span class="text-danger">*</span></label>
                        <select name="room_type_id" class="form-select @error('room_type_id') is-invalid @enderror" required>
                            @foreach($roomTypes as $rt)
                                <option value="{{ $rt->id }}" @selected(old('room_type_id', $checklistTemplate->room_type_id) == $rt->id)>{{ $rt->name }}</option>
                            @endforeach
                        </select>
                        @error('room_type_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label">Libellé du point <span class="text-danger">*</span></label>
                        <input type="text" name="label" class="form-control @error('label') is-invalid @enderror" value="{{ old('label', $checklistTemplate->label) }}" required maxlength="255">
                        @error('label')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ordre d'affichage</label>
                        <input type="number" name="display_order" class="form-control @error('display_order') is-invalid @enderror" value="{{ old('display_order', $checklistTemplate->display_order) }}" min="0">
                        @error('display_order')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" name="is_mandatory" value="1" class="form-check-input" id="is_mandatory" @checked(old('is_mandatory', $checklistTemplate->is_mandatory))>
                            <label class="form-check-label" for="is_mandatory">Obligatoire</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" name="can_add_note" value="1" class="form-check-input" id="can_add_note" @checked(old('can_add_note', $checklistTemplate->can_add_note))>
                            <label class="form-check-label" for="can_add_note">L'agent peut ajouter une note</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" name="active" value="1" class="form-check-input" id="active" @checked(old('active', $checklistTemplate->active))>
                            <label class="form-check-label" for="active">Actif</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                        <a href="{{ route('hotel.checklist-templates.index') }}" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
