<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Styles -->
        <link href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
        <style>
            body {
                font-family: 'Figtree', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            }
            body.app-compact {
                font-size: 0.94rem;
            }
            .min-h-screen {
                min-height: 100vh;
            }
            .bg-gray-100 {
                background-color: #f3f4f6;
            }
            .bg-gray-900 {
                background-color: #111827;
            }
            .bg-white {
                background-color: #ffffff;
            }
            .bg-gray-800 {
                background-color: #1f2937;
            }
            .text-gray-500 {
                color: #6b7280;
            }
            .text-gray-900 {
                color: #111827;
            }
            .shadow-md {
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            }
            .rounded-lg {
                border-radius: 0.5rem;
            }
            body.app-compact .position-absolute {
                margin-top: 0.7rem !important;
                margin-right: 0.9rem !important;
            }
            body.app-compact .w-20.h-20 {
                width: 4.2rem !important;
                height: 4.2rem !important;
            }
            body.app-compact .w-full.sm\:max-w-md {
                margin-top: 0.8rem !important;
                max-width: 24rem !important;
                padding: 1rem 1rem 0.9rem !important;
                border-radius: 0.6rem !important;
            }
            body.app-compact h1,
            body.app-compact h2,
            body.app-compact h3,
            body.app-compact h4,
            body.app-compact h5 {
                line-height: 1.2;
            }
            body.app-compact h1 {
                font-size: 1.45rem;
            }
            body.app-compact .form-label {
                margin-bottom: 0.3rem;
                font-size: 0.84rem;
            }
            body.app-compact .form-control,
            body.app-compact .form-select {
                min-height: calc(1.4em + 0.56rem + 2px);
                padding: 0.28rem 0.62rem;
                font-size: 0.86rem;
                border-radius: 0.45rem;
            }
            body.app-compact .btn {
                padding: 0.34rem 0.7rem;
                font-size: 0.86rem;
                border-radius: 0.45rem;
            }
            body.app-compact .btn.btn-sm {
                padding: 0.28rem 0.62rem;
                font-size: 0.8rem;
            }
            body.app-compact .mb-4 {
                margin-bottom: 1rem !important;
            }
            body.app-compact .mb-3 {
                margin-bottom: 0.75rem !important;
            }
            @media (max-width: 640px) {
                body.app-compact .w-full.sm\:max-w-md {
                    margin-top: 0.65rem !important;
                    max-width: 100% !important;
                    padding: 0.9rem !important;
                }
            }
        </style>
    </head>
    <body class="font-sans text-gray-900 antialiased app-compact">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100 dark:bg-gray-900">
            {{-- Sélecteur de langue (visible sur login, register, etc.) --}}
            <div class="position-absolute top-0 end-0 mt-3 me-4">
                @foreach(config('app.supported_locales', ['fr', 'en']) as $loc)
                    <a href="{{ route('locale.switch', $loc) }}" class="text-sm {{ app()->getLocale() === $loc ? 'fw-bold text-primary' : 'text-gray-500 hover:text-gray-700' }} text-decoration-none">{{ $loc === 'fr' ? 'Français' : 'English' }}</a>
                    @if(!$loop->last)<span class="text-gray-400 mx-1">|</span>@endif
                @endforeach
            </div>

            <div>
                <a href="/">
                    <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white dark:bg-gray-800 shadow-md overflow-hidden sm:rounded-lg">
                @yield('content')
            </div>
        </div>
    </body>
</html>
