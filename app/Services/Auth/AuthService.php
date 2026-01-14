<?php

namespace App\Services\Auth;

use App\Enums\TokenAbility;
use App\Http\Resources\AuthUserResource;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Modules\Admin\Entities\Admin;
use Modules\Admin\Entities\User;
use Modules\Admin\Entities\Vendor;

class AuthService
{
    public function __construct(
        protected TokenService $tokenService,
        protected AuthFactory $auth
    ) {}

    /**
     * Register a new user/admin/vendor
     */
    public function register(Request $request)
    {
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        return $user;
    }

    /**
     * Login & return tokens
     */
    public function login(Request $request): array
    {
        if (! Auth::attempt(
            $request->only('email', 'password'),
            $request->boolean('remember_me')
        )) {
            abort(401, 'Invalid credentials');
        }

        $user = Auth::user();

        $tokens = $this->tokenService->generateTokens(
            $user,
            $request->boolean('remember_me')
        );

        return [
            'user'   => new AuthUserResource($user),
            'tokens' => $tokens,
        ];
    }

    /**
     * Logout current device
     */
    public function logout(Request $request): void
    {
        $request->user()?->currentAccessToken()?->delete();
    }

    /**
     * Update profile
     */
    public function updateProfile(Request $request): void
    {
        $user = $request->user();

        $user->fill($request->only(['name', 'email']));
        $user->save();
    }

    /**
     * Refresh token
     */
    public function refreshToken(Request $request): array
    {
        return $this->tokenService->refreshToken($request->user());
    }
}
