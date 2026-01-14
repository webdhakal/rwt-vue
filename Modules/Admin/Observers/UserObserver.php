<?php

namespace Modules\Admin\Observers;

use App\Mail\RegisterAdmin;
use App\Mail\RegisterUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Admin\Entities\User;
use Modules\General\Services\MailService;

class UserObserver
{
    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
        $isAuth = request()?->auth;

        $mailData = [
            'user' => $user,
        ];

        if ($isAuth) {
            $token = Str::random(20);

            $this->storeToken($user, $token);

            $setPasswordUrl = frontUrl('set-password', [
                'token'   => $token,
                'user_id' => $user->uuid
            ]);

            $mailData['setPasswordUrl'] = $setPasswordUrl;
            $mailData['addedBy'] = $user?->addedBy;
        } else {
            $loginUrl = frontUrl('login');
            $mailData['loginUrl'] = $loginUrl;
        }

        MailService::send(
            recipients: $mailData['user'],
            userMailableClass: RegisterUser::class,
            data: $mailData,
            includeAdmin: true,
            adminMailableClass: RegisterAdmin::class
        );
    }

    public function saved(User $user): void
    {
        // ✅ Update name only if first_name or last_name changed
        if ($user->wasChanged(['first_name', 'last_name'])) {
            $fullName = trim(
                collect([$user->first_name, $user->last_name])
                    ->filter()
                    ->implode(' ')
            );

            // Prevent infinite loop
            if ($user->name !== $fullName) {
                $user->updateQuietly([
                    'name' => $fullName,
                ]);
            }
        }

        $sites = array_filter((array) request()->input('sites', []));

        if (!empty($sites)) {
            $records = collect($sites)->map(fn($siteId) => [
                'user_id'    => $user->id,
                'company_id' => $siteId,
                'is_active'  => false,
            ])->toArray();

            DB::table('company_user')->upsert(
                $records,
                ['user_id', 'company_id'],
                ['is_active']
            );
        }
    }

    /**
     * Handle the User "updated" event.
     */
    public function updated(User $user): void {}

    /**
     * Handle the User "deleted" event.
     */
    public function deleted(User $user): void {}

    /**
     * Handle the User "restored" event.
     */
    public function restored(User $user): void {}

    /**
     * Handle the User "force deleted" event.
     */
    public function forceDeleted(User $user): void {}

    private function storeToken(User $user, string $token): void
    {
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => $token, 'created_at' => now()]
        );
    }

    private function sendUserEmail(User $user): void
    {
        $isAuth = request()?->auth;

        $mailData = [
            'user' => $user,
        ];

        if ($isAuth) {
            $token = Str::random(20);

            $this->storeToken($user, $token);

            $mailData['setPasswordUrl'] = frontUrl('set-password', [
                'token'   => $token,
                'user_id' => $user->uuid,
            ]);

            $mailData['addedBy'] = $user?->addedBy;
        } else {
            $mailData['loginUrl'] = frontUrl('login');
        }

        MailService::send(
            recipients: $user,
            userMailableClass: RegisterUser::class,
            data: $mailData,
            includeAdmin: true,
            adminMailableClass: RegisterAdmin::class
        );
    }
}
