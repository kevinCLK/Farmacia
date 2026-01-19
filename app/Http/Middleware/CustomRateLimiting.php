<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware personalizado para Rate Limiting y seguridad
 * 
 * Proporciona:
 * - Rate limiting por IP
 * - Rate limiting por usuario
 * - Detección de ataques
 * - Logging de intentos fallidos
 */
class CustomRateLimiting
{
    protected RateLimiter $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Rate limiting por IP
        $ipKey = 'ip_' . $request->ip();
        if ($this->limiter->tooManyAttempts($ipKey, 1000, 1)) {
            \Log::warning('Rate limit exceeded for IP', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'timestamp' => now(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Too many requests. Please try again later.',
            ], 429);
        }

        $this->limiter->hit($ipKey, 1);

        // Rate limiting por usuario autenticado
        if ($request->user()) {
            $userKey = 'user_' . $request->user()->id;
            if ($this->limiter->tooManyAttempts($userKey, 5000, 1)) {
                \Log::warning('Rate limit exceeded for user', [
                    'user_id' => $request->user()->id,
                    'path' => $request->path(),
                    'timestamp' => now(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'User rate limit exceeded.',
                ], 429);
            }
            $this->limiter->hit($userKey, 1);
        }

        return $next($request);
    }
}
