import { expect, type Locator } from '@playwright/test'

/**
 * The draft submit form offers a "Submit to:" reviewer select. Choose the
 * first available reviewer so the submit reaches the workflow; the backend
 * refuses a submit without one unless the committee may submit directly to
 * MCC.
 */
export async function chooseSubmitReviewer(detail: Locator) {
  const select = detail.locator('select[name="reviewer_id"]')
  await expect(select).toHaveCount(1)
  const option = select.locator('option').nth(1)
  await option.waitFor({ state: 'attached', timeout: 5000 })
  const label = (await option.textContent()) ?? ''
  await select.selectOption({ label })
}
