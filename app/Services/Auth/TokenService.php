<?php

namespace App\Services\Auth;

use App\Enums\TokenAbility;
use Illuminate\Contracts\Auth\Authenticatable;

class TokenService
{
    public function generateTokens(Authenticatable $user, bool $rememberMe = false): array
    {
        $accessExpire = now()->addMinutes(config('sanctum.expiration', 60));
        $refreshExpire = now()->addMinutes(
            $rememberMe
                ? config('sanctum.rt_expiration_remember', 43200)
                : config('sanctum.rt_expiration', 10080)
        );

        $abilities = [
            'access' => [TokenAbility::ACCESS_API],
            'refresh' => [TokenAbility::ISSUE_ACCESS_TOKEN],
        ];

        return [
            'accessToken'    => $user->createToken("access", $abilities['access'], $accessExpire)->plainTextToken,
            'refreshToken'   => $user->createToken("refresh", $abilities['refresh'], $refreshExpire)->plainTextToken,
            'expireAt'       => $accessExpire->toDateTimeString(),
            'refreshExpireAt' => $refreshExpire->toDateTimeString(),
        ];
    }

    public function refreshToken($user): array
    {
        if (! $user->currentAccessToken()->can(TokenAbility::ISSUE_ACCESS_TOKEN)) {
            abort(403, 'Invalid refresh token');
        }

        $user->currentAccessToken()->delete(); // rotate

        return $this->generateTokens($user, true);
    }
}
