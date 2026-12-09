<?php

/*
|--------------------------------------------------------------------------
| Permissions
|--------------------------------------------------------------------------
|
| The only place permissions are declared: module => [action => label]. The
| name is "<module>.<action>". Apply with `php artisan permissions:sync`
| (module seeders run it too). Every admin route must be guarded by one.
|
*/

return [

    'modules' => [
        'dashboard' => [
            'view' => 'View the dashboard',
        ],
        'users' => [
            'view' => 'View users and their sessions',
            'create' => 'Create users',
            'update' => 'Edit, suspend and sign out users',
            'delete' => 'Delete users',
        ],
        'roles' => [
            'view' => 'View roles and permissions',
            'create' => 'Create roles',
            'update' => 'Edit roles and their permissions',
            'delete' => 'Delete roles',
        ],
        'menus' => [
            'view' => 'View the menu tree',
            'update' => 'Edit and reorder menus',
        ],
        'settings' => [
            'view' => 'View settings',
            'update' => 'Edit settings',
        ],
        'audit' => [
            'view' => 'View the audit log',
        ],
        'notification_templates' => [
            'view' => 'View notification templates',
            'update' => 'Edit notification templates',
        ],
        'units' => [
            'view' => 'View units',
            'create' => 'Create units',
            'update' => 'Edit units',
            'delete' => 'Delete units',
        ],
        'unit_conversions' => [
            'view' => 'View unit conversions',
            'create' => 'Create unit conversions',
            'update' => 'Edit unit conversions',
            'delete' => 'Delete unit conversions',
        ],
        'item_categories' => [
            'view' => 'View item categories',
            'create' => 'Create item categories',
            'update' => 'Edit item categories',
            'delete' => 'Delete item categories',
        ],
        'items' => [
            'view' => 'View items',
            'create' => 'Create items',
            'update' => 'Edit items',
            'delete' => 'Delete items',
        ],
        'suppliers' => [
            'view' => 'View suppliers',
            'create' => 'Create suppliers',
            'update' => 'Edit suppliers',
            'delete' => 'Delete suppliers',
        ],
        'supplier_items' => [
            'view' => 'View supplier items',
            'create' => 'Create supplier items',
            'update' => 'Edit supplier items',
            'delete' => 'Delete supplier items',
        ],
        'outlets' => [
            'view' => 'View outlets',
            'create' => 'Create outlets',
            'update' => 'Edit outlets',
            'delete' => 'Delete outlets',
        ],
        'storage_areas' => [
            'view' => 'View storage areas',
            'create' => 'Create storage areas',
            'update' => 'Edit storage areas',
            'delete' => 'Delete storage areas',
        ],
        'catalog_entries' => [
            'view' => 'View lists (types and reasons)',
            'create' => 'Create lists (types and reasons)',
            'update' => 'Edit lists (types and reasons)',
        ],
        'recipes' => [
            'view' => 'View recipes',
            'create' => 'Create recipes',
            'update' => 'Edit recipes',
            'delete' => 'Delete recipes',
        ],
        'recipe_lines' => [
            'view' => 'View recipe lines',
            'create' => 'Create recipe lines',
            'update' => 'Edit recipe lines',
            'delete' => 'Delete recipe lines',
        ],
        'menu_items' => [
            'view' => 'View menu items',
            'create' => 'Create menu items',
            'update' => 'Edit menu items',
            'delete' => 'Delete menu items',
        ],
        'requisitions' => [
            'view' => 'View requisitions',
            'create' => 'Create requisitions',
            'update' => 'Edit and submit requisitions',
            'delete' => 'Delete requisitions',
            'approve' => 'Approve or reject requisitions',
        ],
        'purchase_orders' => [
            'view' => 'View purchase orders',
            'create' => 'Create purchase orders',
            'update' => 'Edit, submit and close purchase orders',
            'delete' => 'Delete purchase orders',
            'approve' => 'Approve purchase orders',
        ],
        'deliveries' => [
            'view' => 'View deliveries',
            'create' => 'Receive deliveries',
        ],
        'invoices' => [
            'view' => 'View supplier invoices',
        ],
        'price_history' => [
            'view' => 'View price history',
        ],
        // <make:module permissions> new modules are added above this line
    ],

    /*
    | Default role => permissions. Roles are created on first install and then belong to the client.
    | A permission is granted only when it is first synced, so add each module's grants here in the
    | same change that declares its permissions.
    */
    'grants' => [
        // Administrator
        'admin' => [
            'dashboard.view',
            'users.view', 'users.create', 'users.update', 'users.delete',
            'roles.view', 'roles.create', 'roles.update', 'roles.delete',
            'menus.view', 'menus.update',
            'settings.view', 'settings.update',
            'audit.view',
            'recipes.view', 'recipes.create', 'recipes.update', 'recipes.delete', 'recipe_lines.view', 'recipe_lines.create', 'recipe_lines.update', 'recipe_lines.delete', 'menu_items.view', 'menu_items.create', 'menu_items.update', 'menu_items.delete',
            'units.view', 'units.create', 'units.update', 'units.delete', 'unit_conversions.view', 'unit_conversions.create', 'unit_conversions.update', 'unit_conversions.delete', 'item_categories.view', 'item_categories.create', 'item_categories.update', 'item_categories.delete', 'items.view', 'items.create', 'items.update', 'items.delete', 'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete', 'supplier_items.view', 'supplier_items.create', 'supplier_items.update', 'supplier_items.delete', 'outlets.view', 'outlets.create', 'outlets.update', 'outlets.delete', 'storage_areas.view', 'storage_areas.create', 'storage_areas.update', 'storage_areas.delete', 'catalog_entries.view', 'catalog_entries.create', 'catalog_entries.update',
        ],
        'owner' => ['dashboard.view', 'items.view', 'item_categories.view', 'units.view', 'unit_conversions.view', 'catalog_entries.view', 'suppliers.view', 'supplier_items.view', 'outlets.view', 'storage_areas.view', 'recipes.view', 'recipe_lines.view', 'menu_items.view', 'requisitions.view', 'requisitions.approve', 'purchase_orders.view', 'purchase_orders.approve', 'deliveries.view', 'invoices.view', 'price_history.view'],
        'purchase_officer' => ['dashboard.view', 'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete', 'supplier_items.view', 'supplier_items.create', 'supplier_items.update', 'supplier_items.delete', 'items.view', 'item_categories.view', 'units.view', 'unit_conversions.view', 'catalog_entries.view', 'outlets.view', 'storage_areas.view', 'recipes.view', 'recipe_lines.view', 'menu_items.view', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.delete', 'purchase_orders.view', 'purchase_orders.create', 'purchase_orders.update', 'purchase_orders.delete', 'deliveries.view', 'invoices.view', 'price_history.view'],
        'store_manager' => ['dashboard.view', 'items.view', 'items.create', 'items.update', 'item_categories.view', 'item_categories.create', 'item_categories.update', 'storage_areas.view', 'storage_areas.create', 'storage_areas.update', 'units.view', 'unit_conversions.view', 'catalog_entries.view', 'suppliers.view', 'supplier_items.view', 'outlets.view', 'recipes.view', 'recipe_lines.view', 'menu_items.view', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.approve', 'purchase_orders.view', 'deliveries.view', 'deliveries.create', 'price_history.view'],
        'storekeeper' => ['dashboard.view', 'items.view', 'item_categories.view', 'units.view', 'unit_conversions.view', 'catalog_entries.view', 'suppliers.view', 'outlets.view', 'storage_areas.view', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'purchase_orders.view', 'deliveries.view', 'deliveries.create'],
        'head_chef' => ['dashboard.view', 'items.view', 'items.create', 'items.update', 'item_categories.view', 'units.view', 'unit_conversions.view', 'catalog_entries.view', 'outlets.view', 'storage_areas.view', 'recipes.view', 'recipes.create', 'recipes.update', 'recipes.delete', 'recipe_lines.view', 'recipe_lines.create', 'recipe_lines.update', 'recipe_lines.delete', 'menu_items.view', 'menu_items.create', 'menu_items.update', 'menu_items.delete'],
        'kitchen_staff' => ['dashboard.view', 'items.view', 'units.view', 'storage_areas.view'],
        'accounts_officer' => ['dashboard.view', 'items.view', 'suppliers.view', 'supplier_items.view', 'menu_items.view', 'purchase_orders.view', 'deliveries.view', 'invoices.view', 'price_history.view'],
        'outlet_manager' => ['dashboard.view', 'storage_areas.view', 'storage_areas.create', 'storage_areas.update', 'storage_areas.delete', 'outlets.view', 'outlets.update', 'items.view', 'item_categories.view', 'units.view', 'unit_conversions.view', 'catalog_entries.view', 'suppliers.view', 'supplier_items.view', 'recipes.view', 'recipe_lines.view', 'menu_items.view', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.approve', 'purchase_orders.view'],
        'viewer' => ['dashboard.view'],
    ],

    /* Seeded roles that cannot be renamed or deleted (the superadmin role is always protected). */
    'system_roles' => ['admin'],

];
