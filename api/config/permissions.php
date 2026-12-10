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
        'lots' => [
            'view' => 'View lots',
        ],
        'stock_entries' => [
            'view' => 'View the stock ledger and stock on hand',
        ],
        'stock_alerts' => [
            'view' => 'View low stock, expiry and reorder suggestions',
        ],
        'par_levels' => [
            'view' => 'View par levels',
            'create' => 'Create par levels',
            'update' => 'Edit par levels',
            'delete' => 'Delete par levels',
        ],
        'transfers' => [
            'view' => 'View transfers',
            'create' => 'Create transfers',
            'update' => 'Edit, send and cancel transfers',
            'delete' => 'Delete transfers',
            'receive' => 'Receive transfers',
        ],
        'issue_requests' => [
            'view' => 'View issue requests',
            'create' => 'Create issue requests',
            'update' => 'Edit, submit and cancel issue requests',
            'delete' => 'Delete issue requests',
            'approve' => 'Approve or reject issue requests',
            'issue' => 'Issue approved requests to the kitchen',
        ],
        'prep_runs' => [
            'view' => 'View prep production',
            'create' => 'Record prep production',
        ],
        'wastage_entries' => [
            'view' => 'View wastage',
            'create' => 'Record wastage',
        ],
        'adjustments' => [
            'view' => 'View stock adjustments',
            'create' => 'Propose stock adjustments',
            'approve' => 'Approve or reject stock adjustments',
        ],
        'supplier_returns' => [
            'view' => 'View returns to suppliers',
            'create' => 'Return stock to a supplier',
        ],
        'payments' => [
            'view' => 'View payments',
            'create' => 'Record and allocate payments, attach proof',
            'reverse' => 'Reverse payments',
        ],
        'payment_reports' => [
            'view' => 'View supplier statements and ageing',
        ],
        'stocktakes' => [
            'view' => 'View stocktakes',
            'create' => 'Start stocktakes',
            'update' => 'Count, submit or cancel stocktakes',
            'approve' => 'Approve stocktake variances',
        ],
        'sales_imports' => [
            'view' => 'View sales imports',
            'create' => 'Import daily sales',
            'delete' => 'Delete sales imports',
        ],
        'variance_reports' => [
            'view' => 'View the usage variance report',
        ],
        'movement_reports' => ['view' => 'View the stock movement report'],
        'valuation_reports' => ['view' => 'View the stock valuation report'],
        'wastage_reports' => ['view' => 'View the wastage report'],
        'station_pins' => [
            'identify' => 'Identify who is typing at a shared station (station users)',
            'view' => 'View which staff have a PIN',
            'create' => 'Give staff a PIN',
            'update' => 'Change or unlock a staff PIN',
            'delete' => 'Remove a staff PIN',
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
        'admin' => ['movement_reports.view', 'valuation_reports.view', 'wastage_reports.view', 'station_pins.identify', 'station_pins.view', 'station_pins.create', 'station_pins.update', 'station_pins.delete', 'stocktakes.view', 'stocktakes.create', 'stocktakes.update', 'stocktakes.approve', 'sales_imports.view', 'sales_imports.create', 'sales_imports.delete', 'variance_reports.view',
            'payments.view', 'payments.create', 'payments.reverse', 'payment_reports.view',
            'lots.view', 'stock_entries.view', 'stock_alerts.view', 'par_levels.view', 'par_levels.create', 'par_levels.update', 'par_levels.delete', 'transfers.view', 'transfers.create', 'transfers.update', 'transfers.delete', 'transfers.receive', 'issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'issue_requests.delete', 'issue_requests.approve', 'issue_requests.issue', 'prep_runs.view', 'prep_runs.create', 'wastage_entries.view', 'wastage_entries.create', 'adjustments.view', 'adjustments.create', 'adjustments.approve', 'supplier_returns.view', 'supplier_returns.create',
            'dashboard.view',
            'users.view', 'users.create', 'users.update', 'users.delete',
            'roles.view', 'roles.create', 'roles.update', 'roles.delete',
            'menus.view', 'menus.update',
            'settings.view', 'settings.update',
            'audit.view',
            'recipes.view', 'recipes.create', 'recipes.update', 'recipes.delete', 'recipe_lines.view', 'recipe_lines.create', 'recipe_lines.update', 'recipe_lines.delete', 'menu_items.view', 'menu_items.create', 'menu_items.update', 'menu_items.delete',
            'units.view', 'units.create', 'units.update', 'units.delete', 'unit_conversions.view', 'unit_conversions.create', 'unit_conversions.update', 'unit_conversions.delete', 'item_categories.view', 'item_categories.create', 'item_categories.update', 'item_categories.delete', 'items.view', 'items.create', 'items.update', 'items.delete', 'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete', 'supplier_items.view', 'supplier_items.create', 'supplier_items.update', 'supplier_items.delete', 'outlets.view', 'outlets.create', 'outlets.update', 'outlets.delete', 'storage_areas.view', 'storage_areas.create', 'storage_areas.update', 'storage_areas.delete', 'catalog_entries.view', 'catalog_entries.create', 'catalog_entries.update',
        ],
        'owner' => ['movement_reports.view', 'valuation_reports.view', 'wastage_reports.view', 'stocktakes.view', 'stocktakes.approve', 'sales_imports.view', 'variance_reports.view', 'payments.view', 'payment_reports.view', 'lots.view', 'stock_entries.view', 'stock_alerts.view', 'par_levels.view', 'transfers.view', 'issue_requests.view', 'prep_runs.view', 'wastage_entries.view', 'adjustments.view', 'adjustments.approve', 'supplier_returns.view', 'dashboard.view', 'items.view', 'item_categories.view', 'units.view', 'unit_conversions.view', 'catalog_entries.view', 'suppliers.view', 'supplier_items.view', 'outlets.view', 'storage_areas.view', 'recipes.view', 'recipe_lines.view', 'menu_items.view', 'requisitions.view', 'requisitions.approve', 'purchase_orders.view', 'purchase_orders.approve', 'deliveries.view', 'invoices.view', 'price_history.view'],
        'purchase_officer' => ['valuation_reports.view', 'lots.view', 'stock_entries.view', 'stock_alerts.view', 'par_levels.view', 'par_levels.create', 'par_levels.update', 'par_levels.delete', 'supplier_returns.view', 'dashboard.view', 'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete', 'supplier_items.view', 'supplier_items.create', 'supplier_items.update', 'supplier_items.delete', 'items.view', 'item_categories.view', 'units.view', 'unit_conversions.view', 'catalog_entries.view', 'outlets.view', 'storage_areas.view', 'recipes.view', 'recipe_lines.view', 'menu_items.view', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.delete', 'purchase_orders.view', 'purchase_orders.create', 'purchase_orders.update', 'purchase_orders.delete', 'deliveries.view', 'invoices.view', 'price_history.view'],
        'store_manager' => ['movement_reports.view', 'valuation_reports.view', 'wastage_reports.view', 'stocktakes.view', 'stocktakes.create', 'stocktakes.update', 'stocktakes.approve', 'sales_imports.view', 'sales_imports.create', 'variance_reports.view', 'lots.view', 'stock_entries.view', 'stock_alerts.view', 'par_levels.view', 'par_levels.create', 'par_levels.update', 'par_levels.delete', 'transfers.view', 'transfers.create', 'transfers.update', 'transfers.delete', 'transfers.receive', 'issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'issue_requests.delete', 'issue_requests.approve', 'issue_requests.issue', 'prep_runs.view', 'wastage_entries.view', 'wastage_entries.create', 'adjustments.view', 'adjustments.create', 'adjustments.approve', 'supplier_returns.view', 'supplier_returns.create', 'dashboard.view', 'items.view', 'items.create', 'items.update', 'item_categories.view', 'item_categories.create', 'item_categories.update', 'storage_areas.view', 'storage_areas.create', 'storage_areas.update', 'units.view', 'unit_conversions.view', 'catalog_entries.view', 'suppliers.view', 'supplier_items.view', 'outlets.view', 'recipes.view', 'recipe_lines.view', 'menu_items.view', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.approve', 'purchase_orders.view', 'deliveries.view', 'deliveries.create', 'price_history.view'],
        'storekeeper' => ['stocktakes.view', 'stocktakes.create', 'stocktakes.update', 'lots.view', 'stock_entries.view', 'stock_alerts.view', 'par_levels.view', 'transfers.view', 'transfers.create', 'transfers.update', 'transfers.receive', 'issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'issue_requests.issue', 'wastage_entries.view', 'wastage_entries.create', 'adjustments.view', 'adjustments.create', 'supplier_returns.view', 'supplier_returns.create', 'prep_runs.view', 'dashboard.view', 'items.view', 'item_categories.view', 'units.view', 'unit_conversions.view', 'catalog_entries.view', 'suppliers.view', 'outlets.view', 'storage_areas.view', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'purchase_orders.view', 'deliveries.view', 'deliveries.create'],
        'head_chef' => ['wastage_reports.view', 'lots.view', 'stock_entries.view', 'stock_alerts.view', 'par_levels.view', 'prep_runs.view', 'prep_runs.create', 'wastage_entries.view', 'wastage_entries.create', 'issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'dashboard.view', 'items.view', 'items.create', 'items.update', 'item_categories.view', 'units.view', 'unit_conversions.view', 'catalog_entries.view', 'outlets.view', 'storage_areas.view', 'recipes.view', 'recipes.create', 'recipes.update', 'recipes.delete', 'recipe_lines.view', 'recipe_lines.create', 'recipe_lines.update', 'recipe_lines.delete', 'menu_items.view', 'menu_items.create', 'menu_items.update', 'menu_items.delete'],
        'kitchen_staff' => ['issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'prep_runs.view', 'prep_runs.create', 'wastage_entries.view', 'wastage_entries.create', 'dashboard.view', 'items.view', 'units.view', 'storage_areas.view'],
        'accounts_officer' => ['valuation_reports.view', 'movement_reports.view', 'payments.view', 'payment_reports.view', 'payments.create', 'payments.reverse', 'lots.view', 'stock_entries.view', 'wastage_entries.view', 'supplier_returns.view', 'dashboard.view', 'items.view', 'suppliers.view', 'supplier_items.view', 'menu_items.view', 'purchase_orders.view', 'deliveries.view', 'invoices.view', 'price_history.view'],
        'outlet_manager' => ['movement_reports.view', 'wastage_reports.view', 'stocktakes.view', 'stocktakes.create', 'stocktakes.update', 'sales_imports.view', 'sales_imports.create', 'variance_reports.view', 'lots.view', 'stock_entries.view', 'stock_alerts.view', 'par_levels.view', 'par_levels.create', 'par_levels.update', 'par_levels.delete', 'transfers.view', 'transfers.create', 'transfers.update', 'transfers.receive', 'issue_requests.view', 'issue_requests.approve', 'wastage_entries.view', 'adjustments.view', 'adjustments.approve', 'prep_runs.view', 'dashboard.view', 'storage_areas.view', 'storage_areas.create', 'storage_areas.update', 'storage_areas.delete', 'outlets.view', 'outlets.update', 'items.view', 'item_categories.view', 'units.view', 'unit_conversions.view', 'catalog_entries.view', 'suppliers.view', 'supplier_items.view', 'recipes.view', 'recipe_lines.view', 'menu_items.view', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.approve', 'purchase_orders.view'],
        // A shared kitchen or store computer: signed in once, limited to the screens it needs. Staff name themselves with a PIN.
        'station' => ['station_pins.identify', 'stock_entries.view', 'lots.view', 'stock_alerts.view', 'issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'prep_runs.view', 'prep_runs.create', 'wastage_entries.view', 'wastage_entries.create', 'transfers.view', 'transfers.create', 'transfers.update', 'transfers.receive', 'stocktakes.view', 'stocktakes.update', 'dashboard.view', 'items.view', 'units.view', 'storage_areas.view'],
        'viewer' => ['dashboard.view'],
    ],

    /* Seeded roles that cannot be renamed or deleted (the superadmin role is always protected). */
    'system_roles' => ['admin'],

];
