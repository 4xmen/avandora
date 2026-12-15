<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\Page;
use App\Rules\ValidParent;

class PageSaveRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $item = $this->route('item');

        return [
            'title' => ['required', 'string', 'max:255', 'min:2'],
            'subtitle' => ['nullable', 'string', 'max:2048'],
            'body' => ['required', 'string', 'min:5'],
            'status' => ['required', 'integer', 'in:0,1'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
            'icon' => ['nullable', 'string', 'min:3', 'max:128'],
            'parent_id' => ['bail', 'nullable', 'integer', 'min:1', 'max:4294967295', new ValidParent(Page::class, $item instanceof Page ? $item : null)],
            'canonical' => ['nullable', 'url', 'min:5', 'max:128'],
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
