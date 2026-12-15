<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SliderSaveRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string','min:1'],
            'status' => ['required', 'boolean'],
            'data' => [
                'bail', 'nullable', 'string', 'json',
                function ($attribute, $value, $fail) {
                    $items = json_decode($value);
                    if (!is_array($items)) {
                        $fail(__('The slider data must be a JSON array.'));
                        return;
                    }
                    foreach ($items as $item) {
                        if (!is_object($item) || !isset($item->key) || !is_string($item->key)
                            || !property_exists($item, 'value')
                            || ($item->value !== null && !is_scalar($item->value))) {
                            $fail(__('Each slider data item must have a string key and a scalar or null value.'));
                            return;
                        }
                    }
                },
            ],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:'.getMaxUploadSizeInKilobytes()],
        ];
    }
}
