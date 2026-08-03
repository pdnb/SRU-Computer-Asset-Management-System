# Todo: Rooms Excel Export

Spec: `docs/specs/rooms-excel-export.md`  
Plan: `tasks/plan.md`

---

## Task 1: Install maatwebsite/excel

**Status:** Done (`maatwebsite/excel` ^3.1.0; provider registered in `bootstrap/providers.php`)

---

## Task 2: Room filter helper + desks export + download route

**Status:** Done

---

## Checkpoint: After Tasks 1–2

- [x] Desks export tests green
- [x] Building filter scopes desk rows

---

## Task 3: Assets export (filtered ∪ unassigned)

**Status:** Done

---

## Checkpoint: After Task 3

- [x] Unassigned asset assertion passes
- [x] Link column covered

---

## Task 4: Filament Export Excel modal on rooms list

**Status:** Done — header action on `ListRooms`

---

## Task 5: Pint + final verification

**Status:** Done

- [x] `vendor/bin/pint --dirty --format agent`
- [x] `php artisan test --compact tests/Feature/Filament/RoomExcelExportTest.php` (7 passed)
- [x] Route `admin.rooms.export-excel` listed

---

## Final checkpoint

- [x] Spec success criteria met (tests + route + UI action)
- [ ] Human review / optional full suite
