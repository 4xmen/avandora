<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserSaveRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() and auth()->user()->hasRole('developer|admin');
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
            return $item instanceof \App\Models\User ? $rule->ignore($item) : $rule;
        };

        return [
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'min:10', 'max:20'],
            'role' => ['required', 'string', \Illuminate\Validation\Rule::in(\App\Models\User::$roles)],
            'avatar' => ['nullable', 'image', 'mimes:jpeg', 'max:2048'],
            'email' => ['required', 'string', 'email', 'max:255', $unique('users', 'email')],
            'password' => ['string', 'min:8', 'confirmed', 'nullable'],
            'markups' => [
                'nullable',
                'string',
                function ($attribute, $value, $fail) {
                    if (! isValidJsonLd($value)) {
                        $fail(__(
                            'The :A field must contain a valid JSON-LD script. `<script type="application/ld+json"> VALID JSON </script>`',
                            ['A' => $attribute]
                        ));
                    }
                },
            ]
        ];
    }
}
