<?php

namespace App\Http\Middleware;

use App\Models\ApiCredential;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates a request from another website using an API credential.
 *
 * The credential may be sent as `X-Client-Id` and `X-Client-Secret` headers, or
 * as HTTP Basic auth with the client ID as the user and the secret as the
 * password — whichever is easier in the caller's HTTP client.
 */
class AuthenticateApiCredential
{
    public function handle(Request $request, Closure $next): Response
    {
        [$clientId, $secret] = $this->credentialsFrom($request);

        if ($clientId === null || $secret === null) {
            return $this->unauthorized('Send your client ID and secret with every request.');
        }

        $credential = ApiCredential::query()
            ->active()
            ->where('client_id', $clientId)
            ->with('user')
            ->first();

        if ($credential === null || ! $credential->secretMatches($secret)) {
            return $this->unauthorized('That client ID and secret pair was not recognised.');
        }

        // Recorded without touching updated_at, so the list can show real usage.
        $credential->forceFill(['last_used_at' => now()])->saveQuietly();

        $request->setUserResolver(fn () => $credential->user);
        $request->attributes->set('api_credential', $credential);

        return $next($request);
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function credentialsFrom(Request $request): array
    {
        $clientId = $request->header('X-Client-Id') ?? $request->getUser();
        $secret = $request->header('X-Client-Secret') ?? $request->getPassword();

        return [
            is_string($clientId) && $clientId !== '' ? $clientId : null,
            is_string($secret) && $secret !== '' ? $secret : null,
        ];
    }

    private function unauthorized(string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'documentation' => route('api-credentials.index'),
        ], 401);
    }
}
