<x-app-layout>
    <x-slot name="header">Chambres</x-slot>

    <div class="alert alert-success mb-3">
        <strong>Page principale Chambres.</strong> Vous êtes dans la zone Housekeeping. Route : <code>/housekeeping/chambres</code>.
    </div>
    <p class="text-muted mb-3">Cette page remplace temporairement la liste « Chambres à nettoyer » (<code>/housekeeping/rooms</code>) le temps des corrections.</p>
    <a href="{{ route('housekeeping.dashboard') }}" class="btn btn-outline-secondary">Tableau de bord</a>
</x-app-layout>
