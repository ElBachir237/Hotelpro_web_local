<x-app-layout>
    <x-slot name="header">Chambres à nettoyer (Version de Secours)</x-slot>

    <div class="alert alert-warning">
        <strong>Mode de secours activé :</strong> Si vous voyez cette page, le problème de 404 est lié aux middlewares de rôles/accès hôtel de l'ancienne route.
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-0"><i class="bi bi-door-open me-2"></i>Chambres à nettoyer</h4>
            <p class="text-muted small mb-0">{{ $hotel->name }}</p>
        </div>
    </div>

    @include('housekeeping.rooms.partials.grid')

</x-app-layout>
