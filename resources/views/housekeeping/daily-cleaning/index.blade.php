<x-app-layout>
    <x-slot name="header">Nettoyage en séjour</x-slot>

    <div class="mb-4">
        <a href="{{ route('housekeeping.rooms.index') }}" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Chambres post départ</a>
        <h4 class="mb-0"><i class="bi bi-brush me-2"></i>Passage en séjour ({{ now()->translatedFormat('d/m/Y') }})</h4>
        <p class="text-muted small mb-0">{{ $hotel->name }} – Chambres occupées à nettoyer aujourd'hui</p>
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

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @if($rooms->isEmpty())
                <p class="text-muted text-center py-4 mb-0">Aucune chambre occupée aujourd'hui.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Chambre</th>
                                <th>Type</th>
                                <th>Étage</th>
                                <th>Passage du jour</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rooms as $room)
                                @php
                                    $task = $inStayTasksByRoom->get($room->id);
                                    $status = $task ? $task->status : null;
                                @endphp
                                <tr>
                                    <td><strong>{{ $room->room_number }}</strong></td>
                                    <td>{{ $room->roomType->name ?? '-' }}</td>
                                    <td>{{ $room->floor ?? '-' }}</td>
                                    <td>
                                        @if($status === 'in_progress')
                                            <span class="badge bg-info">En cours</span>
                                        @elseif($status === 'done')
                                            <span class="badge bg-success">Terminé</span>
                                            @if($task && $task->completed_at)
                                                <small class="text-muted d-block">{{ $task->completed_at->format('H:i') }}</small>
                                            @endif
                                        @else
                                            <span class="badge bg-secondary">À faire</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($status === 'in_progress')
                                            <form action="{{ route('housekeeping.rooms.complete-in-stay-cleaning', $room) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm">Terminer passage</button>
                                            </form>
                                        @elseif($status !== 'done')
                                            <form action="{{ route('housekeeping.rooms.start-in-stay-cleaning', $room) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-sm">Démarrer passage</button>
                                            </form>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
