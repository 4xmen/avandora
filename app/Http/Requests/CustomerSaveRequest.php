<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CustomerSaveRequest extends FormRequest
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
        $item = $this->route('item');
        $unique = static function (string $table, string $column) use ($item) {
            $rule = \Illuminate\Validation\Rule::unique($table, $column);
            return $item instanceof \App\Models\Customer ? $rule->ignore($item) : $rule;
        };

        return [
            //
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $unique('customers', 'email')],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'mobile'=> ['required', 'string', 'min:10', 'max:15', $unique('customers', 'mobile')],
            'height' => ['nullable', 'integer', 'between:-2147483648,2147483647'],
            'weight' => ['nullable', 'numeric'],
            'sex' => ['required', 'in:MALE,FEMALE'],
            'dob' => ['nullable', 'numeric'],
            'description' => ['nullable', 'string'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg','max:2048'],
        ];
    }
}
