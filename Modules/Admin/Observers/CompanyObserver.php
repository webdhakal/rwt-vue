<?php

namespace Modules\Admin\Observers;

use App\Actions\Company\SwitchCompanyAction;
use App\Enums\UserRoleEnum;
use Modules\Admin\Entities\Company;

class CompanyObserver
{
    /**
     * Handle the Company "created" event.
     */
    public function creating(Company $company): void
    {
        if (request()->has('is_site')) {
            $company->custom_fields = [
                'is_address' => true
            ];
        }
    }

    public function created(Company $company): void
    {
        // Assign ADMIN role
        if (!request()->auth->hasRole([UserRoleEnum::adminRoleUser()])) {
            request()->auth->syncRoles([UserRoleEnum::ADMIN->value]);
        }

        if (!request()->has('is_site')) {
            $site = request()->auth
                ->sites()
                ->wherePivot('is_active', true)
                ->first();

            if (!$site) {
                return;
            }

            $site->update([
                'parent_id' => $company->id,
                // 'custom_fields' => array_merge(
                //     $site->custom_fields ?? [],
                //     ['is_address' => false]
                // ),
            ]);

            // switch company
            app(SwitchCompanyAction::class)(
                request(),
                $company->uuid
            );
        }
    }

    /**
     * Handle the Company "updated" event.
     */
    public function updated(Company $company): void {}

    /**
     * Handle the Company "deleted" event.
     */
    public function deleted(Company $company): void {}

    /**
     * Handle the Company "restored" event.
     */
    public function restored(Company $company): void {}

    /**
     * Handle the Company "force deleted" event.
     */
    public function forceDeleted(Company $company): void {}
}
