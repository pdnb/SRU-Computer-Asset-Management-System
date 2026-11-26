// แผนภาพขั้นตอนการทำงาน (2-1) และโลโก้ปกชั่วคราว (ไอคอนของระบบ)
import { chromium } from 'playwright';
import { fileURLToPath } from 'node:url';

const OUT = new URL('../../docs/manuals/images/', import.meta.url);
const box = (n, title, who, cls = '') => `<div class="box ${cls}"><span class="n">${n}</span><b>${title}</b><small>${who}</small></div>`;
const arrow = '<div class="arr">→</div>';

const flow = `<div class="wrap">
<h3>ก. การแจ้งซ่อมและซ่อมครุภัณฑ์</h3>
<div class="row">${box(1, 'พบปัญหาและแจ้งซ่อม', 'ผู้ใช้ทั่วไป / เจ้าหน้าที่')}${arrow}${box(2, 'แจ้งเสียแล้ว', 'ครุภัณฑ์เป็น “ชำรุด”', 'warn')}${arrow}${box(3, 'กำลังซ่อม', 'เจ้าหน้าที่ / ผู้ดูแลระบบ', 'warn')}${arrow}${box(4, 'ปิดงานแล้ว', 'บันทึกประวัติการซ่อม', 'end')}</div>
<h3>ข. การตรวจเช็คห้อง</h3>
<div class="row">${box(1, 'เริ่มตรวจห้อง', 'เจ้าหน้าที่')}${arrow}${box(2, 'ตรวจทีละโต๊ะ', 'ปกติ / ชำรุด / หาย')}${arrow}${box(3, 'ตรวจสิ่งอำนวยความสะดวก', 'อุปกรณ์และความสะอาด')}${arrow}${box(4, 'ปิดรอบการตรวจ', 'ดูประวัติและรายการติดตาม', 'end')}</div>
<div class="legend">
<div><b>ชำรุด</b> — ระบบสร้างใบงานซ่อมให้อัตโนมัติ (หากยังไม่มีใบงานที่เปิดอยู่) แล้วดำเนินการต่อตามผัง ก.</div>
<div><b>หาย</b> หรือ <b>สิ่งอำนวยความสะดวกมีปัญหา</b> — เข้ารายการ “ติดตามการตรวจ” ให้ผู้ดูแลระบบบันทึกการจัดการ</div>
</div></div>`;

const css = `body{margin:0;font-family:'TH Sarabun New','Sarabun',sans-serif;background:#fff;color:#1f2937}
.wrap{padding:16px 28px 24px;width:1100px}
h3{font-size:28px;margin:12px 0 22px}
.row{display:flex;align-items:stretch;margin-bottom:18px}
.box{flex:0 0 220px;border:2px solid #1677ff;border-radius:10px;padding:12px 10px 10px;background:#eef5ff;position:relative;text-align:center}
.box.warn{background:#fff7e6;border-color:#d97706}.box.end{background:#e8f7ee;border-color:#16a34a}
.box b{display:block;font-size:25px;line-height:1.15}.box small{font-size:21px;color:#4b5563;line-height:1.1;display:block}
.n{position:absolute;top:-13px;left:-13px;width:28px;height:28px;border-radius:50%;background:#1677ff;color:#fff;font:700 17px/28px Arial}
.warn .n{background:#d97706}.end .n{background:#16a34a}
.arr{flex:1;display:flex;align-items:center;justify-content:center;font-size:34px;color:#1677ff}
.legend{margin-top:6px;border-top:2px dashed #9ca3af;padding-top:12px;font-size:23px;line-height:1.35}`;

const logo = `<div class="wrap" style="width:240px;height:240px;padding:0;border-radius:52px;background:#155dfc;display:flex;align-items:center;justify-content:center">
<svg width="150" height="150" fill="none" stroke="#fff" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></div>`;

const browser = await chromium.launch({ channel: 'chrome' });
const page = await browser.newPage({ deviceScaleFactor: 2, viewport: { width: 1180, height: 600 } });
for (const [name, body] of [['2-1', flow], ['cover-logo', logo]]) {
  await page.setContent(`<!doctype html><html><head><meta charset="utf-8"><style>${css}</style></head><body>${body}</body></html>`);
  await page.evaluate(() => document.fonts.ready);
  await page.locator('.wrap').screenshot({ path: fileURLToPath(new URL(`${name}.png`, OUT)), omitBackground: true });
}
await browser.close();
console.log('ok');
