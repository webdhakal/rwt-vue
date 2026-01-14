<?php

namespace Modules\Admin\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Admin\Entities\Company;
use Modules\Admin\Entities\User;

class CompanyCreatedEvent
{
    use Dispatchable, SerializesModels;

    public Company $company;
    public ?User $user;

    public function __construct(Company $company, ?User $user)
    {
        $this->company = $company;
        $this->user = $user;
    }
}
