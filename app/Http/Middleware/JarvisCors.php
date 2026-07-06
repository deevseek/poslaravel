<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JarvisCors
{
    public function handle(Request $request, Closure $next): Response
    {
        $origin = rtrim((string) $request->headers->get('Origin'), '/');
        $allowedOrigins = (array) config('jarvis.allowed_origins', []);

        if ($origin !== '' && ! in_array($origin, $allowedOrigins, true)) {
            return response()->json([
                'ok' => false,
                'message' => 'Origin dashboard Jarvis tidak diizinkan.',
            ], 403);
        }

        $response = $request->isMethod('OPTIONS') ? response('', 204) : $next($request);

        if ($origin !== '') {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Vary', 'Origin');
        }

        $response->headers->set('Access-Control-Allow-Methods', 'GET, OPTIONS');
        $response->headers->set(
            'Access-Control-Allow-Headers',
            'Accept, Authorization, Content-Type, X-Jarvis-Token, X-Requested-With'
        );
        $response->headers->set('Access-Control-Max-Age', '600');

        return $response;
    }
}
