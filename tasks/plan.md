# Plan: Rooms Excel Export

**Spec:** [`docs/specs/rooms-excel-export.md`](../docs/specs/rooms-excel-export.md) (Approved 2026-08-03)  
**Intent:** [`docs/intent/excel-export.md`](../docs/intent/excel-export.md)

## Goal

Admin on `/admin/rooms` opens Export Excel modal → chooses desks or assets → downloads `.xlsx` via `maatwebsite/excel`, scoped per approved spec.

## Dependency graph

```text
composer require maatwebsite/excel
        │
        ├── App\Exports\RoomDesksExport (+ room filter helper)
        │         │
        │         └── GET export route (type=desks) + authz
        │
        ├── App\Exports\RoomAssetsExport (filtered desks ∪ unassigned)
        │         │
        │         └── same GET export route (type=assets)
        │
        └── Filament modal Action (toolbar/header)
                  └── passes table filters + type → download URL
```

No DB migrations.

## Approach

1. **Install** `maatwebsite/excel` (approved).
2. **Shared filter resolution** — map request/query (`building_id`, `is_active`, `trashed`) → `room` IDs matching `RoomsTable` filters. Prefer a small helper/class used by both exports and the controller (testable without Livewire).
3. **Maatwebsite exports** under `App\Exports\`:
   - `RoomDesksExport` — `FromQuery` / `WithHeadings` / `WithMapping` (Thai headers per spec)
   - `RoomAssetsExport` — union: assets on desks in filtered rooms **∪** unassigned assets; location columns blank / “ยังไม่ผูกโต๊ะ” when unassigned
4. **HTTP** — `RoomExcelExportController` (or method on existing report controller) under `auth` middleware; `abort_unless($user->isAdmin(), 403)`; validate `type ∈ desks|assets`; `Excel::download(...)`.
5. **UI** — Filament Action on rooms list (prefer `ListRooms` header or `RoomsTable` header action so admin sees it next to Create): modal with Select/Radio โต๊ะ|ครุภัณฑ์; on submit redirect/open download URL with current table filter state + `type`. Visible only to admin.
6. **URLs** — `QrCodeGenerator::deskUrl` / `assetUrl` only.

## Risks & mitigations

| Risk | Mitigation |
|------|------------|
| Table filter keys ≠ query params | Inspect Livewire filter state keys; write helper tests with explicit params mirroring Filament |
| Large asset/desk sets timeout | v1 sync download OK; use `FromQuery` not full collection load |
| Modal can’t read filters | Put action on `ListRecords` page (`$this->tableFilters`) or table header action with Livewire access |
| Maatwebsite version vs Laravel 13 | Pin compatible release during `composer require`; fix if discover fails |

## Order (vertical slices)

1. Package + desks export path (helper + export + route + tests)
2. Assets export path (incl. unassigned) + tests
3. Filament modal wired to filters + visibility
4. Pint + final test pass

## Verification checkpoints

- After slice 1: admin downloads desks xlsx; staff 403; building filter scopes desks
- After slice 2: unassigned asset appears; filtered room assets appear; link column present in mapping tests
- After slice 3: modal on `/admin/rooms`; end-to-end manual smoke optional
- Final: `php artisan test --compact tests/Feature/Filament/RoomExcelExportTest.php` + pint

## Out of scope (do not implement)

Import, staff access, public `/a/{token}`, per-row room export, history/QR images, Filament Exporter plugin.
