<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Category;
use App\Rules\ValidParent;

class CategorySaveRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return  auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $item = $this->route('item');

        return [
            'name' => ['required', 'string', 'min:2', 'max:128'],
            'subtitle' => ['nullable', 'string',],
            'icon' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'file', 'mimes:jpg,svg,png'],
            'bg' => ['nullable', 'file', 'mimes:jpg,svg,png'],
            'description' => ['nullable', 'string',],
            'parent_id' => ['bail', 'nullable', 'integer', 'min:1', 'max:4294967295', new ValidParent(Category::class, $item instanceof Category ? $item : null)],
            'canonical' => ['nullable', 'url', 'min:5', 'max:128'],
            'default_markup' => [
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
            ],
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
