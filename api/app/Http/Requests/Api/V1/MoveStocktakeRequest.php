<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Submit or cancel a count (update), or approve it or send it back for recounting (approve). */
class MoveStocktakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $to = (string) $this->input('status');

        return $this->user()?->can($to === 'approved' || ($to === 'counting' && $this->route('stocktake')?->status === 'submitted') ? 'stocktakes.approve' : 'stocktakes.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['status' => ['required', Rule::in(['submitted', 'approved', 'counting', 'cancelled'])]];
    }
}
