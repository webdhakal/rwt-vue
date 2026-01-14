<?php

namespace Modules\Admin\Listeners;

use Modules\Admin\Events\CompanyCreatedEvent;
use App\Enums\UserRoleEnum;

class CompanyCreatedListener
{
    public function handle(CompanyCreatedEvent $event): void
    {
        if (! $event->user) {
            return;
        }

        // makes only active for company
        $isActive =  !request()->has('is_site');

        // Attach admin to company
        $event->company->admin()->syncWithPivotValues(
            [$event->user->id],
            ['is_active' => $isActive]
        );
    }
}
