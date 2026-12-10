<?php

/*
|--------------------------------------------------------------------------
| Inventory catalogs
|--------------------------------------------------------------------------
|
| What is fixed lives here; what a restaurant changes lives in the database. Records store the key,
| never the label. Entries marked "default" seed or back a database record the client can change.
| Roles, units and unit conversions are database records only.
|
*/

return [

    // Money is stored as integer paisa. Business dates are read in this timezone.
    'currency' => ['code' => 'BDT', 'symbol' => '৳', 'minor_units' => 100],
    'timezone' => 'Asia/Dhaka',

    // Quantities are exact decimals with this many places.
    'quantity_scale' => 4,

    // Food cost: an item costs its average cost on hand, or without stock its cheapest active supplier price per purchase unit,
    // converted to the recipe unit (a made item costs its sub-recipe per unit of yield). Sums keep this many decimals; money is rounded once,
    // to whole paisa, when a cost per portion is shown.
    'costing' => ['source' => 'average_cost_then_cheapest_supplier_price', 'scale' => 8, 'rounding' => 'half_up'],

    // Every item has one unit for each of these uses, with conversion factors between them.
    'item_units' => [
        'purchase' => 'Purchase unit',
        'stock' => 'Stock unit',
        'recipe' => 'Recipe unit',
    ],

    // Default item types. "prepared" items are made by prep production from a sub-recipe.
    'item_types' => [
        'ingredient' => 'Ingredient',
        'prepared' => 'Prepared item',
        'beverage' => 'Beverage',
        'packaging' => 'Packaging',
        'consumable' => 'Consumable',
    ],

    // Default storage area types.
    'storage_area_types' => [
        'dry_store' => 'Dry store',
        'chiller' => 'Chiller',
        'freezer' => 'Freezer',
        'kitchen' => 'Kitchen',
        'bar' => 'Bar',
    ],

    // Default wastage reasons.
    'wastage_reasons' => [
        'expired' => 'Expired',
        'spoiled' => 'Spoiled',
        'damaged' => 'Damaged or spilled',
        'preparation' => 'Preparation error',
        'overproduction' => 'Overproduction',
        'guest_return' => 'Returned by guest',
    ],

    // Stock ledger entry types. sign: how the quantity moves the balance of its storage area
    // (0 = either way; a transfer is one entry out and one in).
    'movements' => [
        'receipt' => ['label' => 'Receipt', 'sign' => 1],
        'issue' => ['label' => 'Issue to kitchen', 'sign' => -1],
        'return' => ['label' => 'Return to store', 'sign' => 1],
        'supplier_return' => ['label' => 'Return to supplier', 'sign' => -1],
        'transfer' => ['label' => 'Transfer', 'sign' => 0],
        'prep_input' => ['label' => 'Used in prep', 'sign' => -1],
        'prep_output' => ['label' => 'Produced by prep', 'sign' => 1],
        'wastage' => ['label' => 'Wastage', 'sign' => -1],
        'adjustment' => ['label' => 'Adjustment', 'sign' => 0],
    ],

    // Default gap between actual and expected usage, in percent, above which an item is flagged.
    'usage_variance_percent' => 5,

    'payments' => [
        // Default methods.
        'methods' => [
            'cash' => 'Cash',
            'bank' => 'Bank transfer',
            'cheque' => 'Cheque',
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            'rocket' => 'Rocket',
        ],
        // Calculated from allocations, never set by hand.
        'invoice_statuses' => ['unpaid', 'partly_paid', 'paid'],
    ],

    // Document status flows: status => statuses it may move to. The first status is the starting one.
    'flows' => [
        'requisition' => [
            'draft' => ['submitted', 'cancelled'],
            'submitted' => ['approved', 'rejected', 'cancelled'],
            'approved' => ['ordered', 'cancelled'],
            'rejected' => [],
            'ordered' => [],
            'cancelled' => [],
        ],
        'purchase_order' => [
            'draft' => ['submitted', 'cancelled'],
            'submitted' => ['approved', 'draft', 'cancelled'],
            'approved' => ['partly_received', 'received', 'cancelled'],
            'partly_received' => ['received', 'closed'],
            'received' => ['closed'],
            'closed' => [],
            'cancelled' => [],
        ],
        'issue_request' => [
            'draft' => ['submitted', 'cancelled'],
            'submitted' => ['approved', 'rejected', 'cancelled'],
            'approved' => ['issued', 'cancelled'],
            'rejected' => [],
            'issued' => [],
            'cancelled' => [],
        ],
        'transfer' => [
            'draft' => ['sent', 'cancelled'],
            'sent' => ['received'],
            'received' => [],
            'cancelled' => [],
        ],
        'stocktake' => [
            'counting' => ['submitted', 'cancelled'],
            'submitted' => ['approved', 'counting'],
            'approved' => [],
            'cancelled' => [],
        ],
        'adjustment' => [
            'submitted' => ['approved', 'rejected'],
            'approved' => [],
            'rejected' => [],
        ],
    ],

];
