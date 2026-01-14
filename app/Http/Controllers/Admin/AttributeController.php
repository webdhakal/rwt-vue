<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AttributeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $attributes = Attribute::query()->with('attribute_values')->paginate(10)->withQueryString();
        return Inertia::render(
            'Admin/Attributes/Index',
            [
                'attributes' => $attributes,
                'filters' => request()->all(['search', 'field', 'direction']),

            ]
        );
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate(
            [
                'name' => 'required|unique:attributes,name',
                'attribute_values' => 'nullable|array|distinct:strict',
                'attribute_values.*.value' => 'required|unique:attribute_values,value',
            ],
            [],
            ['attribute_values.*.value' => 'attribute value']
        );

        try {
            $attribute = Attribute::create([
                'name' => $request->input('name'),
                'active' => $request->input('active') ?? null,
            ]);

            $attribute->attribute_values()->createMany($request->attribute_values);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Something\'s went wrong, please try again later.');
        }

        return redirect()->back()->with('success', "Attribute created successfully");
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate(
            [
                'name' => "required|unique:attributes,name,$id",
                'attribute_values' => 'nullable|array',
                'attribute_values.*.value' => 'required|distinct:ignore_case',
            ],
            [],
            ['attribute_values.*.value' => 'attribute value']
        );

        try {
            $attribute = Attribute::findOrFail($id);
            $attribute->update([
                'name' => $request->input('name'),
                'active' => $request->input('active'),
            ]);

            foreach ($request->attribute_values as $attribute_value) {
                $attribute->attribute_values()->updateOrCreate(
                    ['id' => $attribute_value['id'] ?? null],
                    ['value' => $attribute_value['value']]
                );
            }
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->back()->with('error', "Attribute is invalid");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Something\'s went wrong, please try again later.');
        }

        return redirect()->back()->with('success', "Attribute created successfully");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($attribute)
    {
        try {
            $attribute = Attribute::find($attribute);
            $attribute->delete();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Something\'s went wrong, please try again later.');
        }
        return redirect()->back()->with('success', "Attribute deleted successfully");
    }
    /**
     * Remove the specified resource from relationship.
     */
    public function attributeValueDestroy($value_id)
    {
        try {
            $attributeValue = AttributeValue::findOrFail($value_id);
            $attributeValue->delete();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Something\'s went wrong, please try again later.');
        }
        return redirect()->back()->with('success', "Attribute value deleted successfully");
    }
}
