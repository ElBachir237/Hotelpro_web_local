@if($pendingCollections->count() > 0)
    <div class="table-responsive">
        <table class="table table-sm table-hover table-striped align-middle mb-0 app-table" aria-label="Collectes en attente">
            <thead class="table-light">
                <tr>
                    <th scope="col"><i class="bi bi-door-open me-1 text-muted"></i>Chambre</th>
                    <th scope="col"><i class="bi bi-calendar-event me-1 text-muted"></i>Date / Heure</th>
                    <th scope="col"><i class="bi bi-person me-1 text-muted"></i>Collecté par</th>
                    <th scope="col" class="text-end" style="width: 140px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pendingCollections as $c)
                    <tr>
                        <td><strong>{{ $c->room->room_number }}</strong> <span class="text-muted">{{ $c->room->roomType->name ?? '-' }}</span></td>
                        <td>{{ $c->collected_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $c->collectedByUser->name ?? '-' }}</td>
                        <td class="text-end">
                            <a href="{{ route('laundry.collections.show', $c) }}" class="btn btn-sm btn-primary">Saisir quantités</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <x-super.empty-table
        icon="bi-inbox"
        title="Aucune collecte en attente"
        message="Les collectes sont créées automatiquement à chaque fin de nettoyage de chambre (si le module est activé)."
    />
@endif
