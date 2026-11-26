import { configure } from './lib.mjs';

const BASE = process.env.BASE_URL || 'http://localhost:8123';

configure({
  base: BASE,
  out: new URL('../../docs/manuals/images', import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1'),
  viewport: { width: 1440, height: 860 },
  hideCss: '.phpdebugbar,#herd-ai-host,#__laravel-boost,.fi-no-database{display:none!important}',
  hideText: [],
  login: async (page, user) => {
    await page.goto(`${BASE}/login`);
    await page.locator('#email').fill(`${user}@sru.local`);
    await page.locator('#password').fill('password'); // seeder password (demo database only)
    await page.getByRole('button', { name: 'เข้าสู่ระบบ', exact: true }).click();
    await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 60000 });
  },
});
