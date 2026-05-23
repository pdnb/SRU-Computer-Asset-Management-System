# Database Design — SRU Asset Tracking

ออกแบบตาม [features.md](../features.md) เฟส 1: ล็อก **1 โต๊ะ = เคส + หน้าจอ** ผ่าน `desks.case_asset_id` และ `desks.monitor_asset_id`

## ER Diagram

```mermaid
erDiagram
    users ||--o{ asset_movements : "moved_by"
    users ||--o{ movement_requests : "requested_by"
    users ||--o{ movement_requests : "approved_by"
    users ||--o{ disposal_requests : "requested_by"
    users ||--o{ disposal_requests : "approved_by"
    users ||--o{ repair_tickets : "assigned_to"
    users ||--o{ repair_histories : "repaired_by"

    buildings ||--o{ rooms : "has"
    rooms ||--o{ desks : "has"
    desks ||--o| assets : "case_asset"
    desks ||--o| assets : "monitor_asset"

    assets ||--o{ asset_movements : "tracks"
    assets ||--o{ movement_requests : "requests"
    assets ||--o{ disposal_requests : "requests"
    assets ||--o{ repair_tickets : "reports"
    assets ||--o{ repair_histories : "logs"

    desks ||--o{ asset_movements : "from_desk"
    desks ||--o{ asset_movements : "to_desk"
    desks ||--o{ movement_requests : "from_desk"
    desks ||--o{ movement_requests : "to_desk"
    desks ||--o{ repair_tickets : "reported_at"

    repair_tickets ||--o| repair_histories : "closes_into"

    users {
        bigint id PK
        string name
        string email UK
        enum role "admin|staff|user"
    }

    buildings {
        bigint id PK
        string code UK
        string name
        boolean is_active
    }

    rooms {
        bigint id PK
        bigint building_id FK
        string code
        string name
        int desk_count "โต๊ะ 1..N (ไม่รวม 0)"
        boolean is_active
    }

    desks {
        bigint id PK
        bigint room_id FK
        int desk_number "0=ผู้สอน, 1..N"
        bigint case_asset_id FK "nullable"
        bigint monitor_asset_id FK "nullable"
        string qr_token UK
    }

    assets {
        bigint id PK
        string asset_code UK
        enum type "case|monitor"
        string brand
        string model
        enum status
        string qr_token UK
        text notes
    }

    asset_movements {
        bigint id PK
        bigint asset_id FK
        bigint from_desk_id FK "nullable"
        bigint to_desk_id FK "nullable"
        text reason
        bigint moved_by FK
        timestamp moved_at
    }

    movement_requests {
        bigint id PK
        bigint asset_id FK
        bigint from_desk_id FK
        bigint to_desk_id FK
        text reason
        enum status "pending|approved|rejected"
        bigint requested_by FK
        bigint approved_by FK "nullable"
    }

    disposal_requests {
        bigint id PK
        bigint asset_id FK
        text reason
        enum status
        bigint requested_by FK
        bigint approved_by FK "nullable"
    }

    repair_tickets {
        bigint id PK
        bigint asset_id FK
        bigint desk_id FK "nullable"
        enum status
        enum source
        text symptom
        bigint assigned_to FK "nullable"
    }

    repair_histories {
        bigint id PK
        bigint repair_ticket_id FK "nullable"
        bigint asset_id FK
        text symptom
        text actions_taken
        text parts_used
        decimal cost
        enum status_after
        bigint repaired_by FK
        timestamp repaired_at
    }
```

## ความสัมพันธ์หลัก

| ความสัมพันธ์ | คำอธิบาย |
|-------------|----------|
| `buildings` → `rooms` | 1 อาคารมีหลายห้อง |
| `rooms` → `desks` | 1 ห้องมีโต๊ะ 0 (ผู้สอน) ถึง N |
| `desks` → `assets` | โต๊ะละ 2 ช่องคงที่: เคส + จอ (FK แยก, nullable ตอนยังไม่ผูก) |
| `assets` → `repair_*` | ประวัติซ่อมติดกับครุภัณฑ์ แม้ย้ายโต๊ะแล้ว |
| `asset_movements` | บันทึกย้ายตำแหน่งหลังอนุมัติ/ดำเนินการแล้ว (audit log) |

## Enum ค่ามาตรฐาน (คอลัมน์ DB เป็นภาษาอังกฤษ)

### `users.role`
| ค่า | ความหมาย |
|-----|----------|
| `admin` | ผู้ดูแลระบบ |
| `staff` | ช่าง / เทคนิค |
| `user` | อาจารย์ / นักศึกษา (ล็อกอินแล้วดูห้อง) |

### `assets.type`
| ค่า | ความหมาย |
|-----|----------|
| `case` | เคส |
| `monitor` | หน้าจอ |

### `assets.status` / `repair_histories.status_after`
| ค่า | ความหมาย (UI) |
|-----|----------------|
| `in_service` | ใช้งานปกติ |
| `damaged` | ชำรุด (รอซ่อม) |
| `repairing` | กำลังซ่อม |
| `spare` | สำรอง (ในคลัง) |
| `disposed` | จำหน่ายออก |

### `repair_tickets.status`
| ค่า | ความหมาย |
|-----|----------|
| `reported` | แจ้งเสียแล้ว |
| `in_progress` | กำลังซ่อม |
| `completed` | ปิดงานแล้ว |
| `cancelled` | ยกเลิก |

### `repair_tickets.source`
| ค่า | ความหมาย |
|-----|----------|
| `public_desk_qr` | สแกนโต๊ะไม่ล็อกอิน |
| `staff` | ช่างสร้าง/รับงาน |
| `admin` | แอดมิน |

## ข้อจำกัดสำคัญ (DB + แอป)

1. **`desks`**: `UNIQUE(room_id, desk_number)` — โต๊ะ 0 มีได้เพียง 1 ต่อห้อง
2. **`assets.type`**: เคสผูกได้เฉพาะ `case_asset_id`, จอเฉพาะ `monitor_asset_id` (ตรวจในแอป)
3. **`assets.asset_code`**, **`qr_token`**: unique ทั้งตาราง `assets` และ `desks`
4. **ครุภัณฑ์หนึ่งชิ้น** อยู่บนโต๊ะได้ครั้งละ 1 ที่ (ตรวจก่อน assign / approve move)
5. **`repair_histories`**: เก็บถาวรหลังปิด ticket; `repair_ticket_id` nullable สำหรับบันทึกย้อนหลัง

## ลำดับ Migration

```
users (มีอยู่) → add role
→ buildings → rooms → assets → desks
→ asset_movements, movement_requests, disposal_requests
→ repair_tickets → repair_histories
```

## Filament Admin (`/admin`)

CRUD อาคาร / ห้อง / โต๊ะ / ครุภัณฑ์ — เข้าสู่ระบบด้วยบัญชี **Admin** เท่านั้น

| Resource | คุณสมบัติ |
|----------|-----------|
| อาคาร | CRUD + จัดการห้องในอาคาร (Relation) |
| ห้องเรียน | CRUD + สร้างโต๊ะ 0–N อัตโนมัติ + จัดการโต๊ะ |
| โต๊ะ | ผูกเคส/จอ (กรองประเภท), แสดงสถานะรวม, QR |
| ครุภัณฑ์ | ประเภท/สถานะภาษาไทย, แสดงตำแหน่งโต๊ะปัจจุบัน |

## ข้อมูลตัวอย่าง (Seeders)

```bash
php artisan migrate:fresh --seed
```

| บัญชี | รหัสผ่าน | บทบาท |
|--------|----------|--------|
| `admin@sru.local` | `password` | ผู้ดูแลระบบ |
| `staff@sru.local` | `password` | ช่างเทคนิค |
| `user@sru.local` | `password` | ผู้ใช้ทั่วไป |

**โครงสร้างตัวอย่าง**

- อาคาร `DIPANGKORN` → ห้อง `COM-1` (โต๊ะ 0–42, OptiPlex 3060) พร้อมครุภัณฑ์ครบทุกโต๊ะ
- ข้อมูลจากแผนผังห้องปฏิบัติการจริง: สถานะสีส้ม (ครุภัณฑ์ไม่ตรง) บันทึกใน `notes`, โต๊ะ 21/38 มีครุภัณฑ์ชำรุด (`Damaged`)

## QR Public URL (อ้างอิง)

| Entity | Token column | Route ตัวอย่าง |
|--------|--------------|----------------|
| Desk | `desks.qr_token` | `/d/{qr_token}` |
| Asset | `assets.qr_token` | `/a/{qr_token}` |
