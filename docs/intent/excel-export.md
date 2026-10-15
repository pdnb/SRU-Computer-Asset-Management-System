# Intent: Export Excel จากหน้ารายการห้อง

Confirmed via grilling session (2026-08-03). Spec decisions updated same day.

- **Outcome:** Admin กดปุ่ม toolbar บน `/admin/rooms` → **modal เลือกโต๊ะหรือครุภัณฑ์** → ได้ `.xlsx` ตามตัวกรองห้อง (ครุภัณฑ์รวมชิ้นที่ยังไม่ผูกโต๊ะ) — เปิดใน Excel / ส่งต่อคนนอกระบบได้
- **User:** Admin
- **Why now:** ยังไม่มีทางดึงรายการโต๊ะ/ครุภัณฑ์เป็น Excel จากหน้ารายการห้อง
- **Success:** ได้ไฟล์ตามประเภทที่เลือก + ตามตัวกรอง; รายละเอียดครบ + คอลัมน์ลิงก์สาธารณะ (desk public / asset URL ที่อาจต้อง login)
- **Constraint:** เฉพาะ admin; modal บน `/admin/rooms`; `maatwebsite/excel`
- **Out of scope:** import กลับ, ประวัติ/log/รูป/QR image, รายงานอัตโนมัติ, staff export, เปลี่ยน auth ของ `/a/{token}` ให้ public
- **Related:** per-room export จากหน้าแก้ไขห้อง — [`excel-export-per-room.md`](excel-export-per-room.md) (list export ยังรวมครุภัณฑ์ที่ยังไม่ผูกโต๊ะตามเดิม)
