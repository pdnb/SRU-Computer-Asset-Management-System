// ภาพตัวอย่างสติกเกอร์ QR (ภาพที่ 6-18): เปิด PDF ในตัวอ่านของ Chrome แล้วจับภาพเต็มจอ
import './setup.mjs';
import path from 'node:path';
import fs from 'node:fs';
import { execFileSync } from 'node:child_process';
import { launch, close, as, config, caption } from './lib.mjs';
import { desk } from './scenes/db.mjs';

await launch();
const page = await as('admin');
await page.goto(`${config.base}/print/desk/${desk('COM1', 1).id}#toolbar=0&navpanes=0&zoom=200`);
await page.waitForTimeout(5000);
await page.screenshot({ path: 'pages/sticker-viewer.png' });
// สติกเกอร์อยู่มุมซ้ายบนของกระดาษ (พิกเซลของภาพ 2 เท่า)
await page.screenshot({ path: path.join(config.out, '6-18.png'), clip: { x: 10, y: 10, width: 540, height: 720 } });
caption('6-18', 'ตัวอย่างสติกเกอร์ QR ประจำโต๊ะ');
// ปิดบรรทัดที่อยู่ของเครื่องจับภาพใต้ QR
const file = path.join(config.out, '6-18.png');
execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-i', file, '-vf', 'drawbox=x=80:y=1296:w=930:h=56:color=white:t=fill', 'pages/6-18.png']);
fs.copyFileSync('pages/6-18.png', file);
await close();
