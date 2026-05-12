<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class EnsureHotelAccess
{
    /**
     * Vérifier que l'utilisateur a accès uniquement aux données de son hôtel
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Sauvegarder l'URL actuelle pour pouvoir y revenir en cas d'erreur
        if ($request->method() === 'GET') {
            session()->put('previous_url', $request->fullUrl());
        }
        
        // Le super-admin garde un accès global.
        if ($user->hasRole('super-admin')) {
            return $next($request);
        }

        // Si l'utilisateur n'a pas d'hôtel assigné, refuser l'accès
        if (!$user->hotel_id) {
            return $this->handleUnauthorized($request, 'Aucun hôtel assigné à cet utilisateur');
        }
        
        // Vérifier les paramètres de route contenant des modèles liés à un hôtel
        $route = $request->route();
        if (!$route) {
            return $next($request);
        }
        $routeParameters = $route->parameters();

        foreach ($routeParameters as $key => $parameter) {
            // Si c'est un modèle avec hotel_id, vérifier l'appartenance
            if (is_object($parameter) && method_exists($parameter, 'getAttribute')) {
                if ($parameter->getAttribute('hotel_id') && $parameter->hotel_id !== $user->hotel_id) {
                    return $this->handleUnauthorized($request, 'Accès non autorisé - Cette ressource appartient à un autre hôtel');
                }
            }
        }
        
        return $next($request);
    }
    
    /**
     * Gérer les accès non autorisés en redirigeant vers la page précédente (ou 403 JSON pour requêtes AJAX)
     */
    protected function handleUnauthorized(Request $request, string $message)
    {
        if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json(['success' => false, 'message' => $message], 403, [], JSON_UNESCAPED_UNICODE);
        }

        // Redirection sécurisée pour éviter les boucles de redirection (middleware -> dashboard -> middleware)
        // On redirige vers le login ou on abort(403) si l'utilisateur est déjà sur une page qui boucle
        if ($request->routeIs('dashboard') || $request->routeIs('*.dashboard')) {
            Auth::logout();
            return redirect()->route('login')->with('error', $message . ' - Veuillez vous reconnecter.');
        }

        // Essayer de rediriger vers la page précédente
        $previousUrl = session()->get('previous_url') ?? $request->header('Referer');
        
        if ($previousUrl && parse_url($previousUrl, PHP_URL_HOST) === $request->getHost() && $previousUrl !== $request->fullUrl()) {
            return redirect($previousUrl)->with('error', $message);
        }
        
        // Sinon, rediriger vers le dashboard global (qui gérera la suite) mais seulement si on n'y est pas déjà
        return redirect()->route('dashboard')->with('error', $message);
    }
}
