# Spec: Export Excel จากหน้ารายการห้อง (`/admin/rooms`)

**Status:** Approved 2026-08-03  
**Intent:** [`docs/intent/excel-export.md`](../intent/excel-export.md)  
**Date:** 2026-08-03  

**Note (2026-08-06):** Per-room export จากหน้าแก้ไขห้องมี intent แยกที่ [`excel-export-per-room.md`](../intent/excel-export-per-room.md). Spec นี้ยังใช้กับ list export — ครุภัณฑ์ที่ยังไม่ผูกโต๊ะ**ยังรวม**ในโหมด assets ของ list ตามเดิม.

---

## Decisions (from open questions)

| # | Question | Decision |
|---|----------|----------|
| 1 | Excel package | **`maatwebsite/excel`** (อนุมัติแล้ว — ติดตั้งได้ในงานนี้) |
| 2 | Asset URL `/a/{token}` | **ยอมรับแบบต้อง login** — ใส่ URL ในไฟล์ตามที่มี ไม่เปลี่ยน auth ในงานนี้ |
| 3 | ครุภัณฑ์ที่ไม่ได้ผูกโต๊ะ | **ไม่ตัด** — รวมใน export ครุภัณฑ์ |
| 4 | UI | **Modal เลือกชนิด** (โต๊ะ / ครุภัณฑ์) ก่อนดาวน์โหลด |

### Filter × ครุภัณฑ์ที่ไม่ได้ผูกโต๊ะ

- ครุภัณฑ์ที่**ผูกโต๊ะ** → อยู่ในชุดเมื่อโต๊ะนั้นอยู่ในห้องที่ผ่านตัวกรองของตาราง
- ครุภัณฑ์ที่**ยังไม่ผูกโต๊ะ** → **รวมเสมอ** ใน export ครุภัณฑ์ (ตัวกรองอาคาร/ห้องไม่มีผลกับกลุ่มนี้ เพราะไม่มีตำแหน่งห้อง)
- คอลัมน์ห้อง/อาคาร/โต๊ะของแถวที่ยังไม่ผูก = ว่าง หรือข้อความเช่น “ยังไม่ผูกโต๊ะ”

---

## Assumptions (locked)

1. **โต๊ะ = `Desk`**, **ครุภัณฑ์ = `Asset`**
2. **ขอบเขตครุภัณฑ์:** (ผูกโต๊ะในห้องที่กรอง) ∪ (ยังไม่ผูกโต๊ะใด) — ดู Decisions ด้านบน
3. **ไม่มีตัวกรองห้อง = ชุดห้องที่ตารางแสดงอยู่** (รวม `building_id` / `is_active` / `TrashedFilter`); ไม่บังคับเลือกอาคารก่อน
4. **ลิงก์:** โต๊ะ = `QrCodeGenerator::deskUrl()` (public); ครุภัณฑ์ = `QrCodeGenerator::assetUrl()` (ต้อง login — ยอมรับแล้ว)
5. **ไม่รวม soft-deleted desks/assets** ในแถว (แม้ TrashedFilter โชว์ห้องที่ถูกลบ)
6. **Package:** `maatwebsite/excel`
7. **UI:** ปุ่ม toolbar “Export Excel” เปิด **modal** ให้เลือกชนิด โต๊ะ | ครุภัณฑ์ แล้วดาวน์โหลด
8. **ชื่อไฟล์:** `desks-{Y-m-d}.xlsx` / `assets-{Y-m-d}.xlsx`
9. **Header ภาษาไทย**; enum ใช้ `->label()`
10. **Download:** synchronous ผ่าน authenticated route + Maatwebsite export (คล้ายแนว PDF desk-readiness เรื่องสิทธิ์) — ไม่ใช้ Filament Exporter plugin ใน v1

---

## Objective

Admin บน `/admin/rooms` กด Export Excel → เลือกชนิดใน modal → ได้ `.xlsx` ตามตัวกรองห้อง (และรวมครุภัณฑ์ที่ยังไม่ผูกโต๊ะเมื่อเลือกครุภัณฑ์) เพื่อเปิดใน Excel หรือส่งต่อ

### User stories

1. Admin กรองห้องตามอาคาร → Export โต๊ะ → ได้เฉพาะโต๊ะในห้องที่ผ่านตัวกรอง + ลิงก์สาธารณะ
2. Admin Export ครุภัณฑ์ → ได้ครุภัณฑ์ในห้องที่กรอง **และ** ครุภัณฑ์ที่ยังไม่ผูกโต๊ะ + ลิงก์ `/a/{token}`
3. Staff ไม่เห็นปุ่ม หรือได้ 403

### Out of scope

- ปุ่ม export ทีละแถวห้อง
- Import Excel กลับเข้าระบบ
- ประวัติซ่อม / movement / log / รูป / SVG QR ในไฟล์
- Scheduled / email export
- ให้ staff export ได้
- เปลี่ยน `/a/{token}` ให้ public โดยไม่ login

---

## Tech Stack

| Layer | Choice |
|-------|--------|
| App | Laravel 13, PHP 8.3+, Filament 5, Livewire 4 |
| AuthZ | `User::isAdmin()` |
| Excel | **`maatwebsite/excel`** |
| UI | Filament table toolbar action + **modal** (select type) บน `RoomsTable` |
| Download | Auth route + Maatwebsite download/stream |

---

## Commands

```text
Dev:     composer run dev
Install: composer require maatwebsite/excel
Test:    php artisan test --compact --filter=RoomExcelExport
         php artisan test --compact tests/Feature/Filament/RoomExcelExportTest.php
Lint:    vendor/bin/pint --dirty --format agent
Artisan: php artisan route:list --path=admin
```

---

## Project Structure

```text
docs/intent/excel-export.md
docs/specs/rooms-excel-export.md

app/Filament/Resources/Rooms/Tables/RoomsTable.php
  → toolbar Action “Export Excel” → modal เลือกชนิด → redirect/download URL

app/Exports/RoomDesksExport.php          → Maatwebsite FromQuery / WithHeadings / WithMapping
app/Exports/RoomAssetsExport.php

app/Http/Controllers/RoomExcelExportController.php
  → export(Request) — type=desks|assets, filters, abort_unless admin

routes/web.php
  → GET auth route สำหรับดาวน์โหลด

tests/Feature/Filament/RoomExcelExportTest.php
```

---

## Code Style

- ตามโค้ดที่มี: return types, Thai labels, `abort_unless(...->isAdmin(), 403)`
- URL ผ่าน `QrCodeGenerator`
- Eager-load relations ที่ map ใช้
- Export classes ภายใต้ `App\Exports` ตาม convention ของ Maatwebsite

```php
public function __invoke(Request $request): BinaryFileResponse|StreamedResponse
{
    abort_unless($request->user()?->isAdmin(), 403);

    $type = $request->validate(['type' => ['required', 'in:desks,assets']])['type'];
    $roomIds = $this->filteredRoomIds($request);

    return match ($type) {
        'desks' => Excel::download(new RoomDesksExport($roomIds), 'desks-'.now()->format('Y-m-d').'.xlsx'),
        'assets' => Excel::download(new RoomAssetsExport($roomIds), 'assets-'.now()->format('Y-m-d').'.xlsx'),
    };
}
```

---

## Functional requirements

### Entry point

- `/admin/rooms` table **toolbar**
- ปุ่มเดียว **Export Excel** (admin only) → **modal** มี select/radio: โต๊ะ | ครุภัณฑ์ → ยืนยันแล้วดาวน์โหลด
- ส่ง filter ปัจจุบันของตาราง + `type` ไปกับ request

### Filter behavior (โต๊ะ และครุภัณฑ์ที่ผูกโต๊ะ)

- `building_id`, `is_active`, `TrashedFilter` ตามตาราง Rooms
- ครุภัณฑ์ไม่ผูกโต๊ะ: รวมเสมอ (ดู Decisions)

### Export โต๊ะ — one row per desk

| Column (TH) | Source |
|-------------|--------|
| อาคาร | `room.building.name` |
| รหัสห้อง | `room.code` |
| ชื่อห้อง | `room.name` |
| เลขโต๊ะ | `desk_number` |
| ป้ายโต๊ะ | `displayLabel()` / `label` |
| เปิดใช้งาน | `is_active` |
| สถานะรวมโต๊ะ | จาก traffic light → ข้อความไทย |
| รหัสเคส | `caseAsset.asset_code` |
| สถานะเคส | `caseAsset.status->label()` |
| รหัสจอ | `monitorAsset.asset_code` |
| สถานะจอ | `monitorAsset.status->label()` |
| ลิงก์สาธารณะ | `QrCodeGenerator::deskUrl()` |

เรียง: ห้อง แล้ว `desk_number`

### Export ครุภัณฑ์ — one row per asset

ชุดข้อมูล = assets บนโต๊ะในห้องที่กรอง **∪** assets ที่ยังไม่ผูกโต๊ะ

| Column (TH) | Source |
|-------------|--------|
| รหัสครุภัณฑ์ | `asset_code` |
| ประเภท | `type->label()` |
| ยี่ห้อ | `brand` |
| รุ่น | `model` |
| หมายเลขเครื่อง | `serial_number` |
| สถานะ | `status->label()` |
| สถานะ MIS | `mis_status` |
| อาคาร | โต๊ะปัจจุบัน หรือว่าง |
| รหัสห้อง | โต๊ะปัจจุบัน หรือว่าง |
| ชื่อห้อง | โต๊ะปัจจุบัน หรือว่าง |
| โต๊ะ | `displayLabel()` หรือว่าง |
| บทบาทบนโต๊ะ | เคส / จอ / ว่าง |
| หมายเหตุ | `notes` |
| ลิงก์สาธารณะ | `QrCodeGenerator::assetUrl()` |

### Empty result

- คืน `.xlsx` ที่มีหัวตารางอย่างน้อย (ไม่ error)

### Permissions

- Admin: ได้ไฟล์
- Staff / guest: 403; ซ่อนปุ่มจาก staff ถ้าทำได้ใน Filament

---

## Testing Strategy

| Case | Expect |
|------|--------|
| Admin + type=desks | 200, attachment `.xlsx` |
| Admin + building filter + desks | เฉพาะโต๊ะในอาคารนั้น |
| Admin + type=assets | มีทั้ง asset ในห้องที่กรอง และ asset ที่ไม่ผูกโต๊ะ; มีคอลัมน์ลิงก์ |
| Unassigned asset | **โผล่** ใน export ครุภัณฑ์ |
| Staff | 403 |
| Guest | redirect login / 403 |

ไฟล์: `tests/Feature/Filament/RoomExcelExportTest.php`

---

## Boundaries

### Always

- รันเทสที่เกี่ยวข้องก่อนปิดงาน
- `vendor/bin/pint --dirty --format agent`
- `isAdmin()` สอดคล้อง PDF export
- อัปเดต spec ถ้าเปลี่ยนขอบเขต

### Ask first

- เปลี่ยน `/a/{token}` ให้ public
- ขยายปุ่มไปหน้า Desks/Assets index
- เปลี่ยนชุดคอลัมน์จากตารางนี้
- เปลี่ยน package จาก `maatwebsite/excel`

### Never

- Commit secrets
- Import Excel ในงานนี้
- ให้ staff export โดยไม่แก้ intent/spec
- ใส่ประวัติ / QR image ในไฟล์

---

## Success Criteria

1. Admin บน `/admin/rooms` กด Export Excel แล้วเจอ **modal เลือกโต๊ะ/ครุภัณฑ์**
2. ผลเคารพ filter ห้องสำหรับโต๊ะ และสำหรับครุภัณฑ์ที่ผูกโต๊ะ; ครุภัณฑ์ไม่ผูกโต๊ะรวมเสมอ
3. `.xlsx` เปิดได้ มีหัวไทย และคอลัมน์ลิงก์
4. Staff ได้ 403 / ไม่มีปุ่ม
5. Feature tests ผ่าน
6. ใช้ `maatwebsite/excel`; ไม่เปลี่ยน auth ของ asset QR ในงานนี้

---

## Open Questions

ไม่มีค้าง — ตอบครบแล้ว 2026-08-03

---

## Approval

- [x] Open questions ตอบแล้ว
- [x] Assumptions อัปเดตตามคำตอบแล้ว
- [x] Human อนุมัติ spec นี้ → ไป Phase 2 (Plan)
