<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Recipe;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Recipe::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return RecipeRules::rules($this->recipe());
    }

    /** @return list<callable> */
    public function after(): array
    {
        return $this->exists('output_item_id') ? [RecipeRules::consistent($this->recipe(), $this->filled('output_item_id') ? $this->integer('output_item_id') : null)] : [];
    }

    private function recipe(): Recipe
    {
        /** @var Recipe */
        return $this->route('recipe');
    }
}
