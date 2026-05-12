<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'HotelPro') }}</title>

    <!-- PWA Manifest -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#1e40af">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Hotel Pro">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.jpg') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Dark mode -->
    <script>
        if (localStorage.getItem('theme') === 'dark' ||
            (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>

    <style>
        [x-cloak] { display: none !important; }
        .sidebar-link {
            @apply flex items-center space-x-3 px-3 py-2 text-sm font-medium text-primary-100 dark:text-gray-300 rounded-lg hover:bg-primary-800 dark:hover:bg-gray-700 transition-colors duration-200;
        }
        .sidebar-link svg {
            @apply h-5 w-5 flex-shrink-0;
        }
    </style>
</head>
<body class="h-full bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100 font-sans antialiased">
    <div class="min-h-full flex">
        <!-- Sidebar -->
        <div id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-primary-900 dark:bg-gray-800 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
            <div class="flex flex-col h-full">
                <!-- Sidebar Header -->
                <div class="flex items-center justify-between h-16 px-4 border-b border-primary-800 dark:border-gray-700">
                    <div class="flex items-center space-x-3">
                        <img src="{{ asset('images/logo.jpg') }}" alt="HotelPro Logo" class="h-8 w-8 rounded">
                        <span class="text-lg font-bold text-primary-100 dark:text-gray-100 font-serif">HotelPro</span>
                    </div>
                    <button id="sidebar-toggle" class="lg:hidden text-primary-100 dark:text-gray-100 hover:bg-primary-800 dark:hover:bg-gray-700 p-1 rounded">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Sidebar Menu -->
                <nav class="flex-1 px-2 py-4 space-y-1 overflow-y-auto scrollbar-hide">
                    <ul class="space-y-1">
                        <li>
                            <a href="{{ route('dashboard') }}" class="sidebar-link">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5a2 2 0 012-2h4a2 2 0 012 2v2H8V5z" />
                                </svg>
                                <span>Tableau de bord</span>
                            </a>
                        </li>

                        @auth
                            @if(auth()->user()->hasRole('super-admin'))
                                <!-- Super Admin Menu -->
                                <li class="pt-4">
                                    <div class="px-3 py-2 text-xs font-semibold text-primary-200 dark:text-gray-300 uppercase tracking-wider">
                                        Hôtels
                                    </div>
                                </li>
                                <li><a href="{{ route('super.hotels.index') }}" class="sidebar-link"><span>Liste des hôtels</span></a></li>
                                <li><a href="{{ route('super.notifications.index') }}" class="sidebar-link"><span>Notifications client</span></a></li>
                                <li><a href="{{ route('super.modules.index') }}" class="sidebar-link"><span>Activation des modules</span></a></li>
                                <li><a href="{{ route('super.hotel-data.index') }}" class="sidebar-link"><span>Données des hôtels</span></a></li>
                                <li><a href="{{ route('super.database.index') }}" class="sidebar-link"><span>Gestion globale BD</span></a></li>
                                <li><a href="{{ route('super.reservations.index') }}" class="sidebar-link"><span>Enregistrements</span></a></li>

                                <li class="pt-4">
                                    <div class="px-3 py-2 text-xs font-semibold text-primary-200 dark:text-gray-300 uppercase tracking-wider">
                                        Utilisateurs
                                    </div>
                                </li>
                                <li><a href="{{ route('super.users.index') }}" class="sidebar-link"><span>Gestion utilisateurs</span></a></li>
                                <li><a href="{{ route('super.activity') }}" class="sidebar-link"><span>Journal d'activité</span></a></li>

                                <li class="pt-4">
                                    <div class="px-3 py-2 text-xs font-semibold text-primary-200 dark:text-gray-300 uppercase tracking-wider">
                                        Paramètres
                                    </div>
                                </li>
                                <li><a href="{{ route('super.ui-settings.index') }}" class="sidebar-link"><span>Personnalisation interface</span></a></li>
                                <li><a href="{{ route('super.optimization.index') }}" class="sidebar-link"><span>Optimisation système</span></a></li>

                            @elseif(auth()->user()->hasRole('hotel-admin'))
                                <!-- Hotel Admin Menu -->
                                <li class="pt-4">
                                    <div class="px-3 py-2 text-xs font-semibold text-primary-200 dark:text-gray-300 uppercase tracking-wider">
                                        Gestion des Séjours
                                    </div>
                                </li>
                                <li><a href="{{ route('hotel.dashboard') }}" class="sidebar-link"><span>Tableau de bord</span></a></li>
                                <li><a href="{{ route('hotel.calendar') }}" class="sidebar-link"><span>Calendrier</span></a></li>
                                <li><a href="{{ route('reception.reservations.index') }}" class="sidebar-link"><span>Enregistrements</span></a></li>
                                <li><a href="{{ route('reception.client-linen.index') }}" class="sidebar-link"><span>Service Pressing</span></a></li>
                                <li><a href="{{ route('hotel.activity') }}" class="sidebar-link"><span>Journal d'activité</span></a></li>

                                <li class="pt-4">
                                    <div class="px-3 py-2 text-xs font-semibold text-primary-200 dark:text-gray-300 uppercase tracking-wider">
                                        Chambres
                                    </div>
                                </li>
                                <li><a href="{{ route('hotel.assignations-nettoyage.index') }}" class="sidebar-link"><span>Assignation nettoyage</span></a></li>
                                <li><a href="{{ route('hotel.rooms.index') }}" class="sidebar-link"><span>Gestion chambres</span></a></li>
                                <li><a href="{{ route('hotel.room-inspection.index') }}" class="sidebar-link"><span>Inspection chambres</span></a></li>

                                <li class="pt-4">
                                    <div class="px-3 py-2 text-xs font-semibold text-primary-200 dark:text-gray-300 uppercase tracking-wider">
                                        Rapports
                                    </div>
                                </li>
                                <li><a href="{{ route('hotel.daily-reports.index') }}" class="sidebar-link"><span>Rapports quotidiens</span></a></li>

                            @elseif(auth()->user()->hasRole('reception'))
                                <!-- Reception Menu -->
                                <li><a href="{{ route('reception.dashboard') }}" class="sidebar-link"><span>Accueil</span></a></li>
                                <li><a href="{{ route('reception.reservations.index') }}" class="sidebar-link"><span>Enregistrements</span></a></li>
                                <li><a href="{{ route('reception.client-linen.index') }}" class="sidebar-link"><span>Service Pressing</span></a></li>
                                <li><a href="{{ route('reception.calendar') }}" class="sidebar-link"><span>Calendrier</span></a></li>

                            @elseif(auth()->user()->hasRole('housekeeping'))
                                <!-- Housekeeping Menu -->
                                <li><a href="{{ route('housekeeping.dashboard') }}" class="sidebar-link"><span>Tableau de bord</span></a></li>
                                <li><a href="{{ route('housekeeping.assignments.index') }}" class="sidebar-link"><span>Mes assignations</span></a></li>
                                <li><a href="{{ route('housekeeping.checklist.index') }}" class="sidebar-link"><span>Checklists</span></a></li>
                                <li><a href="{{ route('housekeeping.inventory.index') }}" class="sidebar-link"><span>Inventaire</span></a></li>

                            @elseif(auth()->user()->hasRole('laundry'))
                                <!-- Laundry Menu -->
                                <li><a href="{{ route('laundry.dashboard') }}" class="sidebar-link"><span>Tableau de bord</span></a></li>
                                <li><a href="{{ route('laundry.orders.index') }}" class="sidebar-link"><span>Commandes</span></a></li>
                                <li><a href="{{ route('laundry.inventory.index') }}" class="sidebar-link"><span>Stock linge</span></a></li>
                                <li><a href="{{ route('laundry.reports.index') }}" class="sidebar-link"><span>Rapports</span></a></li>
                            @endif
                        @endauth
                    </ul>
                </nav>
            </div>
        </div>

        <!-- Main content -->
        <div class="flex-1 lg:ml-64">
            <!-- Top bar -->
            <header class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 sticky top-0 z-40">
                <div class="flex items-center justify-between h-16 px-4">
                    <!-- Mobile menu button -->
                    <button id="mobile-menu-toggle" class="lg:hidden text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <!-- Search -->
                    <div class="flex-1 max-w-md mx-4">
                        <div class="relative">
                            <input type="search" placeholder="Rechercher..." class="w-full pl-10 pr-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Right side -->
                    <div class="flex items-center space-x-4">
                        <!-- Auto refresh -->
                        <button id="auto-refresh-toggle" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                        </button>

                        <!-- Notifications -->
                        <div class="relative">
                            <button id="notifications-toggle" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 relative">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM15 7v5H9v10H4V7h11z" />
                                </svg>
                                <span id="notification-badge" class="absolute -top-1 -right-1 h-4 w-4 bg-danger-500 text-white text-xs rounded-full flex items-center justify-center hidden">0</span>
                            </button>
                        </div>

                        <!-- Language -->
                        <div class="relative">
                            <button id="locale-toggle" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" />
                                </svg>
                            </button>
                        </div>

                        <!-- Theme toggle -->
                        <button id="theme-toggle" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" id="theme-icon-sun">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <svg class="h-5 w-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" id="theme-icon-moon">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                            </svg>
                        </button>

                        <!-- Profile -->
                        <div class="relative">
                            <button id="profile-toggle" class="flex items-center space-x-2 text-gray-700 dark:text-gray-300 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                                <div class="h-8 w-8 bg-primary-500 rounded-full flex items-center justify-center text-white text-sm font-medium">
                                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 2)) }}
                                </div>
                                <span class="hidden md:block text-sm">{{ auth()->user()->name ?? 'User' }}</span>
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <!-- Profile dropdown -->
                            <div id="profile-dropdown" class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 hidden">
                                <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700">
                                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ auth()->user()->name ?? 'User' }}</p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ auth()->user()->email ?? '' }}</p>
                                </div>
                                <div class="py-1">
                                    <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">Profil</a>
                                    <a href="{{ route('sessions.index') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">Sessions actives</a>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">Déconnexion</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page content -->
            <main class="p-4 lg:p-6">
                {{ $slot }}
            </main>
        </div>
    </div>

    <!-- Mobile sidebar overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden hidden"></div>

    <!-- Scripts -->
    <script>
        // Sidebar toggle
        document.getElementById('mobile-menu-toggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.toggle('hidden');
        });

        document.getElementById('sidebar-toggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
        });

        document.getElementById('sidebar-overlay')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
        });

        // Profile dropdown
        document.getElementById('profile-toggle')?.addEventListener('click', function() {
            document.getElementById('profile-dropdown').classList.toggle('hidden');
        });

        // Theme toggle
        document.getElementById('theme-toggle')?.addEventListener('click', function() {
            const html = document.documentElement;
            const isDark = html.classList.contains('dark');
            const sunIcon = document.getElementById('theme-icon-sun');
            const moonIcon = document.getElementById('theme-icon-moon');

            if (isDark) {
                html.classList.remove('dark');
                localStorage.setItem('theme', 'light');
                sunIcon.classList.remove('hidden');
                moonIcon.classList.add('hidden');
            } else {
                html.classList.add('dark');
                localStorage.setItem('theme', 'dark');
                sunIcon.classList.add('hidden');
                moonIcon.classList.remove('hidden');
            }
        });

        // Initialize theme
        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const sunIcon = document.getElementById('theme-icon-sun');
        const moonIcon = document.getElementById('theme-icon-moon');

        if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
            document.documentElement.classList.add('dark');
            sunIcon.classList.add('hidden');
            moonIcon.classList.remove('hidden');
        } else {
            sunIcon.classList.remove('hidden');
            moonIcon.classList.add('hidden');
        }

        // Sidebar link active state
        document.querySelectorAll('.sidebar-link').forEach(link => {
            if (link.href === window.location.href) {
                link.classList.add('bg-primary-800', 'dark:bg-gray-700', 'text-white');
            }
        });
    </script>

    @stack('scripts')
</body>
</html>