<?php

namespace App\Http\Controllers;

use App\Base\BaseController as Controller;
use App\Enums\TokenAbility;
use App\Enums\UserStatusEnum;
use App\Mail\ResetPasswordMail;
use App\Mail\SendOtpMail;
use App\Mail\SetPasswordMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\PersonalAccessToken;
use Modules\Admin\Entities\User;
use Modules\Admin\Http\Requests\UserRequest;
use Modules\Admin\Interfaces\UserRepositoryInterface;
use Modules\General\Services\MailService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Admin\Http\Requests\LoginRequest;
use Modules\Admin\Transformers\UserResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;


class AuthController extends Controller
{
    const OTP_EXPIRE_TIME = 5;

    public function __construct(protected UserRepositoryInterface $userRepository) {}

    public function register(UserRequest $request)
    {
        $user = User::updateOrCreate([
            'email' => $request->email,
        ], [
            'name'       => $request->name,
            'first_name' => $request->first_name,
            'last_name'  => $request->last_name,
            'phone'      => $request->phone,
            'password'   => Hash::make($request->password),
        ]);

        $otp = generateOtp();

        $user->otp            = $otp;
        $user->otp_expires_at = now()->addMinutes(self::OTP_EXPIRE_TIME);
        $user->save();

        // Mail::to($user->email)->send(new SendOtpMail($otp));

        // Assign roles and permissions if the requester is an admin
        if ($request->auth && $request->auth->hasAnyRole(['admin', 'superadmin'])) {
            if ($request->roles) {
                $user->assignRole($request->roles);
            }
            if ($request->permissions) {
                $user->givePermissionTo($request->permissions); // Use givePermissionTo for Spatie
            }
        } else {
            $user->assignRole('customer');
        }

        $registerData = [
            'auth'           => new UserResource($user),
            'message'        => 'Thank you for registration.',
            // 'message'        => 'OTP sent successfully. Please verify to complete registration.',
            'user_id'        => $user->uuid,
            'email'          => $user->email,
            'otp_expires_in' => self::OTP_EXPIRE_TIME . ' minutes'
        ];

        $this->setMessage('Thank you for registration.');
        // $this->setMessage('OTP sent successfully. Please verify to complete registration.');
        return $this->createdResponse($registerData);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|numeric|digits:6'
        ]);

        if ($request->has('email')) {
            $user = User::where('email', $request->email)->first();
        } elseif ($request->has('user')) {
            $user = User::whereUuid($request->user)->first();
        } else {
            return $this->validationErrorResponse([
                'user' => ['Either email or user_id is required.'],
            ]);
        }

        if (!$user) {
            return $this->validationErrorResponse([
                'user' => ['User not found.'],
            ]);
        }

        if (!$user->otp_expires_at || $user->otp_expires_at < now()) {
            return $this->validationErrorResponse([
                'otp' => ['OTP expired. Please request a new one.'],
            ]);
        }

        if ($user->otp != $request->otp) {
            return $this->validationErrorResponse([
                'otp' => ['Invalid OTP.'],
            ]);
        }

        // Update user verification status
        $user->email_verified_at = now();
        $user->otp               = null;
        $user->otp_expires_at    = null;
        $user->status            = USERSTATUSENUM::APPROVED;
        $user->save();

        $loginData                  = [];
        $tokens                     = $this->generateTokens($user, false);
        $loginData['refresh_token'] = $tokens['refreshToken'];
        $loginData['access_token']  = $tokens['accessToken'];
        $loginData['expire_at']     = $tokens['expire_at'];
        $loginData['auth']          = new UserResource($user);

        Auth::logout();
        Log::info('Login successful', ['email' => $request->email, 'user_id' => $user->uuid]);

        $this->setMessage('Login successful');
        return $this->createdResponse($loginData);
    }



    public function resendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required_without:user|email|exists:users,email',
            'user'  => 'required_without:email|exists:users,id'
        ]);

        // Find user by email or user_id
        $user = $request->has('email')
            ? User::where('email', $request->email)->first()
            : User::find($request->user);

        if (!$user) {
            return $this->validationErrorResponse([
                'user' => ['User not found.'],
            ]);
        }

        // Generate new OTP
        $otp = generateOtp();

        // Update user with new OTP and expiration
        $user->otp            = $otp;
        $user->otp_expires_at = now()->addMinutes(5);
        $user->save();

        // Send OTP email
        try {
            // Mail::to($user->email)->send(new SendOtpMail($otp));

            $resendData = [
                'message'        => 'A new OTP has been sent to your email.',
                'user'           => $user->uuid,
                'email'          => $user->email,
                'otp_expires_in' => '5 minutes'
            ];

            return $this->successResponse([
                'message' => 'A new OTP has been sent to your email.',
                'data'    => $resendData
            ], 200);
        } catch (\Exception $e) {
            Log::error('Failed to send OTP: ' . $e->getMessage());
            return $this->exceptionResponse($e, 500);
        }
    }

    public function login(LoginRequest $request)
    {
        $remember_me = $request->remember_me ?? false;

        $credentials = [
            'email'    => $request->email,
            'password' => $request->password,
        ];

        // Use the 'web' guard for credential validation
        if (!Auth::attempt($credentials, $remember_me)) {
            throw ValidationException::withMessages([
                'login' => [__('auth.failed')],
            ]);
        }

        // Get the authenticated user from the 'web' guard
        $user = Auth::user();

        if ($user && $user->status == UserStatusEnum::PENDING) {
            Auth::logout();

            $user->otp            = generateOtp();
            $user->otp_expires_at = now()->addMinutes(5);

            // Send OTP email
            // Mail::to($user->email)->send(new SendOtpMail($user->otp));

            $pendingUserData = [
                'user_id'        => $user->uuid,
                'email'          => $user->email,
                'status'         => UserStatusEnum::PENDING,
                'otp_expires_in' => self::OTP_EXPIRE_TIME . ' minutes',
                'is_verified'    => false
            ];

            Log::info('OTP sent for pending user', ['email' => $request->email, 'user_id' => $user->id]);

            return $this->successResponse([
                'message' => 'Your account is pending approval. OTP sent for verification.',
                'data'    => $pendingUserData
            ]);
        }

        $user->fcm_token = $request->fcm_token ?? null;

        // Generate tokens for API access
        $loginData = [];
        $tokens = $this->generateTokens($user, $remember_me);

        if ($remember_me) {
            $loginData['refresh_token'] = $tokens['refreshToken'];
        }

        $loginData['access_token'] = $tokens['accessToken'];
        $loginData['expire_at']    = $tokens['expire_at'];
        $loginData['auth']         = new UserResource($user);
        $loginData['is_verified']  = true;

        // Log out from web guard to prevent session persistence
        Auth::logout();
        Log::info('Login successful', ['email' => $request->email, 'user_id' => $user->id, 'credentials' => $credentials]);

        $this->setMessage('Login successful');
        return $this->createdResponse($loginData);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($request->has('fcm_token')) {
            $user->removeFcmToken($request->fcm_token);
            $user->save();
        }

        if ($user) {
            $user->currentAccessToken()->delete();
            Log::info('Logout successful', ['user_id' => $user->id]);
        }

        $this->setMessage('Logged out successfully');
        return $this->successResponse();
    }

    public function me(Request $request)
    {
        $user = $request->auth;
        return $this->successResponse(new UserResource($user));
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'old_password'     => 'required_without:user',
            'new_password'     => 'required|min:8',
            'confirm_password' => 'required_without:user|same:new_password',
            'user'             => 'sometimes|exists:users,uuid',
        ]);

        if ($request->has('user')) {
            $user = User::where('uuid', $request->user)->first();
        } else {
            $user = $request->user();
        }

        if ($request->has('old_password') && !Hash::check($request->old_password, $user->password)) {
            return $this->validationErrorResponse([
                'old_password' => ['The old password is incorrect.'],
            ]);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        Log::info('Password changed successfully', ['user_id' => $user->id]);
        $this->setMessage('Password changed successfully');
        return $this->updatedResponse();
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'first_name' => 'sometimes|required|string',
            'last_name'  => 'sometimes|required|string',
            'email'      => 'sometimes|required|email|unique:users,email,' . $request->auth->uuid . ',uuid',
            'phone'      => 'sometimes|required|string',
            'sites'      => 'sometimes|array',
            'sites.*'    => 'sometimes|exists:users,uuid',
        ]);

        $user = User::where('id', $request->auth->id)->first();

        $this->userRepository->update($request, $user->uuid);

        // sync sites for staffs
        if ($request->has('sites')) {
            $sites = User::whereIn('uuid', $request->sites)->pluck('id')->toArray();
            $user->userCompanies()->sync($sites);
        }

        $this->setMessage($request->message ?? 'Profile updated successfully');
        return $this->updatedResponse();
    }

    private function cacheKey(string $uuid): string
    {
        return "password_reset_{$uuid}";
    }

    private function verifiedCacheKey(string $uuid): string
    {
        return "password_reset_verified_{$uuid}";
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email|exists:users,email']);

        $user  = User::where('email', $request->email)->firstOrFail();
        $token = Str::random(20);
        $otp   = generateOtp();

        $this->storeToken($user, $token);

        $user->update([
            'otp'            => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        // Mail::to($user->email)->queue(new SendOtpMail($otp));

        Cache::put($this->cacheKey($user->uuid), [
            'email'     => $user->email,
            'otp_sent'  => true,
            'token'     => $token,
        ], now()->addMinutes(5));

        return $this->successResponse([
            'message' => 'OTP sent to your email.',
            'user_id' => $user->uuid,
        ]);
    }

    public function verifyPasswordResetOtp(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,uuid',
            'otp'     => 'required|numeric|digits:6',
        ]);

        $user  = User::whereUuid($request->user_id)->firstOrFail();
        $cache = Cache::get($this->cacheKey($user->uuid));

        if (! $cache) {
            return $this->validationErrorResponse([
                'user_id' => ['Password reset session expired.'],
            ]);
        }

        if (! $user->otp_expires_at || $user->otp_expires_at < now() || $user->otp != $request->otp) {
            return $this->validationErrorResponse(['otp' => ['Invalid or expired OTP.']]);
        }

        $user->update(['otp' => null, 'otp_expires_at' => null]);

        Cache::put($this->verifiedCacheKey($user->uuid), [
            'verified' => true,
            'token'    => $cache['token'],
        ], now()->addMinutes(60));

        return $this->successResponse([
            'message' => 'OTP verified successfully.',
            'token'   => $cache['token'],
            'user_id' => $user->uuid,
        ]);
    }

    public function setPassword(Request $request)
    {
        $request->validate([
            'user_id'          => 'required|exists:users,uuid',
            'token'            => 'required|string',
            'password'         => 'required|min:8',
            'confirm_password' => 'required|same:password',
        ]);

        $user = User::whereUuid($request->user_id)->firstOrFail();

        if (! $this->tokenExists($user, $request->token)) {
            return $this->validationErrorResponse(['token' => ['Invalid password reset token.']]);
        }

        $user->update(['password' => Hash::make($request->password)]);

        $this->deleteToken($user);
        Cache::forget($this->cacheKey($user->uuid));
        Cache::forget($this->verifiedCacheKey($user->uuid));

        return $this->successResponse(['message' => 'Password set successfully.']);
    }

    private function storeToken(User $user, string $token): void
    {
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => $token, 'created_at' => now()]
        );
    }

    private function deleteToken(User $user): void
    {
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
    }

    private function tokenExists(User $user, string $token): bool
    {
        return DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->where('token', $token)
            ->exists();
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'            => 'sometimes|string',
            'otp'              => 'sometimes|exists:users,otp',
            'password'         => 'required|min:8',
            'confirm_password' => 'required|same:password',
        ]);

        if ($request->token) {
            $passwordReset = DB::table('password_reset_tokens')
                ->where('token', $request->token)
                ->first();

            if (!$passwordReset) {
                Log::warning('Reset password failed: Invalid token', ['email' => $request->email]);
                return $this->validationErrorResponse([
                    'token' => ['The password reset token is invalid.'],
                ]);
            }

            DB::table('password_reset_tokens')->where('token', $request->token)->delete();
        }

        if ($request->otp) {
            $passwordReset = DB::table('users')
                ->where('otp', $request->otp)
                ->first();

            if (!$passwordReset) {
                Log::warning('Reset password failed: Invalid token', ['email' => $request->email]);
                return $this->validationErrorResponse([
                    'otp' => ['The password reset token is invalid.'],
                ]);
            }

            DB::table('users')->where('otp', $request->otp)->update(['otp' => null]);
        }

        $user = User::where('email', $passwordReset->email)->first();
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        $this->setMessage('Password reset successfully');

        return $this->successResponse();
    }

    public function refreshToken(Request $request)
    {
        $request->validate([
            'refresh_token' => 'required|string',
        ]);

        $refreshToken = PersonalAccessToken::findToken($request->refresh_token);

        if (!$refreshToken || !$refreshToken->tokenable || !in_array(TokenAbility::ISSUE_ACCESS_TOKEN, $refreshToken->abilities)) {
            Log::warning('Refresh token failed: Invalid or expired token', ['token' => $request->refresh_token]);
            return $this->validationErrorResponse([
                'refresh_token' => ['Invalid or expired refresh token'],
            ]);
        }

        $user = $refreshToken->tokenable;
        $user->tokens()->delete(); // Revoke all tokens

        $token = $this->generateTokens($user, true);

        Log::info('Token refreshed successfully', ['user_id' => $user->id]);
        return $this->successResponse([
            'access_token' => $token['accessToken'],
            'refresh_token' => $token['refreshToken'],
            'expire_at' => $token['expire_at'],
        ]);
    }

    public function generateTokens($user, $remember_me = false): array
    {
        $atExpireTime = now()->addMinutes(config('sanctum.expiration', 60));
        $rtExpireTime = now()->addMinutes(config('sanctum.rt_expiration', 10080)); // 7 days default

        $token = [];
        $token['accessToken'] = $user->createToken(
            'access_token',
            [TokenAbility::ACCESS_API],
            $atExpireTime
        )->plainTextToken;

        if ($remember_me) {
            $token['refreshToken'] = $user->createToken(
                'refresh_token',
                [TokenAbility::ISSUE_ACCESS_TOKEN],
                $rtExpireTime
            )->plainTextToken;
        } else {
            $token['refreshToken'] = null;
        }

        $token['expire_at'] = $atExpireTime->toDateTimeString();

        return $token;
    }

    public function generateAdminApiToken(Request $request)
    {
        // Revoke all previous tokens (recommended for admin dashboard)
        $request->auth->tokens()->delete();

        // Create new token
        $token = $request->user()->createToken('admin-dashboard-' . now()->timestamp);

        // Set as httpOnly, Secure, SameSite=Lax cookie (expires in 30 days)
        $cookie = Cookie::make(
            name: 'admin_api_token',
            value: $token->plainTextToken,
            minutes: 60 * 24 * 30, // 30 days
            path: '/',
            domain: null, // or config('session.domain')
            secure: true,  // HTTPS only
            httpOnly: true, // JS cannot access → prevents XSS theft
            sameSite: 'lax'
        );

        return response()->json([
            'message' => 'New API token generated and saved securely!'
        ])->withCookie($cookie);
    }

    //delete media 
    public function deleteMedia($id)
    {
        try {
            $media = Media::where('uuid', $id)->first();
            $media->delete();
            $this->setMessage('Media deleted successfully');
            return $this->updatedResponse($id);
        } catch (\Throwable $th) {
            return $this->customErrorResponse($th->getMessage(), 500);
        }
    }
}
