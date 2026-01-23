<?php

namespace Modules\Admin\Listeners;

use Modules\Admin\Events\CompanyCreatedEvent;

class CompanyCreatedListener
{
    public function handle(CompanyCreatedEvent $event): void
    {
        if (! $event->user) {
            return;
        }

        // make active to true only for first site
        $isActive = request()->auth->currentSite == null;

        // Attach admin to company
        $event->company->admin()->syncWithPivotValues(
            [$event->user->id],
            ['is_active' => $isActive]
        );
    }
}
