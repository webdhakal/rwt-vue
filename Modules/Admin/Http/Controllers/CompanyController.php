<?php

namespace Modules\Admin\Http\Controllers;

use App\Actions\Company\AssignUserToCompanyAction;
use App\Actions\Company\SwitchCompanyAction;
use App\Base\BaseController as Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Admin\Interfaces\CompanyRepositoryInterface;
use Modules\Admin\Http\Requests\CompanyRequest;
use Modules\Admin\Interfaces\UserRepositoryInterface;
use Modules\Admin\Transformers\CompanyCollection;
use Modules\Admin\Transformers\CompanyResource;
use Modules\General\Enums\WalletRecurringTypeEnum;

class CompanyController extends Controller
{
    public function __construct(protected CompanyRepositoryInterface $companyRepository, protected UserRepositoryInterface $userRepository) {}

    public function index()
    {
        $companies = $this->companyRepository->all();
        $payload = new CompanyCollection($companies);

        $creditTypes = makeEnumOptions(WalletRecurringTypeEnum::class);

        $this->setCompact(compact('creditTypes'));
        $this->setView('Backend/Company/Index');

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $company = $this->companyRepository->findOne($id);
        $payload = new CompanyResource($company);

        return $this->editResponse($payload);
    }

    public function store(CompanyRequest $request)
    {
        $company = $this->companyRepository->store($request);
        $payload = new CompanyResource($company);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $company = $this->companyRepository->findByUuid($uuid);
        $payload = new CompanyResource($company);

        return $this->showResponse($payload);
    }

    public function update(CompanyRequest $request, $uuid)
    {
        $company = $this->companyRepository->update($request, $uuid);
        $payload = new CompanyResource($company);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->companyRepository->destroy($uuid);

        $this->setMessage(__('Company Delete Success...'));
        return $this->deletedResponse();
    }

    public function switchCompany(
        Request $request,
        string $companyUuid,
        SwitchCompanyAction $action
    ) {
        try {
            $company = $action($request, $companyUuid);

            $payload = CompanyResource::make($company);
            $this->setMessage('Company assigned successfully');

            return $this->successResponse($payload);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e->getMessage());
        }
    }

    public function assignToCompany(
        Request $request,
        AssignUserToCompanyAction $action
    ) {
        $validated = $request->validate([
            'company' => 'nullable|exists:companies,uuid',
            'user'    => 'required|exists:users,uuid',
        ]);

        $payload = $action($request, $validated);

        $this->setMessage('User assigned successfully');
        return $this->successResponse($payload);
    }

    public function mySites(Request $request)
    {
        $currentCompanySites = $request->auth?->currentSite?->sites;

        if (!$currentCompanySites || $currentCompanySites->isEmpty()) {
            $currentCompanySites = $request->auth->sites;
        }

        if (!$currentCompanySites || $currentCompanySites->isEmpty()) {
            $this->setMessage('No any sites are assigned for you!');
            return $this->successResponse([]);
        }

        $payload = CompanyResource::collection($currentCompanySites);

        return $this->successResponse($payload);
    }
}
