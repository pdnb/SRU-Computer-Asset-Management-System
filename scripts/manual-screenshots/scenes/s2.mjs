// เจ้าหน้าที่เทคนิค: รับงานซ่อมจนปิดงาน สร้างใบงาน ย้ายครุภัณฑ์ และ Passkey
import { as, go, shot, click } from '../lib.mjs';
import { desk } from './db.mjs';

export default async function () {
  const d = desk('COM1', 5);
  const p = await as('staff');
  const btn = (name) => p.getByRole('button', { name, exact: true });

  await go(p, `/?room=${d.roomId}`);
  await shot(p, '4-1', { caption: 'แผนผังห้องเมื่อเจ้าหน้าที่เข้าสู่ระบบแล้ว', marks: [
    { n: 1, loc: p.locator(`a[href*="${d.token}"]`) },
    { n: 2, loc: p.getByRole('link', { name: 'เริ่มตรวจห้อง' }) },
    { n: 3, loc: p.getByRole('button', { name: 'ออกจากระบบ' }) },
  ] });

  await go(p, `/d/${d.token}`);
  await shot(p, '4-2', { caption: 'หน้าสถานะโต๊ะสำหรับเจ้าหน้าที่', marks: [
    { n: 1, loc: p.getByRole('link', { name: 'ดูรายละเอียด' }).nth(1) },
  ] });

  await go(p, `/a/${d.monitorToken}`);
  await shot(p, '4-3', { caption: 'หน้าข้อมูลครุภัณฑ์และใบงานซ่อมที่เปิดอยู่', fullPage: true, marks: [
    { n: 1, loc: p.getByText('ตำแหน่งปัจจุบัน:').locator('..') },
    { n: 2, loc: btn('เริ่มซ่อม') },
    { n: 3, loc: btn('ปิดงานซ่อม') },
  ] });
  await click(btn('เริ่มซ่อม'));
  await p.getByText('เปลี่ยนสถานะเป็น "กำลังซ่อม" แล้ว').waitFor();
  await shot(p, '4-4', { caption: 'ใบงานเปลี่ยนเป็นสถานะกำลังซ่อม', marks: [
    { n: 1, loc: p.getByText('เปลี่ยนสถานะเป็น "กำลังซ่อม" แล้ว') },
  ] });

  await click(btn('ปิดงานซ่อม'));
  const actions = p.getByPlaceholder('อธิบายสิ่งที่แก้ไข…');
  await actions.fill('เปลี่ยนสายไฟจอภาพและทดสอบการแสดงผล');
  await p.getByPlaceholder('เช่น HDD 1TB, RAM 8GB').fill('สายไฟ AC 1 เส้น');
  await p.getByPlaceholder('0.00').fill('80');
  const formBox = p.locator('section').filter({ has: actions });
  await shot(p, '4-5', { caption: 'แบบบันทึกปิดงานซ่อม', clip: formBox, marks: [
    { n: 1, loc: actions }, { n: 2, loc: p.getByPlaceholder('เช่น HDD 1TB, RAM 8GB') }, { n: 3, loc: p.getByPlaceholder('0.00') },
    { n: 4, loc: formBox.locator('select').first() }, { n: 5, loc: p.getByRole('button', { name: 'บันทึกปิดงาน' }) },
  ] });
  await click(p.getByRole('button', { name: 'บันทึกปิดงาน' }));
  await p.getByText('ปิดงานซ่อมเรียบร้อยแล้ว').waitFor();
  await shot(p, '4-6', { caption: 'ผลการปิดงานและประวัติการซ่อม', fullPage: true, marks: [
    { n: 1, loc: p.getByText('ปิดงานซ่อมเรียบร้อยแล้ว') },
    { n: 2, loc: p.locator('section').filter({ hasText: 'ประวัติการซ่อม' }).last() },
  ] });

  // สร้างใบงานซ่อมจากหน้าครุภัณฑ์
  const e = desk('COM1', 11);
  await go(p, `/a/${e.caseToken}`);
  await shot(p, '4-7', { caption: 'ปุ่มดำเนินการในหน้าครุภัณฑ์', marks: [
    { n: 1, loc: p.getByText('เปลี่ยนสถานะ', { exact: true }).locator('..') },
    { n: 2, loc: p.getByRole('button', { name: /สร้างใบงานซ่อม/ }) },
    { n: 3, loc: p.getByRole('button', { name: /ย้ายตำแหน่ง/ }) },
  ] });
  await click(p.getByRole('button', { name: /สร้างใบงานซ่อม/ }));
  const symptom = p.getByPlaceholder('ระบุอาการเสียให้ชัดเจน…');
  await symptom.fill('พัดลมในเครื่องเสียงดังผิดปกติ');
  await shot(p, '4-8', { caption: 'แบบฟอร์มสร้างใบงานซ่อม', marks: [
    { n: 1, loc: symptom }, { n: 2, loc: btn('บันทึกใบงาน') },
  ] });
  await click(btn('บันทึกใบงาน'));
  await p.getByText(/สร้างใบงานซ่อม RT-.*เรียบร้อยแล้ว/).waitFor();

  // ย้ายตำแหน่ง: ถอดจอโต๊ะ 12 เข้าคลัง
  const f = desk('COM1', 12);
  await go(p, `/a/${f.monitorToken}`);
  await click(p.getByRole('button', { name: /ย้ายตำแหน่ง/ }));
  const room = p.locator('select').first();
  await room.selectOption('storage');
  await p.waitForTimeout(800);
  const reason = p.getByPlaceholder('ระบุเหตุผล…');
  await reason.fill('ถอดเก็บเข้าคลังเพื่อใช้ทดแทนห้องอื่น');
  await shot(p, '4-9', { caption: 'แบบฟอร์มย้ายตำแหน่งครุภัณฑ์', fullPage: true, marks: [
    { n: 1, loc: room }, { n: 2, loc: reason }, { n: 3, loc: btn('ยืนยันย้าย') },
  ] });
  await click(btn('ยืนยันย้าย'));
  await p.getByText('ย้ายไปยัง คลัง เรียบร้อยแล้ว').waitFor();
  await shot(p, '4-10', { caption: 'ผลการย้ายและประวัติการย้ายตำแหน่ง', fullPage: true, marks: [
    { n: 1, loc: p.getByText('ย้ายไปยัง คลัง เรียบร้อยแล้ว') },
    { n: 2, loc: p.locator('section').filter({ hasText: 'ประวัติการย้ายตำแหน่ง' }).last() },
  ] });

  await go(p, '/account/passkeys');
  await shot(p, '1-4', { caption: 'หน้าจัดการ Passkey', marks: [
    { n: 1, loc: p.getByRole('link', { name: 'Passkey', exact: true }) },
    { n: 2, loc: p.locator('#name') }, { n: 3, loc: p.getByRole('button', { name: 'เพิ่ม Passkey' }) },
  ] });
}
