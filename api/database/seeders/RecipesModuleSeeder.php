<?php

namespace Database\Seeders;

/** Menu rows for recipes and menu items. Recipe lines are edited from a recipe, so they have no menu row. */
class RecipesModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Recipes', 'sort' => 25, 'children' => [
                ['title' => 'Recipes', 'permission' => 'recipes.view', 'path' => '/recipes', 'icon' => 'list', 'sort' => 10],
                ['title' => 'Menu items', 'permission' => 'menu_items.view', 'path' => '/menu-items', 'icon' => 'list', 'sort' => 20],
            ]],
        ];
    }
}
