<?php

namespace App\Actions\Fortify;

use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Contracts\TwoFactorAuthenticatorProvider;

class AttemptToAuthenticate
{
    public function handle(Request $request, $next)
    {
        $user = $this->validateUser($request);

        if (! $user) {
            return app(FailedTwoFactorLoginResponse::class);
        }

        // If 2FA enabled → return 2FA required for web + api
        if ($user->two_factor_secret) {
            return response()->json([
                'two_factor' => true,
                'email' => $user->email,
            ]);
        }

        // No 2FA → login normally (web or API)
        return app(LoginResponse::class)->toResponse($request);
    }
}
