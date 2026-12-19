<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Menu;
use App\Rules\MenuEntries;
use Illuminate\Validation\Validator;

class MenuSaveRequest extends FormRequest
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
        $menu = $item instanceof Menu ? $item : null;

        return [
            'name' => ['required','string','max:255','min:2'],
            'items' => ['bail', 'sometimes', 'required', 'string', new MenuEntries($menu)],
            'removed' => ['bail', 'sometimes', 'required', 'string', new MenuEntries($menu, true)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('items') || $validator->errors()->has('removed')) {
                return;
            }
            $menu = $this->route('item');
            if (!($menu instanceof Menu)) {
                return;
            }
            $graph = $menu->items()->pluck('parent', 'id')->all();
            $removed = json_decode($this->input('removed', '[]'));
            $entries = json_decode($this->input('items', '[]'));
            foreach ($entries as $entry) {
                if ($entry->id !== null) {
                    if (in_array((int) $entry->id, array_map('intval', $removed), true)) {
                        $validator->errors()->add('items', __('An item cannot be updated and removed in the same request.'));
                        return;
                    }
                    $graph[(int) $entry->id] = $entry->parent;
                } elseif ($entry->parent !== null && in_array((int) $entry->parent, array_map('intval', $removed), true)) {
                    $validator->errors()->add('items', __('A parent cannot be removed while it is in use.'));
                    return;
                }
            }
            foreach ($removed as $id) {
                unset($graph[(int) $id]);
            }
            foreach ($graph as $id => $parent) {
                $seen = [$id => true];
                while ($parent !== null) {
                    $parent = (int) $parent;
                    if (isset($seen[$parent]) || !array_key_exists($parent, $graph)) {
                        $validator->errors()->add('items', __('Menu items must have valid, non-circular parent relationships.'));
                        return;
                    }
                    $seen[$parent] = true;
                    $parent = $graph[$parent];
                }
            }
        }];
    }
}
