# Intent: Export Excel จากหน้าแก้ไขห้อง (ทีละห้อง)

Confirmed via grilling session (2026-08-06); refined same day — UI on Edit Room (not Dashboard).

- **Outcome:** Admin กด Export บนหน้าแก้ไขห้อง → modal เลือกโต๊ะหรือครุภัณฑ์ → ได้ `.xlsx` เฉพาะห้องนั้น (ครุภัณฑ์เฉพาะที่ผูกโต๊ะในห้อง; ไม่รวม unassigned)
- **User:** Admin
- **Why now:** list-level export ไม่พอ — ต้องการไฟล์แยกห้องชัดๆ จากบริบทห้องที่กำลังดู
- **Success:** จาก Edit ห้อง A ได้ไฟล์โต๊ะ/ครุภัณฑ์ของ A เท่านั้น; ชื่อไฟล์มีรหัสห้อง
- **Constraint:** เฉพาะ admin; ปุ่มบน Edit Room; ใช้ `maatwebsite/excel` + route เดิมพร้อม `room_id`
- **Out of scope:** ปุ่มบน Dashboard; เปลี่ยนพฤติกรรม list export (ยังรวม unassigned); staff export; import; PDF
