<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Recipe;
use Illuminate\Foundation\Http\FormRequest;

class StoreRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Recipe::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return RecipeRules::rules();
    }
}
