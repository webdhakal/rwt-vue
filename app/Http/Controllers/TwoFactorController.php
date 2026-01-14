<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;
use Laravel\Fortify\TwoFactorAuthenticationProvider;

class TwoFactorController extends Controller
{
    public function enable(Request $request)
    {
        $user = $request->user();
        $provider = app(TwoFactorAuthenticationProvider::class);

        if (! $user->two_factor_secret) {
            $user->forceFill([
                'two_factor_secret' => encrypt($provider->generateSecretKey()),
                'two_factor_recovery_codes' => encrypt(json_encode($provider->generateRecoveryCodes())),
            ])->save();
        }

        return ['status' => '2FA enabled'];
    }

    public function qrCode(Request $request)
    {
        $user = $request->user();
        $provider = app(TwoFactorAuthenticationProvider::class);

        return [
            'svg' => $provider->qrCodeSvg(
                config('app.name'),
                $user->email,
                decrypt($user->two_factor_secret)
            )
        ];
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => 'required']);

        $provider = app(TwoFactorAuthenticationProvider::class);
        $user = $request->user();

        $valid = $provider->verify(
            decrypt($user->two_factor_secret),
            $request->code
        );

        if (! $valid) {
            return response()->json(['message' => 'Invalid code'], 422);
        }

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
        ])->save();

        return ['status' => '2FA confirmed'];
    }
}
