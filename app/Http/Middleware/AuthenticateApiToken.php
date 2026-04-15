<?php

namespace App\Http\Middleware;

use App\Services\Auth\ApiTokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function __construct(
        private readonly ApiTokenService $apiTokenService,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $bearerToken = $request->bearerToken();

        if ($bearerToken === null) {
            return response()->json([
                'message' => 'Missing bearer token.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $token = $this->apiTokenService->findValidToken($bearerToken);

        if ($token === null) {
            return response()->json([
                'message' => 'Invalid or expired API token.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $token->forceFill(['last_used_at' => now()])->saveQuietly();
        $request->attributes->set('apiToken', $token);
        $request->setUserResolver(static fn () => $token->user);

        return $next($request);
    }
}
