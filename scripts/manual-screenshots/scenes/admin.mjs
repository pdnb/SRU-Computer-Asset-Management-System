// ตัวช่วยสำหรับหน้าจอ Filament
export const fld = (page, label) => page.locator('.fi-fo-field').filter({ has: page.locator('label', { hasText: label }) }).first();
export const byId = (page, id) => page.locator(`[id="${id}"]`);
export const btn = (page, name) => page.getByRole('button', { name, exact: true }).first();
export const link = (page, name) => page.getByRole('link', { name, exact: true }).first();
export const act = (page, name) => page.locator('a, button').filter({ hasText: new RegExp(`^\\s*${name}\\s*$`) }).first();
export const modal = (page) => page.locator('.fi-modal-window:visible').last();
export async function openModal(page, trigger) {
  await trigger.click();
  await modal(page).waitFor();
  await page.waitForTimeout(900);
}
export async function dismissToasts(page) {
  await page.evaluate(() => document.querySelectorAll('.fi-no-notification').forEach((n) => n.remove()));
}
export async function toast(page, text) {
  await page.locator('.fi-no-notification').filter({ hasText: text }).first().waitFor();
  await page.waitForTimeout(600);
  return page.locator('.fi-no-notification').filter({ hasText: text }).first();
}
