<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JarvisTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $configured = trim((string) config('jarvis.api_token'));
        $provided = trim((string) ($request->header('X-Jarvis-Token') ?: $request->bearerToken()));

        if ($configured === '') {
            return response()->json(['ok' => false, 'message' => 'JARVIS_API_TOKEN belum dikonfigurasi.'], 503);
        }

        if ($provided === '' || ! hash_equals($configured, $provided)) {
            return response()->json(['ok' => false, 'message' => 'Token Jarvis tidak valid.'], 401);
        }

        return $next($request);
    }
}
