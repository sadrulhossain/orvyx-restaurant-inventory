# Restaurant Inventory: scope and design

Controls what a restaurant, café or cloud kitchen buys, receives, stores, prepares, wastes and counts, and compares actual usage with what the recipes say should have been used.

## Scope

- In: suppliers, items and categories, units and conversions, outlets and storage areas, recipes and sub-recipes, menu items and food cost, purchasing, receiving with expiry dates, stock ledger, transfers, prep production, wastage, stocktake, payments register, sales import for usage variance, reports, alerts.
- Out: point of sale, table orders, online delivery, e-menu, accounting ledger, payroll, customer loyalty, direct integration with any POS system.
- Sales are daily quantities per menu item, imported from a CSV file or entered by hand.
- One installation can hold several outlets and a central kitchen; staff can be limited to their own outlets.
- Payments are a register of supplier payments with allocation to invoices: no ledger, tax or bank reconciliation.
- English only. Shared computers in the store and kitchen with keyboard-first entry screens.
- No real restaurant forms or stock sheets yet: screens rest on assumptions to be checked with a restaurant.

## Architecture decisions

- Config holds what is fixed (permission keys, status flows, calculation rules); the database holds what clients change (roles, assignments, units, conversions). Item types, storage area types and wastage reasons are in config as defaults and overridden in the database.
- Each item has a purchase unit, a stock unit and a recipe unit with conversion factors. A unit or factor cannot be changed or deleted after a record uses it.
- Stock ledger: every receipt, issue, transfer, prep conversion, wastage, return and adjustment is an append-only entry with lot, storage area and outlet. Balances are sums of entries. Lots carry expiry dates; issues follow first expired, first out.
- A recipe lists ingredient quantities with trim loss. Sub-recipes are items made by prep production with a recorded yield. Cost per portion uses the current average cost.
- Usage variance: after a stocktake, actual usage (opening + receipts - closing) is compared with expected usage from sales. A gap beyond a set percent is flagged. Wastage explains part of a gap.
- A transfer between outlets is two ledger entries linked by a transfer record.
- A payment records date, supplier, method, transaction number, proof and amount. Allocation rows link it to invoices; invoice status is calculated. Corrections are reversals; an unallocated remainder is an advance.
- Each shared computer signs in once as a station user limited to its screens. Staff enter a short PIN to attribute entries: hashed, limited attempts, audited. The PIN does not replace sign-in.
- Menus come from the code; the client can rename, reorder and hide them.

## Roles (defaults, editable by the client)

| Role (key) | Main permissions |
|------------|------------------|
| Administrator (admin) | users, roles, settings, all modules, audit log |
| Owner or general manager (owner) | view everything; approve purchase orders, payments, stocktake variances |
| Purchase officer (purchase_officer) | requisitions, purchase orders, supplier catalogue, price history |
| Store manager (store_manager) | receiving approval, adjustments, transfers, stocktake approval, reports |
| Storekeeper (storekeeper) | receiving, issue to kitchen, transfers, wastage, stock counts |
| Head chef (head_chef) | recipes, menu items, prep production, food cost reports |
| Kitchen staff (kitchen_staff) | issue requests, prep entries, wastage entries |
| Accounts officer (accounts_officer) | payments register, supplier statements, ageing |
| Outlet manager (outlet_manager) | the operational permissions above, for one outlet |
| Viewer (viewer) | read-only dashboards |

A role can only grant permissions its editor holds.

## Modules

| Module | What it does |
|--------|--------------|
| Master data | suppliers, items and categories, units and conversions, outlets, storage areas; CSV import |
| Recipes and menu | recipes with trim loss, sub-recipes, menu items, selling prices, cost per portion, food cost percent |
| Purchasing | requisitions, approvals, purchase orders, partial deliveries, price history and price change alerts |
| Receiving | invoice check-in, lots with expiry dates, quality check, rejection and return to supplier |
| Store and stock | ledger, transfers, issue to kitchen, prep production, wastage, adjustments, valuation |
| Reorder and expiry | par levels, suggested orders, low stock and expiry alerts |
| Stocktake | blind counts by storage area, variance review, approved adjustments |
| Sales and variance | daily sales import, expected usage, usage variance report |
| Payments register | supplier payments, allocation, statements, ageing |
| Reports and labels | stock on hand, movement, valuation, wastage, food cost, supplier statement, lot labels, purchase orders |

## Data model (key tables)

Every module uses the Auditable trait; quantities are exact decimals.

| Group | Tables | Key points |
|-------|--------|------------|
| Parties | suppliers, supplier_items | a supplier lists the items it sells with the last price |
| Items | items, item_categories, units, unit_conversions, item_unit_settings | three units per item |
| Outlets | outlets, storage_areas | an area belongs to one outlet |
| Recipes | recipes, recipe_lines, menu_items | a line names an item or sub-recipe item, a quantity and a trim loss |
| Purchasing | requisitions, purchase_orders, po_lines, deliveries, invoices, price_history | a PO line can have many deliveries |
| Stock | lots, stock_entries, transfers, prep_runs, wastage_entries, adjustments, returns_to_supplier | balances are sums of entries |
| Stocktake | stocktakes, stocktake_lines | a count line holds counted and system quantities |
| Sales | sales_imports, sales_lines | daily quantity sold per menu item and outlet |
| Payments | payments, payment_allocations | invoice status is calculated |
| System | users, roles, permissions, menus, settings, audit_logs, station_pins | |
