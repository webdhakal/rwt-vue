<?php

namespace App\Services;

use App\Models\RefreshToken;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

class TokenService
{
    private const ACCESS_TOKEN_EXPIRY = 60; // 60 minutes
    private const REFRESH_TOKEN_EXPIRY = 10080; // 7 days in minutes

    public function createAccessToken(Model $user, string $guard): string
    {
        return $user->createToken(
            'access_token',
            ['*'],
            Carbon::now()->addMinutes(self::ACCESS_TOKEN_EXPIRY)
        )->plainTextToken;
    }

    public function createRefreshToken(Model $user, ?string $ipAddress = null, ?string $userAgent = null): string
    {
        $token = Str::random(64);

        RefreshToken::create([
            'tokenable_type' => get_class($user),
            'tokenable_id' => $user->id,
            'token' => hash('sha256', $token),
            'expires_at' => Carbon::now()->addMinutes(self::REFRESH_TOKEN_EXPIRY),
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);

        return $token;
    }

    public function verifyRefreshToken(string $token, string $modelClass): ?Model
    {
        $hashedToken = hash('sha256', $token);

        $refreshToken = RefreshToken::where('token', $hashedToken)
            ->where('tokenable_type', $modelClass)
            ->first();

        if (!$refreshToken || $refreshToken->isExpired()) {
            return null;
        }

        $refreshToken->update([
            'last_used_at' => Carbon::now(),
        ]);

        return $refreshToken->tokenable;
    }

    public function revokeRefreshToken(string $token): bool
    {
        $hashedToken = hash('sha256', $token);
        return RefreshToken::where('token', $hashedToken)->delete() > 0;
    }

    public function revokeAllRefreshTokens(Model $user): void
    {
        $user->refreshTokens()->delete();
    }
}
