<?php

namespace App\Services\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

class PasswordService
{
    /**
     * Change password when authenticated
     */
    public function changePassword(Request $request): void
    {
        $request->validate([
            'current_password' => 'required',
            'password'         => 'required|min:8',
            'confirm_password' => 'required|same:password',
        ]);

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            abort(400, 'Current password is incorrect');
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
        ])->save();

        event(new PasswordReset($user));
    }

    /**
     * Forgot password → send reset link
     */
    public function forgotPassword(Request $request): void
    {
        $request->validate(['email' => 'required|email']);

        Password::broker()->sendResetLink(
            $request->only('email')
        );
    }

    /**
     * Reset OR Set password (shared logic)
     */
    public function resetOrSetPassword(Request $request): void
    {
        $request->validate([
            'token'            => 'required',
            'email'            => 'required|email',
            'password'         => 'required|min:8',
            'confirm_password' => 'required|same:password',
        ]);

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            abort(400, __($status));
        }
    }
}
