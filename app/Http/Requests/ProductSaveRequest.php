<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Product;
use App\Rules\ProductQuantities;
use Illuminate\Validation\Rule;

class ProductSaveRequest extends FormRequest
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
            return $item instanceof \App\Models\Product ? $rule->ignore($item) : $rule;
        };

        return [
            'name' => ['required', 'string', 'min:5', 'max:128', $unique('products', 'name')],
            'sku' => ['nullable', 'string', 'min:1', 'max:128', $unique('products', 'sku')],
            'desc' => ['nullable', 'string'],
            'table' => ['nullable', 'string'],
            'keyword' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'regex:/\A[0-9]{1,18}(?:\.[0-9]{1,2})?\z/'],
            'buy_price' => ['sometimes', 'required', 'numeric', 'min:0', 'decimal:0,2', 'regex:/\A[0-9]{1,18}(?:\.[0-9]{1,2})?\z/'],
            'status' => ['required', 'integer', 'in:0,1'],
            'stock_status' => ['nullable', 'string', \Illuminate\Validation\Rule::in(\App\Models\Product::$stock_status)],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'average_rating' => ['nullable', 'numeric', 'min:0', 'max:9.99', 'decimal:0,2'],
            'rating_count' => ['nullable', 'integer', 'min:0'],
            'virtual' => ['sometimes', 'boolean'],
            'downloadable' => ['sometimes', 'boolean'],
            'on_sale' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'array'],
            'excerpt' => ['required', 'string', 'min:5'],
            'active' => ['nullable', 'boolean'],
            'meta' => ['bail', 'sometimes', 'required', 'string', 'json', function ($attribute, $value, $fail) {
                $decoded = json_decode($value, true);
                if (!is_array($decoded)) {
                    $fail('The :attribute must contain a JSON object or array.');
                }
            }],
            'q' => ['bail', 'sometimes', 'required', 'string', new ProductQuantities($item instanceof Product ? $item : null)],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'cat' => ['nullable', 'array'],
            'cat.*' => ['integer', 'distinct', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'tags' => ['nullable', 'string'],
            'creators' => ['nullable', 'string'],
            'medias' => ['sometimes', 'array'],
            'medias.*' => ['bail', 'required', 'integer', 'distinct', function ($attribute, $value, $fail) use ($item) {
                if (!($item instanceof Product) || !$item->media()->whereKey($value)->exists()) {
                    $fail('The selected :attribute does not belong to this product.');
                }
            }],
            'index_image' => ['nullable', 'integer', 'min:0', 'max:255'],
            'image.*' => ['nullable','image','mimes:jpeg,png,jpg,gif,svg','max:'.getMaxUploadSizeInKilobytes()],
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
