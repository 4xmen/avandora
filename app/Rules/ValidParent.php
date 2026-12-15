<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/** Validate an active parent and prevent cycles along its ancestor chain. */
class ValidParent implements ValidationRule
{
    public function __construct(private string $modelClass, private ?Model $item = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $seen = [];
        if ($this->item && $this->item->exists) {
            $seen[(string) $this->item->getKey()] = true;
        }
        $id = $value;
        while ($id !== null) {
            if (isset($seen[(string) $id])) {
                $fail('The :attribute must not create a circular parent relationship.');
                return;
            }
            $seen[(string) $id] = true;
            $parent = ($this->modelClass)::query()->find($id);
            if (!$parent) {
                $fail('The selected :attribute is invalid.');
                return;
            }
            $id = $parent->parent_id;
        }
    }
}
