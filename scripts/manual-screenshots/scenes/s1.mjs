// การเข้าสู่ระบบ แผนผังห้อง และการแจ้งซ่อมโดยผู้ใช้ทั่วไป
import { as, go, shot, click } from '../lib.mjs';
import { desk } from './db.mjs';

export default async function () {
  const guest = await as(null);
  await go(guest, '/login');
  await shot(guest, '1-1', { caption: 'หน้าเข้าสู่ระบบ', marks: [
    { n: 1, loc: guest.locator('#email') }, { n: 2, loc: guest.locator('#password') },
    { n: 3, loc: guest.getByRole('button', { name: 'เข้าสู่ระบบ', exact: true }) },
    { n: 4, loc: guest.getByRole('link', { name: 'เข้าสู่ระบบด้วยบัญชีมหาวิทยาลัย' }) },
    { n: 5, loc: guest.getByRole('button', { name: 'เข้าสู่ระบบด้วย Passkey' }) },
  ] });
  await guest.locator('#email').fill('user@sru.local');
  await guest.locator('#password').fill('password');
  await click(guest.getByRole('button', { name: 'เข้าสู่ระบบ', exact: true }));
  await guest.getByText('เฉพาะเจ้าหน้าที่และผู้ดูแลระบบเท่านั้นที่สามารถ').first().waitFor();
  await shot(guest, 'a-1', { caption: 'ข้อความเมื่อบัญชีไม่มีสิทธิ์เข้าสู่ระบบ', clip: guest.locator('form').first() });

  await go(guest, '/');
  await shot(guest, '3-0', { caption: 'หน้าแรกก่อนเลือกห้องเรียน' });

  const d = desk('COM1', 5);
  await go(guest, `/?room=${d.roomId}`);
  await shot(guest, '3-1', { caption: 'แผนผังห้องแบบ 2 มิติ', marks: [
    { n: 1, loc: guest.getByRole('link', { name: 'คอมพิวเตอร์ 1', exact: true }) },
    { n: 2, loc: guest.getByText(/^\s*พร้อมใช้ \d+\s*$/).first().locator('..') },
    { n: 3, loc: guest.getByRole('group', { name: 'รูปแบบการแสดงผล' }) },
    { n: 4, loc: guest.locator(`a[href*="${d.token}"]`) },
  ] });
  await click(guest.getByRole('button', { name: 'จำลอง 3D' }));
  await guest.locator('[data-scene-fallback]').waitFor({ state: 'hidden', timeout: 60000 });
  await guest.waitForTimeout(2500);
  await shot(guest, '3-2', { caption: 'แผนผังห้องแบบจำลอง 3 มิติ', marks: [
    { n: 1, loc: guest.getByRole('button', { name: 'จำลอง 3D' }) },
    { n: 2, loc: guest.locator('room-scene-3d') },
  ] });

  // แจ้งซ่อมจากโทรศัพท์มือถือ (สแกน QR ประจำโต๊ะ)
  const m = await as(null, { mobile: true });
  await go(m, `/d/${d.token}`);
  await shot(m, '3-3', { caption: 'หน้าสถานะโต๊ะเมื่อสแกน QR ด้วยโทรศัพท์', fullPage: true, marks: [
    { n: 1, loc: m.getByRole('button', { name: 'แจ้งเสีย / แจ้งซ่อม' }) },
  ] });
  await click(m.getByRole('button', { name: 'แจ้งเสีย / แจ้งซ่อม' }));
  const form = m.locator('select').first();
  await form.selectOption(d.monitorId);
  await m.locator('textarea').fill('จอภาพไม่ติด ไฟสถานะกะพริบ');
  await m.getByPlaceholder('ชื่อ-นามสกุล').fill('นักศึกษา ทดสอบ');
  await m.getByPlaceholder('เบอร์โทร / ไลน์').fill('08x-xxx-xxxx');
  const send = m.getByRole('button', { name: 'ส่งใบแจ้งซ่อม' });
  await shot(m, '3-4', { caption: 'แบบฟอร์มแจ้งเสีย / แจ้งซ่อม', fullPage: true, marks: [
    { n: 1, loc: form }, { n: 2, loc: m.locator('textarea') }, { n: 3, loc: m.getByPlaceholder('ชื่อ-นามสกุล') },
    { n: 4, loc: m.getByPlaceholder('เบอร์โทร / ไลน์') }, { n: 5, loc: send },
  ] });
  await click(send);
  await m.getByText('แจ้งเสียสำเร็จ').waitFor();
  await shot(m, '3-5', { caption: 'ผลการแจ้งซ่อมพร้อมหมายเลขใบงาน', fullPage: true, marks: [
    { n: 1, loc: m.getByText('แจ้งเสียสำเร็จ') },
  ] });

  // แจ้งซ้ำครุภัณฑ์เดิม
  await click(m.getByRole('button', { name: 'แจ้งเสีย / แจ้งซ่อม' }));
  await m.locator('select').first().selectOption(d.monitorId);
  await m.locator('textarea').fill('จอภาพไม่ติด');
  await click(m.getByRole('button', { name: 'ส่งใบแจ้งซ่อม' }));
  await m.getByText('มีใบงานซ่อมที่ยังเปิดอยู่').waitFor();
  await shot(m, 'a-2', { caption: 'ข้อความเมื่อแจ้งซ่อมครุภัณฑ์ที่มีใบงานเปิดอยู่แล้ว', fullPage: true, marks: [
    { n: 1, loc: m.getByText('มีใบงานซ่อมที่ยังเปิดอยู่') },
  ] });
}
