// ผู้ดูแลระบบ: ผู้ใช้งาน เครื่องที่ติดตั้ง Agent การตั้งค่า และหน้าที่ไม่มีสิทธิ์เข้าถึง
import { as, go, shot, click } from '../lib.mjs';
import { touchAgents } from './db.mjs';
import { fld, btn, link, modal, openModal } from './admin.mjs';

export default async function () {
  const p = await as('admin');

  await go(p, '/admin/users');
  await shot(p, '8-1', { caption: 'รายการผู้ใช้งาน', marks: [
    { n: 1, loc: link(p, 'เพิ่มผู้ใช้งาน') }, { n: 2, loc: p.locator('.fi-ta-table').getByRole('link', { name: 'แก้ไข' }).first() },
  ] });
  await go(p, '/admin/users/create');
  await shot(p, '8-2', { caption: 'แบบฟอร์มเพิ่มผู้ใช้งาน', fullPage: true, marks: [
    { n: 1, loc: fld(p, 'ชื่อ-นามสกุล') }, { n: 2, loc: fld(p, 'อีเมล') }, { n: 3, loc: fld(p, 'บทบาท') },
    { n: 4, loc: fld(p, 'เปิดใช้งาน') }, { n: 5, loc: p.locator('.fi-section').nth(1) }, { n: 6, loc: btn(p, 'บันทึก') },
  ] });

  touchAgents();
  await p.setViewportSize({ width: 1760, height: 860 });
  await go(p, '/admin/agent-devices');
  await shot(p, '8-3', { caption: 'รายการเครื่องที่ติดตั้ง SRU Asset Agent', marks: [
    { n: 1, loc: p.locator('.fi-ta-search-field') },
    { n: 2, loc: p.locator('.fi-ta-table').getByRole('link', { name: 'ดู', exact: true }).first() },
  ] });
  await p.setViewportSize({ width: 1440, height: 860 });
  await p.locator('.fi-ta-table').getByRole('link', { name: 'ดู', exact: true }).first().click();
  await p.waitForURL(/agent-devices\/\d+/);
  await p.waitForTimeout(2500);
  const command = btn(p, 'สั่งงานเครื่อง');
  await shot(p, '8-4', { caption: 'รายละเอียดเครื่องที่ติดตั้ง Agent', marks: [
    { n: 1, loc: command }, { n: 2, loc: btn(p, 'ผูกครุภัณฑ์') }, { n: 3, loc: btn(p, 'เพิกถอนสิทธิ์') },
  ] });
  await command.click();
  await p.waitForTimeout(900);
  const message = p.locator('.fi-dropdown-panel:visible').getByRole('button', { name: 'ส่งข้อความ' });
  await shot(p, '8-5', { caption: 'เมนูสั่งงานเครื่องจากระยะไกล', marks: [
    { n: 1, loc: command }, { n: 2, loc: p.locator('.fi-dropdown-panel:visible') },
  ] });
  await openModal(p, message);
  await modal(p).locator('textarea').fill('ห้องปฏิบัติการจะปิดเวลา 16.30 น. กรุณาบันทึกงาน');
  await shot(p, '8-6', { caption: 'หน้าต่างส่งข้อความไปยังเครื่อง', clip: modal(p), marks: [
    { n: 1, loc: modal(p).locator('textarea') }, { n: 2, loc: modal(p).locator('button[type=submit]') },
  ] });

  await go(p, '/admin/agent-settings');
  await shot(p, '8-7', { caption: 'หน้าตั้งค่า Agent', marks: [
    { n: 1, loc: fld(p, 'PIN ใหม่') }, { n: 2, loc: fld(p, 'ยืนยัน PIN') }, { n: 3, loc: p.getByRole('button', { name: 'บันทึก PIN' }) },
  ] });

  const staff = await as('staff');
  await staff.goto('http://localhost:8123/admin');
  await staff.waitForTimeout(1500);
  await shot(staff, 'a-4', { caption: 'หน้า 403 เมื่อเข้าส่วนที่ไม่มีสิทธิ์' });

  const guest = await as(null);
  await go(guest, '/login');
  await guest.locator('#email').fill('staff@sru.local');
  await guest.locator('#password').fill('wrong-password');
  await click(guest.getByRole('button', { name: 'เข้าสู่ระบบ', exact: true }));
  await guest.getByText('อีเมลหรือรหัสผ่านไม่ถูกต้อง').waitFor();
  await shot(guest, 'a-5', { caption: 'ข้อความเมื่ออีเมลหรือรหัสผ่านไม่ถูกต้อง', clip: guest.locator('form').first() });
}
