<?php

namespace App\Actions\Company;

use Illuminate\Http\Request;
use Modules\Admin\Repositories\CompanyRepository;

class SwitchCompanyAction
{
    public function __construct(
        protected CompanyRepository $companyRepository
    ) {}

    public function __invoke(Request $request, string $companyUuid)
    {
        $company = $this->companyRepository->findByUuid($companyUuid);

        if (!$company) {
            throw new \Exception('Company not exists');
        }

        // Deactivate all companies for this admin
        $request->auth->sites()->update([
            'company_user.is_active' => false,
        ]);

        // Activate selected company
        $request->auth->sites()->updateExistingPivot(
            $company->id,
            ['is_active' => true]
        );

        return $company;
    }
}
