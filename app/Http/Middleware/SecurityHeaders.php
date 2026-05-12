<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Ajouter les headers de sécurité
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        
        // Content Security Policy (CSP) - Adapté pour le projet
        $csp = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' cdn.jsdelivr.net cdn.datatables.net",
            "style-src 'self' 'unsafe-inline' cdn.jsdelivr.net cdn.datatables.net fonts.googleapis.com fonts.bunny.net",
            "img-src 'self' data: blob: cdn.datatables.net cdn.jsdelivr.net",
            "font-src 'self' data: fonts.gstatic.com fonts.bunny.net cdn.jsdelivr.net",
            "connect-src 'self'",
            "frame-ancestors 'self'",
        ];
        
        $response->headers->set('Content-Security-Policy', implode('; ', $csp));

        // Permissions Policy (anciennement Feature-Policy)
        $permissions = [
            'camera=(self)',
            'microphone=()' ,
            'geolocation=()',
            'payment=()',
        ];
        
        $response->headers->set('Permissions-Policy', implode(', ', $permissions));

        // Garantit un charset UTF-8 explicite pour les réponses texte utilisées côté frontend.
        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($contentType !== '') {
            $normalized = strtolower(trim(explode(';', $contentType)[0]));
            $hasCharset = str_contains(strtolower($contentType), 'charset=');
            $textLikeTypes = [
                'text/html',
                'text/plain',
                'text/css',
                'text/javascript',
                'application/json',
                'application/javascript',
                'application/x-javascript',
                'application/xml',
                'application/xhtml+xml',
                'image/svg+xml',
            ];

            if (!$hasCharset && (str_starts_with($normalized, 'text/') || in_array($normalized, $textLikeTypes, true))) {
                $response->headers->set('Content-Type', $normalized . '; charset=UTF-8');
            }
        }

        return $response;
    }
}

