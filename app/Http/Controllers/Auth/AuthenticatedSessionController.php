<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\SessionManagerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;
use App\Services\DeviceDetectionService;

class AuthenticatedSessionController extends Controller
{
    protected SessionManagerService $sessionManager;
    protected DeviceDetectionService $deviceDetectionService;

    public function __construct(SessionManagerService $sessionManager, DeviceDetectionService $deviceDetectionService)
    {
        $this->sessionManager = $sessionManager;
        $this->deviceDetectionService = $deviceDetectionService;
    }

    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = Auth::user();
        $sessionId = $request->session()->getId();

        // Vérifier si l'utilisateur veut se souvenir de cet appareil
        $rememberDevice = $request->boolean('remember_device', false);
        
        // Générer l'empreinte digitale de l'appareil
        $deviceFingerprint = $this->generateDeviceFingerprint($request);

        // Régénérer la session pour éviter la fixation de session
        $request->session()->regenerate();

        // Mettre à jour avec le nouvel ID de session après régénération
        $newSessionId = $request->session()->getId();
        $this->sessionManager->registerSession(
            $user,
            $newSessionId,
            $request->ip(),
            $request->userAgent(),
            $rememberDevice,
            $deviceFingerprint
        );

        // Si l'utilisateur veut se souvenir de l'appareil, marquer comme de confiance
        if ($rememberDevice) {
            $this->sessionManager->markAsTrustedDevice($user, $newSessionId);
        }

        Log::info('Nouvelle session créée', [
            'user_id' => $user->id,
            'session_id' => $newSessionId,
            'ip' => $request->ip(),
            'remember_device' => $rememberDevice,
        ]);

        // ⚠️ IMPORTANT : Effacer l'URL intended de l'ancien compte
        $request->session()->forget('url.intended');

        // Rediriger selon le rôle de l'utilisateur
        return $this->redirectByRole($user);
    }

    /**
     * Générer l'empreinte digitale de l'appareil
     */
    protected function generateDeviceFingerprint(Request $request): string
    {
        return $this->deviceDetectionService->generateDeviceFingerprint(
            $request->userAgent(),
            $request->header('X-Screen-Resolution'),
            $request->header('X-Timezone')
        );
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $sessionId = $request->session()->getId();

        // Supprimer la session de la base de données
        if ($user) {
            $this->sessionManager->removeSession($user, $sessionId);
        }

        Auth::guard('web')->logout();

        // Détruire TOUTE la session (élimine url.intended et données de l'ancien compte)
        $request->session()->invalidate();

        // Régénérer le token CSRF
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectByRole($user): RedirectResponse
    {
        if (! $user) {
            return redirect()->route('login');
        }

        // Mapping des rôles (Spatie) vers les routes existantes
        if ($user->hasRole('super-admin') && \Route::has('super.dashboard')) {
            return redirect()->route('super.dashboard');
        }

        if ($user->hasRole('hotel-admin') && \Route::has('hotel.dashboard')) {
            return redirect()->route('hotel.dashboard');
        }

        if ($user->hasRole('receptionist') && \Route::has('reception.dashboard')) {
            return redirect()->route('reception.dashboard');
        }

        if ($user->hasRole('housekeeping') && \Route::has('housekeeping.dashboard')) {
            return redirect()->route('housekeeping.dashboard');
        }

        if ($user->hasRole('laundry') && \Route::has('laundry.dashboard')) {
            return redirect()->route('laundry.dashboard');
        }

        if ($user->hasRole('maintenance') && \Route::has('maintenance.dashboard')) {
            return redirect()->route('maintenance.dashboard');
        }

        // Fallback sécurisé : route dashboard générique si elle existe
        if (\Route::has('dashboard')) {
            return redirect()->route('dashboard');
        }

        return redirect('/');
    }
}
