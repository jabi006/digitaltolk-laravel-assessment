<?php

namespace App\Services\Auth;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Support\Str;

class ApiTokenService
{
    /**
     * @return array{access_token: string, expires_at: string|null}
     */
    public function issue(User $user, string $name = 'default'): array
    {
        $plainTextToken = Str::random(80);

        $token = $user->apiTokens()->create([
            'name' => $name,
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => now()->addDays((int) config('auth.api_token_ttl_days', 30)),
        ]);

        return [
            'access_token' => $token->getKey().'|'.$plainTextToken,
            'expires_at' => $token->expires_at?->toIso8601String(),
        ];
    }

    public function findValidToken(string $plainTextToken): ?ApiToken
    {
        [$tokenId, $secret] = array_pad(explode('|', $plainTextToken, 2), 2, null);

        if ($tokenId === null || $secret === null || ! ctype_digit($tokenId)) {
            return null;
        }

        /** @var ApiToken|null $token */
        $token = ApiToken::query()
            ->with('user')
            ->active()
            ->find($tokenId);

        if ($token === null) {
            return null;
        }

        if (! hash_equals($token->token_hash, hash('sha256', $secret))) {
            return null;
        }

        return $token;
    }
}
