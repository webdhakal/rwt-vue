<?php

namespace App\Actions\Company;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Admin\Repositories\CompanyRepository;
use Modules\Admin\Repositories\UserRepository;

class AssignUserToCompanyAction
{
    public function __construct(
        protected CompanyRepository $companyRepository,
        protected UserRepository $userRepository
    ) {}

    public function __invoke(Request $request, array $validated): array
    {
        // Determine company
        if (empty($validated['company'])) {
            $companyId = $request->auth->currentSite->id;
        } else {
            $companyId = $this->companyRepository
                ->findByUuid($validated['company'])
                ->id;
        }

        $userId = $this->userRepository
            ->findByUuid($validated['user'])
            ->id;

        DB::table('company_user')->updateOrInsert(
            [
                'user_id'    => $userId,
                'company_id' => $companyId,
            ],
            [
                'is_active' => true,
            ]
        );

        return [
            'company'   => $validated['company'] ?? null,
            'user'      => $validated['user'],
            'is_active' => true,
        ];
    }
}
