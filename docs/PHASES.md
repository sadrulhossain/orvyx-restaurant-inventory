# Phases

Tick a phase only when it is finished and committed. Each phase has its own branch, merged manually into `main` before the next one starts (see CLAUDE.md). Design: PLAN.md.

| Done | # | Phase | Days | Branch |
|------|---|-------|------|--------|
| [x] | RS0 | Project base, trim, config catalogs, default roles | 2 | `feature/phase-rs0-fork-rename-trim-config-catalogs` |
| [x] | RS1 | Master data, units, outlets, CSV import | 3 | `feature/phase-rs1-master-data-units-outlets` |
| [x] | RS2 | Recipes, sub-recipes, menu items, food cost | 4 | `feature/phase-rs2-recipes-menu-food-cost` |
| [x] | RS3 | Purchasing, receiving, price history | 5.5 | `feature/phase-rs3-purchasing-receiving` |
| [x] | RS4 | Stock ledger, transfers, prep, wastage, expiry, reorder | 5.5 | `feature/phase-rs4-stock-ledger-store` |
| [x] | RS5 | Payments register | 2.5 | `feature/phase-rs5-payments-register` |
| [x] | RS6 | Stocktake, sales import, usage variance | 4 | `feature/phase-rs6-stocktake-sales-variance` |
| [x] | RS7 | Reports, alerts, station PINs, hardening, demo data, docs | 3.5 | `feature/phase-rs7-reports-pins-hardening` |
| [x] | RS8 | Admin screen for staff PINs | 0.5 | `feature/phase-rs8-staff-pin-screen` |
| [x] | RS9 | Staff picker on station screens | 0.5 | `feature/phase-rs9-station-staff-picker` |
| [x] | RS10 | Audit log purge | 0.5 | `feature/phase-rs10-audit-log-purge` |

Before RS2: collect one restaurant's recipe cards, stock sheet and delivery challan.
