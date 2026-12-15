<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TicketUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Preserve the admin route's existing access checks.
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(Ticket::$ticket_statuses)],
            'answer' => ['nullable', 'string'],
            'answers' => ['sometimes', 'array'],
            'answers.*' => ['nullable', 'string'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $item = $this->route('item');
            $answers = $this->input('answers', []);
            if (!($item instanceof Ticket) || !is_array($answers)) {
                return;
            }
            $allowed = $item->subTickets()->pluck('id')->map(fn ($id) => (string) $id)->all();
            foreach (array_keys($answers) as $id) {
                if (!in_array((string) $id, $allowed, true)) {
                    $validator->errors()->add('answers', __('An answer does not belong to this ticket.'));
                    break;
                }
            }
        }];
    }
}
