<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        // Requêtes AJAX/API → retourner null (Laravel enverra 401)
        if ($request->expectsJson()) {
            return null;
        }

        // Nettoyer l'URL intended avant redirection
        // pour éviter qu'un nouveau compte hérite de l'ancienne URL
        session()->forget('url.intended');

        return route('login');
    }
}

