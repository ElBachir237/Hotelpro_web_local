<x-app-layout>
    <x-slot name="header">Linge client – Dépôt (trouvé en chambre)</x-slot>

    <div class="mb-4">
        <h4 class="mb-0"><i class="bi bi-basket me-2"></i>Enregistrer un dépôt de linge client</h4>
        <p class="text-muted small mb-0">{{ $hotel->name }} – Linge trouvé en chambre, à récupérer par la buanderie</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Nouveau dépôt – Linge client trouvé en chambre</h5>
            <a href="{{ route('housekeeping.client-linen.index') }}" class="btn btn-outline-secondary btn-sm">Retour à la liste</a>
        </div>
        <div class="card-body">
            <form action="{{ route('housekeeping.client-linen.store') }}" method="POST" id="clientLinenForm">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Chambre <span class="text-danger">*</span></label>
                        <select name="room_id" class="form-select" required>
                            <option value="">— Choisir une chambre —</option>
                            @foreach($rooms as $r)
                                <option value="{{ $r->id }}" {{ old('room_id') == $r->id ? 'selected' : '' }}>
                                    Chambre {{ $r->room_number }}@if($r->floor) – Étage {{ $r->floor }}@endif
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Chambre où le linge a été trouvé ou concernée</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nom du client (optionnel)</label>
                        <input type="text" name="client_name" class="form-control" value="{{ old('client_name') }}" placeholder="Ex: M. Dupont" maxlength="255">
                        <small class="text-muted">Si connu (ancien occupant, client actuel…)</small>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Linge – types et quantités <span class="text-danger">*</span></label>
                        @if($itemTypes->isEmpty())
                            <p class="text-warning mb-0"><i class="bi bi-exclamation-triangle me-1"></i>Aucun type de linge défini pour cet hôtel. Les types se créent dans l’interface buanderie ; demandez à un responsable de les configurer.</p>
                        @else
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small">Choisissez un type et la quantité, puis ajoutez d’autres lignes si besoin. Un même type peut apparaître au maximum 2 fois.</span>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddLine">
                                    <i class="bi bi-plus-circle me-1"></i>Ajouter une ligne
                                </button>
                            </div>
                            <div id="linesContainer" class="border rounded p-2 bg-light" style="max-height: 320px; overflow-y: auto;">
                                <small class="text-muted" id="linesPlaceholder">Aucune ligne. Cliquez sur « Ajouter une ligne ».</small>
                            </div>
                        @endif
                    </div>
                    <div class="col-12">
                        <label class="form-label">Notes (optionnel)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Emplacement dans la chambre, état, remarques…">{{ old('notes') }}</textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary" {{ $itemTypes->isEmpty() ? 'disabled' : '' }}><i class="bi bi-check-lg me-1"></i>Enregistrer le dépôt</button>
                        <a href="{{ route('housekeeping.dashboard') }}" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <p class="text-muted small mt-3">
        <i class="bi bi-info-circle me-1"></i>La buanderie sera notifiée et retrouvera ce linge dans la liste « Linge client – Chambre ». Le client pourra le récupérer via la réception une fois traité.
    </p>

    @if(!$itemTypes->isEmpty())
    <script>
    (function() {
        const MAX_PER_TYPE = 2;
        const itemTypes = @json($itemTypes->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'code' => $t->code])->values());
        let lineIndex = 0;
        const container = document.getElementById('linesContainer');
        const placeholder = document.getElementById('linesPlaceholder');
        const btnAdd = document.getElementById('btnAddLine');

        function countTypeUsage(typeId) {
            let count = 0;
            container.querySelectorAll('select[name^="lines["][name*="[laundry_item_type_id]"]').forEach(function(sel) {
                if (sel.value === String(typeId)) count++;
            });
            return count;
        }

        function buildTypeOptions(selectedId) {
            let html = '<option value="">— Choisir un type —</option>';
            itemTypes.forEach(function(t) {
                const usage = countTypeUsage(t.id);
                const disabled = usage >= MAX_PER_TYPE && String(t.id) !== String(selectedId);
                const label = t.name + (t.code ? ' (' + t.code + ')' : '');
                html += '<option value="' + t.id + '"' + (String(t.id) === String(selectedId) ? ' selected' : '') + (disabled ? ' disabled' : '') + '>' + label + (disabled ? ' (max ' + MAX_PER_TYPE + ')' : '') + '</option>';
            });
            return html;
        }

        function addLine(initialTypeId, initialQty) {
            if (placeholder && placeholder.parentNode) {
                placeholder.remove();
            }
            const row = document.createElement('div');
            row.className = 'line-item mb-2 p-2 bg-white rounded border';
            row.dataset.lineIndex = lineIndex;
            const typeId = initialTypeId != null ? initialTypeId : '';
            const qty = initialQty != null ? initialQty : 1;
            row.innerHTML = '<div class="row align-items-center g-2">' +
                '<div class="col-md-6">' +
                '<select name="lines[' + lineIndex + '][laundry_item_type_id]" class="form-select form-select-sm line-type-select" required>' + buildTypeOptions(typeId) + '</select>' +
                '</div>' +
                '<div class="col-md-3">' +
                '<label class="form-label small mb-0">Quantité</label>' +
                '<input type="number" name="lines[' + lineIndex + '][quantity]" class="form-control form-control-sm" value="' + qty + '" min="1" required>' +
                '</div>' +
                '<div class="col-md-2 text-end">' +
                '<button type="button" class="btn btn-sm btn-outline-danger btn-remove-line" title="Supprimer cette ligne"><i class="bi bi-x"></i></button>' +
                '</div>' +
                '</div>';
            container.appendChild(row);
            row.querySelector('.line-type-select').addEventListener('change', function() {
                container.querySelectorAll('.line-type-select').forEach(function(s) {
                    const currentVal = s.value;
                    s.innerHTML = buildTypeOptions(currentVal);
                });
            });
            row.querySelector('.btn-remove-line').addEventListener('click', function() {
                row.remove();
                if (container.children.length === 0) {
                    container.appendChild(placeholder);
                } else {
                    container.querySelectorAll('.line-type-select').forEach(function(s) {
                        const v = s.value;
                        s.innerHTML = buildTypeOptions(v);
                    });
                }
            });
            lineIndex++;
        }

        btnAdd.addEventListener('click', function() {
            addLine();
        });

        @if(old('lines') && is_array(old('lines')))
            @foreach(old('lines') as $idx => $line)
                @if(!empty($line['laundry_item_type_id']) && (int)($line['quantity'] ?? 0) > 0)
                    addLine({{ (int)$line['laundry_item_type_id'] }}, {{ (int)($line['quantity'] ?? 1) }});
                @endif
            @endforeach
        @endif
        if (container.querySelector('.line-item') === null) {
            addLine();
        }
    })();
    </script>
    @endif
</x-app-layout>
