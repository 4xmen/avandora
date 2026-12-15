<?php

namespace App\Rules;

use App\Models\Product;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Validator;

class ProductQuantities implements ValidationRule
{
    public function __construct(private ?Product $product = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $entries = is_string($value) ? json_decode($value) : null;
        if (!is_array($entries)) {
            $fail('The :attribute must be a JSON list of quantities.');
            return;
        }
        $seen = [];
        foreach ($entries as $entry) {
            if (!($entry instanceof \stdClass)) {
                $fail('Each quantity must be an object.');
                return;
            }
            $validator = Validator::make((array) $entry, [
                'id' => ['present', 'nullable', 'integer', 'min:1'],
                'image' => ['present', 'nullable', 'integer', 'min:0'],
                'count' => ['required', 'integer', 'min:0', 'max:4294967295'],
                'price' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'regex:/\A[0-9]{1,18}(?:\.[0-9]{1,2})?\z/'],
                'data' => ['present'],
            ]);
            if ($validator->fails() || (!is_array($entry->data ?? null) && !(($entry->data ?? null) instanceof \stdClass) && ($entry->data ?? null) !== null)) {
                $fail('The :attribute contains an invalid quantity.');
                return;
            }
            if ($entry->id !== null) {
                $id = (string) (int) $entry->id;
                if (isset($seen[$id]) || !$this->product || !$this->product->quantities()->whereKey($entry->id)->exists()) {
                    $fail('The :attribute contains a duplicate or unrelated quantity.');
                    return;
                }
                $seen[$id] = true;
            }
        }
    }
}
