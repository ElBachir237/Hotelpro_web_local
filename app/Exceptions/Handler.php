<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Throwable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Http\Request;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Redirection propre sur expiration CSRF/session (erreur 419)
        $this->renderable(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Votre session a expiré. Veuillez actualiser la page.',
                    'expired' => true,
                ], 419);
            }

            // Nettoyer l\'URL intended pour éviter redirection vers ancienne page
            session()->forget('url.intended');

            return redirect()
                ->route('login')
                ->withErrors(['session' => 'Votre session a expiré. Veuillez vous reconnecter.'])
                ->with('warning', 'Session expirée');
        });
    }

    /**
     * Render an exception into an HTTP response.
     */
    public function render($request, Throwable $exception)
    {
        // Gérer les erreurs Spatie Permission (403)
        if ($exception instanceof UnauthorizedException) {
            return $this->handleUnauthorizedException($request, $exception);
        }

        // Gérer les erreurs 403 (accès refusé) et les erreurs de rôle
        if ($exception instanceof AuthorizationException || 
            $exception instanceof AccessDeniedHttpException ||
            ($exception->getCode() === 403) ||
            (str_contains($exception->getMessage(), 'does not have the right roles')) ||
            (str_contains($exception->getMessage(), 'does not have the right permissions'))) {
            
            return $this->handleAuthorizationException($request, $exception);
        }

        // Gérer les erreurs 404 avec diagnostic
        if ($exception instanceof NotFoundHttpException) {
            $requestUrl = $request->fullUrl();
            $requestPath = $request->path();
            $requestMethod = $request->method();

            Log::warning('404 Page non trouvée', [
                'url' => $requestUrl,
                'path' => $requestPath,
                'method' => $requestMethod,
                'user_id' => Auth::id(),
            ]);

            // En mode debug ou avec ?debug=1 : afficher une page de diagnostic (réponse brute pour garantir l'affichage)
            if (config('app.debug') || $request->query('debug') === '1') {
                $routesHotel = [];
                $routesHousekeeping = [];
                try {
                    foreach (Route::getRoutes() as $r) {
                        $uri = $r->uri();
                        $name = $r->getName();
                        if ($name && str_contains($uri, 'hotel')) {
                            $routesHotel[] = ['method' => implode('|', $r->methods()), 'uri' => $uri, 'name' => $name];
                        }
                        if ($name && str_contains($uri, 'housekeeping')) {
                            $routesHousekeeping[] = ['method' => implode('|', $r->methods()), 'uri' => $uri, 'name' => $name];
                        }
                    }
                } catch (\Throwable $e) {
                    $routesHotel = [['method' => '-', 'uri' => 'Erreur: ' . $e->getMessage(), 'name' => '-']];
                    $routesHousekeeping = [];
                }

                $html = $this->build404DebugHtml($requestUrl, $requestPath, $requestMethod, $routesHotel, $routesHousekeeping);
                return response($html, 404)->header('Content-Type', 'text/html; charset=utf-8');
            }
        }

        return parent::render($request, $exception);
    }

    /**
     * Gérer les exceptions UnauthorizedException de Spatie
     */
    protected function handleUnauthorizedException($request, UnauthorizedException $exception)
    {
        $user = Auth::user();
        $errorMessage = $exception->getMessage() ?: 'Accès non autorisé à cette ressource.';
        
        // Logging détaillé de la tentative d'accès refusé
        Log::warning('Tentative d\'accès refusé (Spatie Permission)', [
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'user_roles' => $user ? $user->getRoleNames()->toArray() : [],
            'required_roles' => $exception->getRequiredRoles(),
            'required_permissions' => $exception->getRequiredPermissions(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'referer' => $request->header('Referer'),
        ]);

        // Si la requête est AJAX, retourner une réponse JSON
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => $errorMessage,
                'error' => 'Forbidden',
                'code' => 403,
            ], 403);
        }

        // Pour les requêtes normales, afficher la page d'erreur 403
        return response()->view('errors.403', [
            'exception' => $exception,
        ], 403);
    }

    /**
     * Gérer les exceptions d'autorisation générales
     */
    protected function handleAuthorizationException($request, Throwable $exception)
    {
        $user = Auth::user();
        $errorMessage = $exception->getMessage() ?: 'Accès non autorisé à cette ressource.';
        
        // Logging détaillé
        Log::warning('Tentative d\'accès refusé', [
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'user_roles' => $user ? $user->getRoleNames()->toArray() : [],
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'exception_message' => $exception->getMessage(),
            'exception_class' => get_class($exception),
        ]);

        // Si la requête est AJAX, retourner une réponse JSON
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => $errorMessage,
                'error' => 'Forbidden',
                'code' => 403,
            ], 403);
        }

        // Protection contre les boucles de redirection
        $currentRoute = $request->route()?->getName();
        $dashboardRoutes = ['super.dashboard', 'hotel.dashboard', 'reception.dashboard'];
        
        if (in_array($currentRoute, $dashboardRoutes)) {
            // Si on est déjà sur un dashboard, afficher la page d'erreur
            return response()->view('errors.403', [
                'exception' => $exception,
            ], 403);
        }

        // Essayer de rediriger vers la page précédente si elle existe et est sûre
        if ($request->hasHeader('Referer') || session()->has('previous_url')) {
            $previousUrl = $request->header('Referer') ?? session('previous_url');
            
            if ($previousUrl && parse_url($previousUrl, PHP_URL_HOST) === $request->getHost()) {
                return redirect($previousUrl)
                    ->with('error', $errorMessage);
            }
        }
        
        // Rediriger vers le dashboard approprié selon le rôle
        if ($user) {
            $dashboardRoute = null;
            if ($user->hasRole('super-admin')) {
                $dashboardRoute = 'super.dashboard';
            } elseif ($user->hasRole('hotel-admin')) {
                $dashboardRoute = 'hotel.dashboard';
            } elseif ($user->hasRole('receptionist')) {
                $dashboardRoute = 'reception.dashboard';
            }

            if ($dashboardRoute) {
                return redirect()->route($dashboardRoute)
                    ->with('error', $errorMessage);
            }
        }
        
        // Si pas d'utilisateur ou pas de dashboard, afficher la page d'erreur
        return response()->view('errors.403', [
            'exception' => $exception,
        ], 403);
    }

    /**
     * Construire le HTML de la page 404 diagnostic (sans Blade, pour garantir l'affichage).
     */
    private function build404DebugHtml(string $requestUrl, string $requestPath, string $requestMethod, array $routesHotel, array $routesHousekeeping): string
    {
        $escape = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $rowsHotel = '';
        foreach ($routesHotel as $r) {
            $rowsHotel .= '<tr><td>' . $escape($r['method'] ?? '-') . '</td><td><code>' . $escape($r['uri'] ?? '-') . '</code></td><td>' . $escape($r['name'] ?? '-') . '</td></tr>';
        }
        $rowsHousekeeping = '';
        foreach ($routesHousekeeping as $r) {
            $rowsHousekeeping .= '<tr><td>' . $escape($r['method'] ?? '-') . '</td><td><code>' . $escape($r['uri'] ?? '-') . '</code></td><td>' . $escape($r['name'] ?? '-') . '</td></tr>';
        }
        return '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>404 Diagnostic</title><style>body{font-family:sans-serif;max-width:900px;margin:2rem auto;padding:0 1rem;background:#f5f5f5}.box{background:#fff;padding:1.25rem;margin-bottom:1rem;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.1)}h1{color:#c00;margin-top:0}h2{font-size:1rem;color:#333;margin:1rem 0 .5rem}.url{word-break:break-all;background:#fff3cd;padding:.5rem;border-radius:4px}table{width:100%;border-collapse:collapse;font-size:.85rem}th,td{text-align:left;padding:.4rem .6rem;border-bottom:1px solid #eee}th{background:#f8f9fa}code{background:#f0f0f0;padding:0 .25rem}.tip{background:#e7f3ff;padding:.75rem;border-radius:4px;margin-top:1rem}</style></head><body>'
            . '<div class="box"><h1>404 – Diagnostic (Laravel a bien répondu)</h1><p>Requête reçue par cette application :</p>'
            . '<p><strong>URL :</strong><br><span class="url">' . $escape($requestUrl) . '</span></p>'
            . '<p><strong>Path :</strong> <code>' . $escape($requestPath) . '</code></p>'
            . '<p><strong>Méthode :</strong> <code>' . $escape($requestMethod) . '</code></p></div>'
            . '<div class="box"><h2>Routes "hotel"</h2><table><thead><tr><th>Méthode</th><th>URI</th><th>Nom</th></tr></thead><tbody>' . $rowsHotel . '</tbody></table></div>'
            . '<div class="box"><h2>Routes "housekeeping"</h2><table><thead><tr><th>Méthode</th><th>URI</th><th>Nom</th></tr></thead><tbody>' . $rowsHousekeeping . '</tbody></table></div>'
            . '<div class="box tip"><strong>Si la page ne s\'affichait pas avant :</strong> vous voyez ceci car Laravel répond. Le path ci-dessus doit correspondre à une URI (ex. hotel/cleaning-assignments). Si le path est différent, le serveur qui envoie la requête à Laravel modifie l\'URL.</div>'
            . '</body></html>';
    }
}

