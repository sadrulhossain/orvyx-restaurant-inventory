<?php

namespace App\Http\Requests\Api\V1;

use App\Models\RecipeLine;
use Illuminate\Foundation\Http\FormRequest;

/** The item of a line is fixed: another item is another line. */
class UpdateRecipeLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', RecipeLine::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return RecipeLineRules::rules(some: true);
    }
}
