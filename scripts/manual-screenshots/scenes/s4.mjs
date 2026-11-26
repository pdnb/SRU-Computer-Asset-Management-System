// ผู้ดูแลระบบ: แดชบอร์ด โครงสร้างสถานที่ ครุภัณฑ์ และการพิมพ์ QR
import { as, go, shot, click } from '../lib.mjs';
import { desk, touchAgents } from './db.mjs';
import { fld, btn, link, act, modal, openModal } from './admin.mjs';

export default async function () {
  const d = desk('COM1', 1);
  const p = await as('admin');
  touchAgents();

  await go(p, '/admin');
  await p.waitForTimeout(3000);
  await shot(p, '6-1', { caption: 'แดชบอร์ดภาพรวมระบบและเมนูของผู้ดูแลระบบ', marks: [
    { n: 1, loc: p.locator('.fi-sidebar-nav') },
    { n: 2, loc: p.locator('.fi-wi-stats-overview').first() },
    { n: 3, loc: p.locator('.fi-global-search') },
    { n: 4, loc: p.locator('.fi-user-menu') },
  ] });
  await shot(p, '6-2', { caption: 'กราฟและตารางบนแดชบอร์ด', fullPage: true });

  await go(p, '/admin/buildings');
  await shot(p, '6-3', { caption: 'รายการอาคาร', marks: [
    { n: 1, loc: link(p, 'เพิ่มอาคาร') }, { n: 2, loc: act(p, 'แก้ไข') },
  ] });
  await go(p, '/admin/buildings/create');
  await shot(p, '6-4', { caption: 'แบบฟอร์มเพิ่มอาคาร', marks: [
    { n: 1, loc: fld(p, 'รหัสอาคาร') }, { n: 2, loc: fld(p, 'ชื่ออาคาร') }, { n: 3, loc: btn(p, 'บันทึก') },
  ] });

  await go(p, '/admin/rooms');
  await shot(p, '6-5', { caption: 'รายการห้องเรียน', marks: [
    { n: 1, loc: link(p, 'เพิ่มห้องเรียน') }, { n: 2, loc: p.locator('.fi-ta-table').getByRole('link', { name: 'แดชบอร์ด' }).first() },
    { n: 3, loc: p.locator('.fi-ta-table').getByRole('link', { name: 'แก้ไข' }).first() }, { n: 4, loc: btn(p, 'Export') },
  ] });
  await openModal(p, btn(p, 'Export'));
  await shot(p, '6-6', { caption: 'หน้าต่างส่งออกข้อมูลห้องเป็น Excel', clip: modal(p), marks: [
    { n: 1, loc: modal(p).locator('.fi-fo-field').first() }, { n: 2, loc: modal(p).getByRole('button', { name: 'ดาวน์โหลด' }) },
  ] });
  await go(p, '/admin/rooms/create');
  await shot(p, '6-7', { caption: 'แบบฟอร์มเพิ่มห้องเรียน', marks: [
    { n: 1, loc: fld(p, 'อาคาร') }, { n: 2, loc: fld(p, 'รหัสห้อง') }, { n: 3, loc: fld(p, 'ชื่อห้อง') },
    { n: 4, loc: fld(p, 'จำนวนโต๊ะผู้เรียน') }, { n: 5, loc: btn(p, 'บันทึก') },
  ] });
  await go(p, `/admin/rooms/${d.roomId}/dashboard`);
  await shot(p, '6-8', { caption: 'แดชบอร์ดรายห้อง', marks: [{ n: 1, loc: link(p, 'แก้ไขห้อง') }] });

  await go(p, '/admin/desks');
  await shot(p, '6-9', { caption: 'รายการโต๊ะ', marks: [{ n: 1, loc: link(p, 'เพิ่มโต๊ะ') }, { n: 2, loc: p.locator('.fi-ta-search-field') }] });
  await go(p, `/admin/desks/${d.id}/edit`);
  const tab = (name) => p.getByRole('tab', { name });
  await tab('ครุภัณฑ์').click();
  await p.waitForTimeout(700);
  await shot(p, '6-10', { caption: 'การผูกเคสและหน้าจอกับโต๊ะ', marks: [
    { n: 1, loc: tab('ครุภัณฑ์') }, { n: 2, loc: fld(p, 'เคส (Case)') }, { n: 3, loc: fld(p, 'หน้าจอ (Monitor)') },
    { n: 4, loc: btn(p, 'บันทึก') },
  ] });
  await tab('QR Code').click();
  await p.waitForTimeout(1500);
  await shot(p, '6-11', { caption: 'QR Code ประจำโต๊ะ', marks: [{ n: 1, loc: tab('QR Code') }] });

  await go(p, '/admin/assets');
  await shot(p, '6-12', { caption: 'รายการครุภัณฑ์', marks: [
    { n: 1, loc: p.locator('.fi-ta-search-field') }, { n: 2, loc: p.getByRole('button', { name: /กรอง|ฟิลเตอร์/ }).first() },
    { n: 3, loc: link(p, 'เพิ่มครุภัณฑ์') }, { n: 4, loc: link(p, 'นำเข้าจาก MIS') },
  ] });

  // เลือกหลายรายการแล้วพิมพ์ QR
  const boxes = p.locator('.fi-ta-table tbody input[type=checkbox]');
  await boxes.nth(0).check();
  await boxes.nth(1).check();
  await p.waitForTimeout(500);
  const bulk = p.locator('.fi-ta-header-toolbar button').filter({ hasText: /เปิดการดำเนินการ|การดำเนินการ|การกระทำ/ }).first();
  await bulk.click();
  await p.waitForTimeout(800);
  await shot(p, '6-13', { caption: 'การเลือกครุภัณฑ์หลายรายการเพื่อพิมพ์ QR', marks: [
    { n: 1, loc: boxes.nth(0) }, { n: 2, loc: bulk }, { n: 3, loc: p.getByRole('button', { name: 'พิมพ์ QR', exact: true }).last() },
  ] });

  await go(p, '/admin/assets/create');
  await shot(p, '6-14', { caption: 'แบบฟอร์มเพิ่มครุภัณฑ์', fullPage: true, marks: [
    { n: 1, loc: fld(p, 'รหัสครุภัณฑ์') }, { n: 2, loc: fld(p, 'ประเภท') }, { n: 3, loc: fld(p, 'สถานะ') }, { n: 4, loc: btn(p, 'บันทึก') },
  ] });

  await go(p, `/admin/assets/${d.caseId}/edit`);
  await p.waitForTimeout(1500);
  await shot(p, '6-15', { caption: 'หน้าแก้ไขครุภัณฑ์', fullPage: true, marks: [
    { n: 1, loc: act(p, 'พิมพ์ QR') }, { n: 2, loc: btn(p, 'ย้ายตำแหน่ง') },
    { n: 3, loc: p.locator('.fi-tabs').last() }, { n: 4, loc: btn(p, 'บันทึก') },
  ] });
  await openModal(p, btn(p, 'ย้ายตำแหน่ง'));
  await shot(p, '6-16', { caption: 'หน้าต่างย้ายตำแหน่งครุภัณฑ์', clip: modal(p), marks: [
    { n: 1, loc: fld(modal(p).page(), 'ห้องปลายทาง') }, { n: 2, loc: fld(p, 'เหตุผลการย้าย') },
  ] });

  await go(p, `/print/options/desk/${d.id}`);
  await shot(p, '6-17', { caption: 'หน้าตั้งค่าก่อนพิมพ์ QR', marks: [
    { n: 1, loc: p.locator('#paper').locator('..') }, { n: 2, loc: p.locator('#columns').locator('..') },
    { n: 3, loc: p.getByRole('button', { name: 'พิมพ์ PDF' }) },
  ] });

  await go(p, '/admin/import-mis-assets');
  await shot(p, '6-19', { caption: 'หน้านำเข้าครุภัณฑ์จาก MIS', marks: [
    { n: 1, loc: p.locator('.fi-section').first() }, { n: 2, loc: p.locator('.fi-section').nth(1) }, { n: 3, loc: btn(p, 'ดู Preview') },
  ] });
}
