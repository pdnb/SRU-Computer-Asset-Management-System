// ผู้ดูแลระบบ: ใบงานซ่อม คิวอนุมัติ และรายงาน
import { as, go, shot, click } from '../lib.mjs';
import { touchAgents } from './db.mjs';
import { fld, btn, act, modal, openModal, toast, dismissToasts } from './admin.mjs';

export default async function () {
  const p = await as('admin');
  const table = () => p.locator('.fi-ta-table');
  const rowAction = (name) => table().getByRole('button', { name, exact: true }).first();

  const wide = () => p.setViewportSize({ width: 1880, height: 860 }); // ให้เห็นปุ่มท้ายตาราง
  const normal = () => p.setViewportSize({ width: 1440, height: 860 });
  await wide();
  await go(p, '/admin/repair-tickets');
  await shot(p, '6-20', { caption: 'รายการใบงานซ่อม', marks: [
    { n: 1, loc: p.locator('.fi-ta-search-field') }, { n: 2, loc: rowAction('เริ่มซ่อม') }, { n: 3, loc: rowAction('ปิดงานซ่อม') },
  ] });
  await openModal(p, rowAction('เริ่มซ่อม'));
  await shot(p, '6-21', { caption: 'หน้าต่างยืนยันการเริ่มซ่อม', clip: modal(p), marks: [{ n: 1, loc: modal(p).locator('button[type=submit]') }] });
  await modal(p).locator('button[type=submit]').click();
  await toast(p, 'กำลังซ่อม');
  await dismissToasts(p);
  await openModal(p, rowAction('ปิดงานซ่อม'));
  await fld(p, 'สิ่งที่แก้ไข').locator('textarea').fill('ตรวจสอบและเปลี่ยนอะไหล่ที่ชำรุด ทดสอบใช้งานได้ปกติ');
  await fld(p, 'อะไหล่ที่ใช้').locator('textarea').fill('RAM 8GB 1 แถว');
  await fld(p, 'ค่าใช้จ่าย').locator('input').fill('650');
  await shot(p, '6-22', { caption: 'หน้าต่างบันทึกปิดงานซ่อม', clip: modal(p), marks: [
    { n: 1, loc: fld(p, 'สิ่งที่แก้ไข') }, { n: 2, loc: fld(p, 'อะไหล่ที่ใช้') }, { n: 3, loc: fld(p, 'ค่าใช้จ่าย') },
    { n: 4, loc: fld(p, 'สถานะครุภัณฑ์หลังซ่อม') }, { n: 5, loc: modal(p).locator('button[type=submit]') },
  ] });
  await modal(p).locator('button[type=submit]').click();
  await toast(p, 'ปิดงานซ่อมเรียบร้อยแล้ว');
  await shot(p, '6-23', { caption: 'ผลการปิดงานซ่อมจากแผงผู้ดูแลระบบ' });
  await dismissToasts(p);

  await go(p, '/admin/approval-queue');
  await shot(p, '6-24', { caption: 'คิวอนุมัติคำขอย้ายและจำหน่าย', marks: [
    { n: 1, loc: rowAction('อนุมัติ') }, { n: 2, loc: rowAction('ปฏิเสธ') },
  ] });
  await openModal(p, rowAction('อนุมัติ'));
  await modal(p).locator('textarea').fill('เห็นชอบให้ดำเนินการ');
  await shot(p, '6-25', { caption: 'หน้าต่างอนุมัติคำขอ', clip: modal(p), marks: [
    { n: 1, loc: modal(p).locator('textarea') }, { n: 2, loc: modal(p).locator('button[type=submit]') },
  ] });
  await modal(p).locator('button[type=submit]').click();
  await toast(p, 'อนุมัติคำขอเรียบร้อยแล้ว');
  await dismissToasts(p);
  await openModal(p, rowAction('ปฏิเสธ'));
  await modal(p).locator('textarea').fill('ขอให้แนบผลการตรวจสภาพเพิ่มเติม');
  await shot(p, '6-26', { caption: 'หน้าต่างปฏิเสธคำขอ', clip: modal(p), marks: [
    { n: 1, loc: modal(p).locator('textarea') }, { n: 2, loc: modal(p).locator('button[type=submit]') },
  ] });
  await modal(p).locator('button[type=submit]').click();
  await toast(p, 'ปฏิเสธคำขอแล้ว');
  await dismissToasts(p);

  // ---------- รายงาน ----------
  await go(p, '/admin/desk-readiness-report');
  await shot(p, '7-1', { caption: 'รายงานความพร้อมโต๊ะ/ห้อง', marks: [
    { n: 1, loc: fld(p, 'อาคาร') }, { n: 2, loc: fld(p, 'ห้องเรียน') }, { n: 3, loc: act(p, 'Export PDF') },
  ] });

  await go(p, '/admin/room-inspections');
  const view = table().getByRole('link', { name: 'ดูรายละเอียด' }).first();
  await shot(p, '7-2', { caption: 'ประวัติตรวจเช็คห้อง', marks: [{ n: 1, loc: view }] });
  await view.click();
  await p.waitForURL(/room-inspections\/\d+/);
  await p.waitForTimeout(1500);
  await shot(p, '7-3', { caption: 'รายละเอียดผลการตรวจเช็คห้อง' });

  await wide();
  await go(p, '/admin/inspection-followups');
  await shot(p, '7-4', { caption: 'รายการติดตามครุภัณฑ์หาย', marks: [
    { n: 1, loc: p.getByRole('link', { name: /ครุภัณฑ์หาย/ }).last().locator('..') }, { n: 2, loc: rowAction('จัดการแล้ว') },
  ] });
  await openModal(p, rowAction('จัดการแล้ว'));
  await modal(p).locator('textarea').first().fill('พบเคสที่ห้องซ่อมบำรุง นำกลับมาติดตั้งแล้ว');
  await shot(p, '7-5', { caption: 'หน้าต่างปิดรายการติดตาม', clip: modal(p), marks: [
    { n: 1, loc: modal(p).locator('textarea').first() }, { n: 2, loc: modal(p).locator('button[type=submit]') },
  ] });
  await modal(p).locator('button[type=submit]').click();
  await p.waitForTimeout(2000);
  await dismissToasts(p);
  await go(p, '/admin/inspection-followups/facilities');
  await shot(p, '7-6', { caption: 'รายการติดตามสิ่งอำนวยความสะดวก', marks: [{ n: 1, loc: rowAction('จัดการแล้ว') }] });

  await normal();
  touchAgents();
  await go(p, '/admin/computer-usage-report');
  await p.waitForTimeout(3000);
  await shot(p, '7-7', { caption: 'สถิติการใช้งานเครื่องคอมพิวเตอร์', marks: [
    { n: 1, loc: fld(p, 'ตั้งแต่วันที่') }, { n: 2, loc: fld(p, 'ถึงวันที่') }, { n: 3, loc: fld(p, 'อาคาร') },
    { n: 4, loc: fld(p, 'ห้อง') }, { n: 5, loc: act(p, 'Export Excel') },
  ] });
  await shot(p, '7-8', { caption: 'สถิติการใช้งานทั้งหน้ารายงาน', fullPage: true });
}
