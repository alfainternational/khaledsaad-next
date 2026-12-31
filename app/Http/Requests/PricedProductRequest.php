<?php

namespace App\Http\Requests;

use App\Domain\Lab\Services\PricingSheet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PricedProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // open to visitors; PricingSheet only ever touches the caller's own list
    }

    public function rules(): array
    {
        $amount = ['nullable', 'numeric', 'min:0', 'max:99999999'];

        return ['name' => ['required', 'string', 'max:120']]
            + array_fill_keys([...PricingSheet::COSTS, 'price'], $amount)
            + ['fees' => ['nullable', 'numeric', 'min:0', 'max:99'], 'margin' => ['nullable', 'numeric', 'min:0', 'max:99']];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && array_sum($this->amounts(PricingSheet::COSTS)) <= 0) {
                $validator->errors()->add('cost', 'اكتب تكلفة واحدة على الأقل أكبر من صفر.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اكتب اسم المنتج.', 'name.max' => 'اسم المنتج أطول من 120 حرفاً.',
            '*.numeric' => 'اكتب رقماً.', '*.min' => 'لا يقبل هذا الحقل رقماً سالباً.', '*.max' => 'هذا الرقم أكبر من المسموح.',
        ];
    }

    /** @return array<string, float> */
    public function amounts(array $keys = PricingSheet::FIELDS): array
    {
        return collect($keys)->mapWithKeys(fn (string $key) => [$key => (float) $this->input($key)])->all();
    }
}
