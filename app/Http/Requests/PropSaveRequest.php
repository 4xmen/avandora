<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PropSaveRequest extends FormRequest
{


    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return  auth()->check() ;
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
            return $item instanceof \App\Models\Prop ? $rule->ignore($item) : $rule;
        };

        return [
            'name' => ['required', 'string', 'min:2', 'max:90', $unique('props', 'name')],
            'label' => 'string|required|min:2|max:90',
//            'category' => 'required|exists:cats,id',
            'icon'=> 'nullable|string|max:128',
            'type' => ['required', 'string', 'max:60', \Illuminate\Validation\Rule::in(\App\Models\Prop::$prop_types)],
            'width' => ['required', 'string', 'max:300'],
            'required' => ['required', 'boolean'],
            'searchable' => ['required', 'boolean'],
            'unit' => ['nullable', 'string']
        ];
    }
}
