<?php

namespace Modules\Ecommerce\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class AttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return [
                'name' => [
                    'required',
                    Rule::unique('attributes', 'name'),
                ],

                'attribute_values' => 'required|array',

                'attribute_values.*.custom_fields.text' => 'required',
                'attribute_values.*.custom_fields.code' => 'required',
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'name' => [
                    'required',
                    Rule::unique('attributes', 'name')
                        ->ignore($this->route('product_attribute')),
                ],

                'attribute_values' => 'nullable|array',

                'attribute_values.*.custom_fields.text' => 'required',
                'attribute_values.*.custom_fields.code' => 'required',
            ];
        }

        return [];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            foreach ($this->input('attribute_values', []) as $index => $value) {
                $text = $value['custom_fields']['text'] ?? null;
                $code = $value['custom_fields']['code'] ?? null;
                $id   = $value['id'] ?? null;

                if (!$text || !$code) {
                    continue;
                }

                // TEXT UNIQUE
                $textQuery = DB::table('attribute_values')
                    ->where('custom_fields->text', $text);

                if ($id) {
                    $textQuery->where('id', '!=', $id);
                }

                if ($textQuery->exists()) {
                    $validator->errors()->add(
                        "attribute_values.$index.text",
                        'The text has already been taken.'
                    );
                }

                // CODE UNIQUE
                $codeQuery = DB::table('attribute_values')
                    ->where('custom_fields->code', $code);

                if ($id) {
                    $codeQuery->where('id', '!=', $id);
                }

                if ($codeQuery->exists()) {
                    $validator->errors()->add(
                        "attribute_values.$index.code",
                        'The code has already been taken.'
                    );
                }
            }
        });
    }
}
