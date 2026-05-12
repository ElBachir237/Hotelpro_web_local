@auth
    <div class="d-flex align-items-center gap-1 flex-wrap">
        {{-- Notifications --}}
        @if(Route::has('notifications.index'))
            <div class="position-relative me-1">
                <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-light border p-0 px-1" style="height: 18px; width: 22px;" title="Notifications">
                    <i class="bi bi-bell" style="font-size: 0.7rem;"></i>
                </a>
            </div>
        @endif

        {{-- Langue --}}
        <div class="dropdown">
            <button class="btn btn-sm btn-light border dropdown-toggle p-0 px-1 d-flex align-items-center" style="height: 18px; font-size: 0.6rem;" type="button" id="localeDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="Langue">
                <i class="bi bi-globe2" style="font-size: 0.65rem;"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="localeDropdown">
                @foreach(config('app.supported_locales', ['fr', 'en']) as $loc)
                    <li>
                        <a class="dropdown-item {{ app()->getLocale() === $loc ? 'active' : '' }}" href="{{ route('locale.switch', $loc) }}">
                            {{ $loc === 'fr' ? 'Français' : 'English' }}
                            @if(app()->getLocale() === $loc)<i class="bi bi-check-lg ms-2 text-success"></i>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Profil utilisateur --}}
        <div class="dropdown">
            <button class="btn btn-sm btn-light border dropdown-toggle p-0 px-1 d-flex align-items-center" style="height: 18px; font-size: 0.55rem;" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="rounded bg-primary text-white px-1" style="font-size: 0.5rem;">{{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 2)) }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><h6 class="dropdown-header small">{{ auth()->user()->name }}</h6></li>
                <li><a class="dropdown-item small" href="{{ route('profile.edit') }}"><i class="bi bi-person me-1"></i>Profil</a></li>
                @if(Route::has('sessions.index'))
                    <li><a class="dropdown-item small" href="{{ route('sessions.index') }}"><i class="bi bi-shield-check me-1"></i>Sessions</a></li>
                @endif
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item small"><i class="bi bi-box-arrow-right me-1"></i>Déconnexion</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
@endauth
