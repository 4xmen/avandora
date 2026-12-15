<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DiscountSaveRequest extends FormRequest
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
            //
            'title' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'type' => ['required', 'string', \Illuminate\Validation\Rule::in(\App\Models\Discount::$doscount_type)],
            'amount' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'regex:/\A[0-9]{1,18}(?:\.[0-9]{1,2})?\z/'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'code' => ['nullable', 'string', 'max:100'],
            'expire' => ['nullable', 'numeric'],
        ];
    }
}
