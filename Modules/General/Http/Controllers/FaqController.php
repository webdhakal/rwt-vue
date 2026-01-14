<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\FaqRepositoryInterface;
use Modules\General\Http\Requests\FaqRequest;
use Modules\General\Transformers\FaqCollection;
use Modules\General\Transformers\FaqResource;

class FaqController extends Controller
{
    public function __construct(protected FaqRepositoryInterface $faqRepository) {}

    public function index()
    {
        $faqs = $this->faqRepository->all();
        $payload = new FaqCollection($faqs);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $faq = $this->faqRepository->findOne($id);
        $payload = new FaqResource($faq);

        return $this->editResponse($payload);
    }

    public function store(FaqRequest $request)
    {
        $faq = $this->faqRepository->store($request);
        $payload = new FaqResource($faq);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $faq = $this->faqRepository->findByUuid($uuid);
        $payload = new FaqResource($faq);

        return $this->showResponse($payload);
    }

    public function update(FaqRequest $request, $uuid)
    {
        $faq = $this->faqRepository->update($request, $uuid);
        $payload = new FaqResource($faq);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->faqRepository->destroy($uuid);

        $this->setMessage(__('Faq Delete Success...'));
        return $this->deletedResponse();
    }
}