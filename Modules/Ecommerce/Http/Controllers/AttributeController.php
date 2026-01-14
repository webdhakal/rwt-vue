<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;
use Modules\Ecommerce\Entities\AttributeValue;
use Modules\Ecommerce\Interfaces\AttributeRepositoryInterface;
use Modules\Ecommerce\Http\Requests\AttributeRequest;
use Modules\Ecommerce\Transformers\AttributeCollection;
use Modules\Ecommerce\Transformers\AttributeResource;

class AttributeController extends Controller
{
    public function __construct(protected AttributeRepositoryInterface $attributeRepository) {}

    public function index()
    {
        $attributes = $this->attributeRepository->all();

        $payload = new AttributeCollection($attributes);

        $this->setView('Backend/Attribute/Index');
        $this->setMessage(__('ProductAttribute fetched successfully'));

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $attribute = $this->attributeRepository->findOne($id);
        $payload = new AttributeResource($attribute);

        return $this->editResponse($payload);
    }

    public function store(AttributeRequest $request)
    {
        // dd($request->all());

        $attribute = $this->attributeRepository->store($request);

        // add attribute values
        $attribute->attribute_values()->createMany($request->attribute_values);

        $payload = new AttributeResource($attribute);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $attribute = $this->attributeRepository->findByUuid($uuid);
        $payload = new AttributeResource($attribute);

        return $this->showResponse($payload);
    }

    public function update(AttributeRequest $request, $uuid)
    {
        $attribute = $this->attributeRepository->update($request, $uuid);

        foreach ($request->attribute_values as $attribute_value) {
            $attribute->attribute_values()->updateOrCreate(
                ['id' => $attribute_value['id'] ?? null],
                ['custom_fields' => $attribute_value['custom_fields']]
            );
        }

        $payload = new AttributeResource($attribute);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->attributeRepository->destroy($uuid);

        $this->setMessage(__('Attribute Delete Success...'));
        return $this->deletedResponse();
    }

    /**
     * Remove the specified resource from relationship.
     */
    public function destroyAttributeValue($id)
    {
        try {
            $attributeValue = AttributeValue::findOrFail($id);
            $attributeValue->delete();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Something\'s went wrong, please try again later.');
        }

        return redirect()->back()->with('success', "Attribute value deleted successfully");
    }
}
