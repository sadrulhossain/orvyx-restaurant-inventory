# Decisions

Log of architecture decisions. Format: `## NNN — Title` / Date / Decision / Why.

## 001 — API-only Laravel, one JSON error format
Routes live in `routes/api.php` under `/api/v1`. Every exception renders as `{"error": {"code", "message", "details"?}}` via `App\Exceptions\JsonErrorRenderer`; 5xx messages are hidden unless `APP_DEBUG`. Scramble serves docs at `/docs/api` (local only).

## 002 — PostgreSQL, no Redis
Cache, sessions and queue use the database drivers. Queue latency is polling based, which is enough at one restaurant group's scale. Tests run in the php container against `<POSTGRES_DB>_testing`, never the dev database.

## 003 — Sign-in: Authorization Code + PKCE (Passport)
Public first-party client with fixed id `OAUTH_ADMIN_CLIENT_ID`, S256 only, no password grant. The admin origin proxies `/api/*` and `/oauth/token`, so no CORS is needed. Tokens live only in memory; a reload signs in again silently through the API session cookie.

## 004 — Authorization
Roles and permissions use guard `api`. Routes use `can:<permission>` or a policy; the superadmin passes through one `Gate::before`.

## 005 — Uploads
Stored on a volume shared by php, php-queue and nginx, with random server-side names; WebP variants are made by a queued job. nginx serves `/uploads/` as static files only.

## 006 — Frontend: one pnpm workspace, source-only packages
`@orvyx/tokens` (Tailwind 4 theme), `@orvyx/api-types` (generated from `packages/api-types/openapi.json`) and `@orvyx/api-client` are used by `web/admin`. Shared versions live in the workspace catalog.

## 007 — phpseclib 4.0.3 overrides Passport's 4.0.1 pin
2026-11-12. `laravel/passport` 13.11.0 requires 4.0.1, which has advisory PKSA-h7cz-q7zq-mdkt. `api/composer.json` requires `"4.0.3 as 4.0.1"`. Drop the alias when Passport allows 4.0.3.

## 008 — Seeding never undoes client changes
2026-12-07. Default roles are created on first install; a permission is granted to them only when it is first synced. Menu rows are found by a stable `key`; title, order, place, icon and visibility are never overwritten.

## 009 — Money, quantities, time
2026-12-07. Money is integer paisa shown as BDT; quantities are exact decimals (`config/inventory.php`). Timestamps are stored in UTC; business dates are read in Asia/Dhaka.

## 010 — Master data: units, factors, lists, outlet limits
2026-12-09. An item has three units and two factors (stock units per purchase unit, recipe units per stock unit), saved on the item; a unit conversion only fills a blank factor, so editing a conversion never changes an item. An item's units and factors, and a unit's name and symbol, are refused once another record uses them (`Item::unitsLocked()` is where later phases add their records). Item types, storage area types and wastage reasons are `catalog_entries` rows seeded from `config/inventory.php`; records store the key, the client edits label and active switch and cannot delete. A user has `all_outlets` (default true) or a list of outlets (empty list = none, so removing an outlet never widens access). A limited user can grant only outlets they hold, never "all", can create only limited users, and can edit, suspend or delete only users within their own outlets. Deleting a referenced record answers 409; deactivate instead.

## 011 — Recipes and food cost
2026-12-10. A recipe line's quantity is the usable amount in the item's recipe unit; trim loss (under 100%) is what is lost preparing it, so the amount bought is quantity / (1 - loss). A recipe with an output item (a prepared item) is a sub-recipe whose yield is in that item's recipe unit; without one it is a dish whose yield is portions, and only dishes are sold as menu items. A recipe cannot use the item it makes, directly or through other sub-recipes. Cost is calculated, never stored: an item costs its cheapest active supplier price per purchase unit converted to the recipe unit (average cost replaces this behind `RecipeCosting::item()` once receiving and the ledger exist, RS3/RS4); sums keep 8 decimals and money is rounded half up to whole paisa only when shown. An item with no price makes the cost null and is named in `missing_items`; the cost is never guessed. Recipe lines have their own permissions (`recipe_lines.*`) and are edited from a recipe, with no menu row. Built on the assumptions in PLAN.md: real recipe cards were not collected before RS2.

2026-12-11. Purchasing (RS3). A requisition and a purchase order are documents with lines saved together with them (no per-line permissions): quantities are in the item's purchase unit, prices are paisa per purchase unit, only a draft is edited or deleted, and status moves through `POST .../move` following `inventory.flows`; approving, rejecting and sending back need the document's `approve` permission, received statuses are set only by receiving. An approved requisition becomes a draft PO in one step (every item needs a supplier price). Receiving (`POST purchase-orders/{id}/deliveries`) records accepted and rejected quantities per line with lot code and expiry; accepted quantity counts against the order (so partial deliveries are many deliveries), rejected stock does not and needs a reason. The supplier's invoice is checked in with the delivery (total = accepted x price paid). Each accepted line writes the price paid to `price_history` and the supplier's last price, and a change above the `price_alert_percent` setting (default 10) notifies users who can create or approve purchase orders. Lots, returns to supplier and the stock ledger are not built here: the delivery lines hold lot and expiry, and RS4 turns them into ledger entries and lots. Average cost does not replace the cheapest supplier price in `RecipeCosting` until the ledger exists. The admin lists and moves these documents; creating them and receiving goods is through the API until a nested-lines screen is built.
