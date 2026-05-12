@if(isset($pannesRecentes) && $pannesRecentes->count() > 0)
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Localisation</th>
                    <th>Type / Catégorie</th>
                    <th>Niveau de criticité</th>
                    <th>Description</th>
                    <th>Photo</th>
                    <th>Signalé par</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($pannesRecentes as $panne)
                    <tr>
                        <td>{{ $panne->location_label }}</td>
                        <td>
                            <span class="fw-medium">{{ $panne->panneType->name ?? '-' }}</span>
                            <br><span class="text-muted small">{{ $panne->panneCategory->name ?? '-' }}</span>
                        </td>
                        <td>
                            @php
                                $critClass = match($panne->criticality ?? \App\Models\Panne::CRITICALITY_IMPORTANT) {
                                    'urgent' => 'bg-danger',
                                    'important' => 'bg-warning text-dark',
                                    default => 'bg-secondary',
                                };
                            @endphp
                            <span class="badge {{ $critClass }}">{{ $panne->criticality_label }}</span>
                        </td>
                        <td>{{ \Str::limit($panne->description, 50) }}</td>
                        <td>
                            @if($panne->photos->isNotEmpty())
                                <span class="badge bg-secondary">{{ $panne->photos->count() }}</span>
                            @else
                                <span class="text-muted small">Aucune</span>
                            @endif
                        </td>
                        <td>{{ $panne->reporter->name ?? '-' }}</td>
                        <td>{{ $panne->reported_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <a href="{{ route('maintenance.pannes.show', $panne) }}" class="btn btn-sm btn-outline-primary">Détail</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="text-muted small mt-3 mb-0">
        <a href="{{ route('maintenance.pannes.index') }}">Voir la liste complète des pannes</a>
    </p>
@else
    <p class="text-muted text-center py-4 mb-0">
        Aucune panne enregistrée.
        <a href="{{ route('maintenance.pannes.create') }}">Signaler une panne</a>
    </p>
@endif
