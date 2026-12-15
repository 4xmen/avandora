<?php

namespace App\Rules;

use App\Models\Menu;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MenuEntries implements ValidationRule
{
    public function __construct(private ?Menu $menu = null, private bool $removed = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $entries = is_string($value) ? json_decode($value) : null;
        if (!is_array($entries)) {
            $fail('The :attribute must be a JSON list.');
            return;
        }
        $seen = [];
        $owns = fn ($id) => $this->menu && $this->menu->items()->whereKey($id)->exists();
        foreach ($entries as $entry) {
            if ($this->removed) {
                $validator = Validator::make(['id' => $entry], ['id' => ['required', 'integer', 'min:1']]);
                if ($validator->fails() || !$owns($entry) || isset($seen[(string) (int) $entry])) {
                    $fail('The :attribute contains an invalid, duplicate or unrelated item ID.');
                    return;
                }
                $seen[(string) (int) $entry] = true;
                continue;
            }
            if (!($entry instanceof \stdClass)) {
                $fail('Each menu item must be an object.');
                return;
            }
            $validator = Validator::make((array) $entry, [
                'id' => ['present', 'nullable', 'integer', 'min:1'],
                'title' => ['required', 'string'],
                'kind' => ['required', Rule::in(['direct', 'module'])],
                'sort' => ['required', 'integer', 'min:0', 'max:4294967295'],
                'parent' => ['present', 'nullable', 'integer', 'min:1', 'max:4294967295'],
                'icon' => ['nullable', 'string', 'max:255'],
                'meta' => ['nullable', 'string', 'required_if:kind,direct'],
                'menuable_id' => ['nullable', 'integer', 'min:1', 'required_if:kind,module'],
                'menuable_type' => ['nullable', 'string', Rule::in(Menu::$mrohps), 'required_if:kind,module'],
            ]);
            if ($validator->fails()) {
                $fail('The :attribute contains an invalid menu item.');
                return;
            }
            if ($entry->id !== null) {
                $id = (string) (int) $entry->id;
                if (isset($seen[$id]) || !$owns($entry->id)) {
                    $fail('The :attribute contains a duplicate or unrelated item.');
                    return;
                }
                $seen[$id] = true;
            }
            if ($entry->parent !== null && !$owns($entry->parent)) {
                $fail('The :attribute contains an unrelated parent.');
                return;
            }
            if ($entry->kind === 'module') {
                $type = $entry->menuable_type; // Validated against the model allowlist above.
                if (!$type::query()->whereKey($entry->menuable_id)->exists()) {
                    $fail('The :attribute contains a missing module target.');
                    return;
                }
            }
        }
    }
}
