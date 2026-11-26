// สำรวจหน้าจอ: node explore.mjs <user|-> <outDir> <path> [path...]
import './setup.mjs';
import { launch, close, as, go, explore } from './lib.mjs';
const [user, out, ...paths] = process.argv.slice(2);
await launch();
const page = await as(user === '-' ? null : user);
page.setDefaultTimeout(60000);
let i = 0;
for (const p of paths) {
  await go(page, p);
  await explore(page, p);
  await page.screenshot({ path: `${out}/${user}-${i++}.png`, fullPage: true, scale: 'css' });
}
await close();
