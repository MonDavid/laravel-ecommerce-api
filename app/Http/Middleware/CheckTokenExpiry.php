<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class CheckTokenExpiry
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (!$token) {
            return response()->json(['message' => 'Token not provided'], 401);
        }

        $accessToken = PersonalAccessToken::findToken($token);

        if (!$accessToken) {
            return response()->json(['message' => 'Token not found'], 401);
        }

        $tokenExpiryMinutes = config('sanctum.expiration');

        if ($tokenExpiryMinutes && $accessToken->created_at->addMinutes($tokenExpiryMinutes)->isPast()) {
            return response()->json(['message' => 'Token has expired'], 401);
        }

        return $next($request);
    }
}
