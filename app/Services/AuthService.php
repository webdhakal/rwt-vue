<?php

namespace App\Services;

use Modules\Admin\Entities\User;
use App\Models\Admin;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Events\Registered;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private TokenService $tokenService,
        private OtpService $otpService
    ) {}

    public function register(array $data, string $guard = 'api'): array
    {

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? null,
        ]);

        event(new Registered($user));

        // Generate and send OTP for email verification
        $otp = $this->otpService->generate($user->email, 'email_verification');
        $this->otpService->sendOtp($user->email, $otp, 'email_verification');

        return $this->createAuthResponse($user, $guard);
    }

    public function login(array $credentials, string $guard = 'api'): array
    {

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (!$user->isActive()) {
            throw ValidationException::withMessages([
                'email' => ['Your account has been deactivated.'],
            ]);
        }

        return $this->createAuthResponse($user, $guard);
    }

    public function loginWithOtp(string $email, string $guard = 'api'): void
    {
        $user = User::where('email', $email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['User not found.'],
            ]);
        }

        $otp = $this->otpService->generate($email, 'login');
        $this->otpService->sendOtp($email, $otp, 'login');
    }

    public function verifyOtpLogin(string $email, string $otp, string $guard = 'api'): array
    {
        if (!$this->otpService->verify($email, $otp, 'login')) {
            throw ValidationException::withMessages([
                'otp' => ['Invalid or expired OTP.'],
            ]);
        }

        $user = User::where('email', $email)->first();

        return $this->createAuthResponse($user, $guard);
    }

    public function verifyEmail(string $email, string $otp, string $guard = 'api'): bool
    {
        if (!$this->otpService->verify($email, $otp, 'email_verification')) {
            throw ValidationException::withMessages([
                'otp' => ['Invalid or expired OTP.'],
            ]);
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->update(['email_verified_at' => now()]);
            return true;
        }

        return false;
    }

    public function resendVerificationOtp(string $email, string $guard = 'api'): void
    {
        $user = User::where('email', $email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['User not found.'],
            ]);
        }

        if ($user->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'email' => ['Email already verified.'],
            ]);
        }

        $otp = $this->otpService->generate($email, 'email_verification');
        $this->otpService->sendOtp($email, $otp, 'email_verification');
    }

    public function forgotPassword(string $email, string $guard = 'api'): void
    {
        $user = User::where('email', $email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['User not found.'],
            ]);
        }

        $otp = $this->otpService->generate($email, 'password_reset');
        $this->otpService->sendOtp($email, $otp, 'password_reset');
    }

    public function resetPassword(string $email, string $otp, string $password, string $guard = 'api'): bool
    {
        if (!$this->otpService->verify($email, $otp, 'password_reset')) {
            throw ValidationException::withMessages([
                'otp' => ['Invalid or expired OTP.'],
            ]);
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->update(['password' => Hash::make($password)]);
            $this->tokenService->revokeAllRefreshTokens($user);
            return true;
        }

        return false;
    }

    public function setPassword(string $token, string $password, string $guard = 'api'): bool
    {
        // Verify token and get user

        // This assumes you have a password_set_tokens table similar to password_reset_tokens
        // You can modify this logic based on your requirements

        return true;
    }

    public function refreshToken(string $refreshToken, string $guard = 'api'): array
    {
        $user = $this->tokenService->verifyRefreshToken($refreshToken, User::class);

        if (!$user) {
            throw ValidationException::withMessages([
                'token' => ['Invalid or expired refresh token.'],
            ]);
        }

        if (!$user->isActive()) {
            throw ValidationException::withMessages([
                'token' => ['Your account has been deactivated.'],
            ]);
        }

        // Revoke old refresh token
        $this->tokenService->revokeRefreshToken($refreshToken);

        // Create new tokens
        return $this->createAuthResponse($user, $guard);
    }

    public function logout($user): void
    {
        $user->currentAccessToken()->delete();
    }

    public function logoutAll($user): void
    {
        $user->tokens()->delete();
        $this->tokenService->revokeAllRefreshTokens($user);
    }

    private function createAuthResponse($user, string $guard): array
    {
        $accessToken = $this->tokenService->createAccessToken($user, $guard);
        $refreshToken = $this->tokenService->createRefreshToken(
            $user,
            request()->ip(),
            request()->userAgent()
        );

        return [
            'user' => $user,
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer',
            'expires_in' => 60 * 60, // 1 hour in seconds
        ];
    }

    private function getModelClass(string $guard): string
    {
        return match ($guard) {
            default => User::class,
        };
    }
}
