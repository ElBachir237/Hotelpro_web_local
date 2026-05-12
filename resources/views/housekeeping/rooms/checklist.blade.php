<x-app-layout>
    <x-slot name="header">Checklist – Chambre {{ $room->room_number }}</x-slot>

    <div class="mb-4">
        <a href="{{ route('housekeeping.rooms.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Retour aux chambres</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent">
            <h5 class="mb-0">Chambre {{ $room->room_number }} – {{ $room->roomType->name ?? '–' }}</h5>
            <p class="text-muted small mb-0 mt-1">Cochez chaque point après contrôle. Enregistrez puis terminez le nettoyage.</p>
        </div>
        <div class="card-body">
            @if(!$roomChecklist)
                <p class="text-muted">Aucune checklist pour cette chambre.</p>
                <a href="{{ route('housekeeping.rooms.index') }}" class="btn btn-outline-secondary">Retour</a>
            @else
                <form action="{{ route('housekeeping.rooms.update-checklist', $room) }}" method="POST">
                    @csrf
                    @php
                        $items = $roomChecklist->itemResults->sortBy(function ($r) { return $r->checklistTemplate->display_order ?? 99; });
                    @endphp
                    <ul class="list-group list-group-flush mb-4">
                        @foreach($items as $result)
                            @php $tpl = $result->checklistTemplate; @endphp
                            <li class="list-group-item d-flex align-items-start">
                                <div class="form-check me-2 mt-1">
                                    <input type="hidden" name="items[{{ $tpl->id }}][checked]" value="0">
                                    <input class="form-check-input" type="checkbox" name="items[{{ $tpl->id }}][checked]" value="1" id="item-{{ $result->id }}" {{ $result->checked ? 'checked' : '' }}>
                                    <label class="form-check-label" for="item-{{ $result->id }}">
                                        {{ $tpl->label }}
                                        @if($tpl->is_mandatory)
                                            <span class="text-danger">*</span>
                                        @endif
                                    </label>
                                </div>
                                @if($tpl->can_add_note)
                                    <div class="ms-auto flex-grow-1" style="max-width: 280px;">
                                        <input type="text" name="items[{{ $tpl->id }}][note]" class="form-control form-control-sm" placeholder="Note (optionnel)" value="{{ old('items.'.$tpl->id.'.note', $result->note) }}">
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="submit" class="btn btn-primary">Enregistrer la checklist</button>
                        <form action="{{ route('housekeeping.rooms.complete-cleaning', $room) }}" method="POST" class="d-inline" onsubmit="return confirm('Terminer le nettoyage de cette chambre ?');">
                            @csrf
                            <button type="submit" class="btn btn-success">Terminer le nettoyage</button>
                        </form>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
