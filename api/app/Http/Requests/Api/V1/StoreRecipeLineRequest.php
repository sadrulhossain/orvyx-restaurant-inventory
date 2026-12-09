<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Item;
use App\Models\Recipe;
use App\Models\RecipeLine;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRecipeLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', RecipeLine::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'item_id' => ['required', 'integer', Rule::exists('items', 'id')->where('active', true), Rule::unique('recipe_lines', 'item_id')->where('recipe_id', $this->recipe()->id)],
            ...RecipeLineRules::rules(),
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $recipe = $this->recipe();
            $output = $recipe->output_item_id;

            if ($validator->errors()->isNotEmpty() || $output === null) {
                return;
            }

            // The item may not be what the recipe makes, nor made from it further down.
            if ($this->integer('item_id') === $output || Item::query()->find($this->integer('item_id'))?->producedBy?->reaches($output)) {
                $validator->errors()->add('item_id', 'This would make the recipe use itself.');
            }
        }];
    }

    private function recipe(): Recipe
    {
        /** @var Recipe */
        return $this->route('recipe');
    }
}
