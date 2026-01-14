<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\ContactUsRepositoryInterface;
use Modules\General\Http\Requests\ContactUsRequest;
use Modules\General\Transformers\ContactUsCollection;
use Modules\General\Transformers\ContactUsResource;

class ContactUsController extends Controller
{
    public function __construct(protected ContactUsRepositoryInterface $contactusRepository) {}

    public function index()
    {
        $contactuss = $this->contactusRepository->all();
        //$payload = new ContactUsCollection($contactuss);

        $this->setView('Backend/ContactUs/Index');
        return $this->listResponse($contactuss);
    }

    public function create()
    {
        $this->setView('Backend/ContactUs/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $contactus = $this->contactusRepository->findOne($id);
        $payload = new ContactUsResource($contactus);

        $this->setView('Backend/ContactUs/Edit');
        return $this->editResponse($payload);
    }

    public function store(ContactUsRequest $request)
    {
        $contactus = $this->contactusRepository->store($request);
        $payload = new ContactUsResource($contactus);

        $this->setRoute('admin.contactuss.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $contactus = $this->contactusRepository->findByUuid($uuid);
        $payload = new ContactUsResource($contactus);

        return $this->showResponse($payload);
    }

    public function update(ContactUsRequest $request, $uuid)
    {
        $contactus = $this->contactusRepository->update($request, $uuid);
        $payload = new ContactUsResource($contactus);

        $this->setRoute('admin.contactuss.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->contactusRepository->destroy($uuid);

        $this->setMessage(__('ContactUs Delete Success...'));
        return $this->deletedResponse();
    }
}