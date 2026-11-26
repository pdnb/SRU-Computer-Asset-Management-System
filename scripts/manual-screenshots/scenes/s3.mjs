// การตรวจเช็คห้อง: เริ่มรอบ ตรวจโต๊ะ ตรวจสิ่งอำนวยความสะดวก และปิดรอบ
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { as, go, shot, click } from '../lib.mjs';
import { desk } from './db.mjs';

export default async function () {
  const room = desk('COM4', 1);
  const p = await as('staff');

  await go(p, `/?room=${room.roomId}`);
  const start = p.getByRole('link', { name: 'เริ่มตรวจห้อง' });
  await shot(p, '5-1', { caption: 'ปุ่มเริ่มตรวจห้องบนแผนผังห้อง', marks: [{ n: 1, loc: start }] });
  await click(start);
  await p.waitForURL(/\/inspect\/sessions\/\d+$/);
  const sessionUrl = p.url();
  const sessionId = sessionUrl.split('/').pop();
  const firstDesk = p.getByRole('link', { name: /โต๊ะผู้สอน/ });
  await shot(p, '5-2', { caption: 'หน้ารอบการตรวจและรายการโต๊ะ', marks: [
    { n: 1, loc: p.getByText(/^\s*0\/\d+ โต๊ะ\s*$/).first() },
    { n: 2, loc: firstDesk },
  ] });
  await click(firstDesk);

  const save = p.getByRole('button', { name: /บันทึก & / });
  const slot = (name) => p.locator('fieldset').filter({ hasText: `ผลการตรวจ ${name}` });
  const choose = async (name, outcome) => {
    await slot(name).getByText(outcome, { exact: true }).click();
    await p.waitForTimeout(600);
  };
  await shot(p, '5-3', { caption: 'หน้าบันทึกผลตรวจโต๊ะ', fullPage: true, marks: [
    { n: 1, loc: slot('เคส') }, { n: 2, loc: slot('จอ') },
    { n: 3, loc: p.locator('#desk-notes') }, { n: 4, loc: save },
  ] });
  await click(save);
  await p.getByRole('heading', { name: 'โต๊ะ 1', exact: true }).waitFor();

  await choose('จอ', 'ชำรุด');
  await p.locator('#note-monitor').fill('หน้าจอมีรอยแตกที่มุมขวาล่าง');
  await shot(p, '5-4', { caption: 'การบันทึกผลครุภัณฑ์ชำรุด', fullPage: true, marks: [
    { n: 1, loc: slot('จอ') }, { n: 2, loc: p.locator('#note-monitor') }, { n: 3, loc: save },
  ] });
  await click(save);
  await p.getByRole('heading', { name: 'โต๊ะ 2', exact: true }).waitFor();

  await choose('เคส', 'หาย');
  await click(save);
  await p.getByRole('alert').waitFor();
  await shot(p, 'a-3', { caption: 'ข้อความเมื่อเลือกผล "หาย" แต่ไม่ระบุหมายเหตุ', marks: [{ n: 1, loc: p.getByRole('alert') }] });
  await p.locator('#note-case').fill('ไม่พบเคสที่โต๊ะ สอบถามผู้ดูแลห้องแล้วยังไม่ทราบตำแหน่ง');
  await shot(p, '5-5', { caption: 'การบันทึกผลครุภัณฑ์หายพร้อมหมายเหตุ', fullPage: true, marks: [
    { n: 1, loc: slot('เคส') }, { n: 2, loc: p.locator('#note-case') }, { n: 3, loc: save },
  ] });
  await click(save);
  await p.getByRole('heading', { name: 'โต๊ะ 3', exact: true }).waitFor();

  await go(p, sessionUrl);
  await shot(p, '5-6', { caption: 'ความคืบหน้ารอบการตรวจและโต๊ะที่พบปัญหา', marks: [
    { n: 1, loc: p.getByText(/^\s*3\/\d+ โต๊ะ\s*$/).first() },
    { n: 2, loc: p.getByRole('link', { name: /โต๊ะ 1(?!\d).*พบปัญหา/ }) },
  ] });

  execFileSync('php', [fileURLToPath(new URL('../check-remaining-desks.php', import.meta.url)), sessionId], {
    stdio: 'inherit', env: { ...process.env, DB_DATABASE: 'sru_asset_tracking_manual' },
  });

  await go(p, sessionUrl);
  const toFacilities = p.getByRole('link', { name: /สิ่งอำนวยความสะดวก/ }).first();
  await toFacilities.scrollIntoViewIfNeeded();
  await shot(p, '5-7', { caption: 'ส่วนตรวจสิ่งอำนวยความสะดวกเมื่อตรวจโต๊ะครบ', fullPage: true, clip: [
    p.getByRole('heading', { name: 'สิ่งอำนวยความสะดวก' }).locator('..'), toFacilities,
    p.getByRole('button', { name: 'ปิดรอบการตรวจ' }), p.getByRole('link', { name: 'กลับแผนผังห้อง' }),
  ], marks: [{ n: 1, loc: toFacilities }] });
  await click(toFacilities);

  const projector = p.locator('fieldset').filter({ hasText: 'ผลการตรวจ เครื่องโปรเจคเตอร์' });
  await projector.getByText('ชำรุด', { exact: true }).click();
  await p.waitForTimeout(600);
  await p.locator('#note-projector').fill('ภาพไม่ชัด สีเพี้ยน');
  const saveFacilities = p.getByRole('button', { name: 'บันทึกสิ่งอำนวยความสะดวก' });
  await shot(p, '5-8', { caption: 'หน้าตรวจสิ่งอำนวยความสะดวก', fullPage: true, marks: [
    { n: 1, loc: projector }, { n: 2, loc: p.locator('#note-projector') }, { n: 3, loc: saveFacilities },
  ] });
  await click(saveFacilities);
  await p.waitForURL(sessionUrl);

  const complete = p.getByRole('button', { name: 'ปิดรอบการตรวจ' });
  await complete.scrollIntoViewIfNeeded();
  await shot(p, '5-9', { caption: 'ปุ่มปิดรอบการตรวจ', fullPage: true, clip: [
    p.getByRole('heading', { name: 'สิ่งอำนวยความสะดวก' }).locator('..'), complete, p.getByRole('link', { name: 'กลับแผนผังห้อง' }),
  ], marks: [{ n: 1, loc: complete }] });
  await click(complete);
  await p.getByText('ปิดรอบการตรวจเรียบร้อยแล้ว').waitFor();
  await shot(p, '5-10', { caption: 'ผลเมื่อปิดรอบการตรวจแล้ว', marks: [{ n: 1, loc: p.getByText('ปิดรอบการตรวจเรียบร้อยแล้ว') }] });
}
