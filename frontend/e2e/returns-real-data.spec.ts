import { expect, test, type Locator, type Page } from '@playwright/test'
import { E2E_OWNER_EMAIL, seedSampleDocuments } from './support/credentials'
import { watchConsole } from './support/session'
import { chooseSubmitReviewer } from './support/submitReviewer'

// Real UI runs for the three return paths. Documents are created, coded,
// uploaded, and submitted through the running Laravel API; the reviewer and
// owner then act in the browser, so every decision and comment is real.

const SAMPLE_PASSWORD = 'LocalDemo!2026'
const DIVISION_HEAD = 'reviewer.two@example.test' // Draft submits go to the free second Reviewer; the primary Reviewer stays reserved by the seeded returned sample (D-082).
const KMT = 'kmt@example.test'
const MCC = 'mcc@example.test'

async function signInAs(page: Page, email: string, password = SAMPLE_PASSWORD) {
  await page.goto('/')
  const signOut = page.getByRole('button', { name: 'Sign out' })
  const emailField = page.getByLabel('Username or email')
  await expect.poll(async () => (await signOut.isVisible()) || (await emailField.isVisible())).toBe(true)
  if (await signOut.isVisible()) {
    await signOut.click()
    await expect(emailField).toBeVisible()
  }
  await emailField.fill(email)
  await page.getByLabel('Password', { exact: true }).fill(password)
  await page.getByRole('button', { name: 'Sign in' }).click()
  await expect(page.getByRole('heading', { level: 1, name: 'Overview' })).toBeVisible()
}

async function openRegistry(page: Page) {
  await page.getByRole('button', { name: 'Document registry', exact: true }).click()
  await expect(page.getByRole('heading', { level: 1, name: 'Document registry' })).toBeVisible()
  await expect(page.getByRole('table', { name: /Document control register/ })).toBeVisible()
}

function documentRow(page: Page, title: string) {
  return page.getByRole('table', { name: /Document control register/ }).getByRole('row').filter({ hasText: title }).first()
}

async function openDetails(page: Page, title: string) {
  const row = documentRow(page, title)
  await expect(row).toBeVisible()
  const toggle = row.locator('button[aria-controls^="document-detail-"]')
  const detailId = await toggle.getAttribute('aria-controls')
  if ((await toggle.getAttribute('aria-expanded')) !== 'true') {
    await toggle.focus()
    await page.keyboard.press('Enter')
  }
  const detail = page.locator(`#${detailId}`)
  await expect(detail).toBeVisible()

  return detail
}

function decisionForm(detail: Locator, decision: string) {
  return detail.locator('form').filter({ has: detail.page().getByRole('button', { name: decision, exact: true }) }).first()
}

async function submitForReview(detail: Locator) {
  await chooseSubmitReviewer(detail)
  await detail.getByRole('button', { name: 'Submit for Division: Review', exact: true }).click()
}

/** Rebuilds the fictional samples, then submits the seeded draft at step 1. */
async function submitSampleDraft(page: Page) {
  seedSampleDocuments()
  // The seeded sample Process Owner owns the draft, so it submits at step 1.
  await signInAs(page, E2E_OWNER_EMAIL)
  await openRegistry(page)
  const detail = await openDetails(page, 'Sample — Draft procedure')
  await submitForReview(detail)
  await expect(page.getByRole('status')).toContainText('for Division: Review')
}

/** A reviewer returns with a written comment; the owner then sees and resubmits. */
async function reviewReturn(page: Page, title: string, reviewer: string, decision: string, comment: string) {
  await signInAs(page, reviewer)
  await openRegistry(page)
  const detail = await openDetails(page, title)
  const form = decisionForm(detail, decision)
  await expect(form).toBeVisible()

  // The empty reason is refused on the field, before any request is sent.
  await form.locator('textarea[name="comment"]').fill('')
  await form.getByRole('button', { name: decision, exact: true }).click()
  await expect(form.locator('.field-error')).toContainText('A reason is required')
  await expect(page.getByRole('status')).toHaveCount(0)

  await form.locator('textarea[name="comment"]').fill(comment)
  await form.getByRole('button', { name: decision, exact: true }).click()
  await expect(page.getByRole('status')).toContainText(`Recorded ${decision}`)
}

async function ownerResubmits(page: Page, title: string, comment: string) {
  await signInAs(page, E2E_OWNER_EMAIL)
  await openRegistry(page)
  const detail = await openDetails(page, title)

  const history = detail.locator('.return-history')
  await expect(history).toBeVisible()
  await expect(history).toContainText(comment)

  await submitForReview(detail)
  await expect(page.getByRole('status')).toContainText('for Division: Review')

  return detail
}

/** No role above Division can decide a version that has not passed Division review. */
async function expectNotPastDivision(page: Page, title: string) {
  for (const reviewer of [KMT, MCC]) {
    await signInAs(page, reviewer)
    await page.getByRole('button', { name: 'Approval workflow', exact: true }).click()
    await expect(page.getByRole('heading', { level: 1, name: 'Approval workflow' })).toBeVisible()
    const region = page.getByRole('region', { name: /Approval workflow/ })
    if (await region.count()) {
      await expect(region.locator('tbody tr').filter({ hasText: title })).toHaveCount(0)
    }
  }
  // The owner's own copy sits at step 2, not at a later step.
  await signInAs(page, E2E_OWNER_EMAIL)
  await openRegistry(page)
  const detail = await openDetails(page, title)
  const progress = detail.getByRole('region', { name: /Approval workflow progress/ }).first()
  await expect(progress.locator('li[aria-current="step"]')).toContainText('Division: Review')
}

test.describe.configure({ mode: 'serial' })

test.beforeAll(() => {
  seedSampleDocuments()
})

test('Division return: the reason is required, the owner sees it, and the file restarts at step 2', async ({ page }) => {
  test.setTimeout(360_000)
  const problems = watchConsole(page, { ignoreStatuses: [422] })
  const title = 'Sample — Draft procedure'
  const comment = 'Fictional Division return: the scope section is incomplete.'

  await submitSampleDraft(page)
  await reviewReturn(page, title, DIVISION_HEAD, 'Return to Owner', comment)
  await ownerResubmits(page, title, comment)
  await expectNotPastDivision(page, title)
  expect(problems).toEqual([])
})

test('KMT format-review return: corrections restart at Division, not at KMT', async ({ page }) => {
  test.setTimeout(360_000)
  const problems = watchConsole(page, { ignoreStatuses: [422] })
  const title = 'Sample — Draft procedure'
  const comment = 'Fictional KMT return: the header must use the assigned code.'

  await submitSampleDraft(page)
  await signInAs(page, DIVISION_HEAD)
  await openRegistry(page)
  let detail = await openDetails(page, title)
  await decisionForm(detail, 'Forward to KMT').getByRole('button', { name: 'Forward to KMT', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('Recorded Forward to KMT')

  await reviewReturn(page, title, KMT, 'Corrections needed', comment)
  await ownerResubmits(page, title, comment)
  await expectNotPastDivision(page, title)

  // The same KMT reviewer no longer has a decision until Division reviews again.
  await signInAs(page, KMT)
  await page.getByRole('button', { name: 'Approval workflow', exact: true }).click()
  await expect(page.getByRole('heading', { level: 1, name: 'Approval workflow' })).toBeVisible()
  await expect(page.getByRole('region', { name: /Approval workflow/ }).locator('tbody tr').filter({ hasText: title })).toHaveCount(0)
  expect(problems).toEqual([])
})

test('MCC return and reject: the owner sees every comment and each correction starts at step 2', async ({ page }) => {
  test.setTimeout(420_000)
  const problems = watchConsole(page, { ignoreStatuses: [422] })
  const title = 'Sample — Draft procedure'
  const returnComment = 'Fictional MCC return: the approval block needs the MCC date.'
  const rejectComment = 'Fictional MCC rejection: the cited reference is out of date.'

  await submitSampleDraft(page)

  // Reach MCC, return once, and let the owner correct it.
  await signInAs(page, DIVISION_HEAD)
  await openRegistry(page)
  let detail = await openDetails(page, title)
  await decisionForm(detail, 'Forward to KMT').getByRole('button', { name: 'Forward to KMT', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('Recorded Forward to KMT')
  await signInAs(page, KMT)
  await openRegistry(page)
  detail = await openDetails(page, title)
  await decisionForm(detail, 'Accepted').locator('textarea[name="comment"]').fill('Fictional browser test: format review complete.')
  await decisionForm(detail, 'Accepted').getByRole('button', { name: 'Accepted', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('Recorded Accepted')

  await reviewReturn(page, title, MCC, 'Returned', returnComment)
  await ownerResubmits(page, title, returnComment)
  await expectNotPastDivision(page, title)

  // Second pass reaches MCC again and rejects.
  await signInAs(page, DIVISION_HEAD)
  await openRegistry(page)
  detail = await openDetails(page, title)
  await decisionForm(detail, 'Forward to KMT').getByRole('button', { name: 'Forward to KMT', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('Recorded Forward to KMT')
  await signInAs(page, KMT)
  await openRegistry(page)
  detail = await openDetails(page, title)
  await decisionForm(detail, 'Accepted').locator('textarea[name="comment"]').fill('Fictional browser test: format review complete.')
  await decisionForm(detail, 'Accepted').getByRole('button', { name: 'Accepted', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('Recorded Accepted')

  await reviewReturn(page, title, MCC, 'Rejected', rejectComment)

  // The owner sees both MCC comments, oldest kept, and can correct again.
  await signInAs(page, E2E_OWNER_EMAIL)
  await openRegistry(page)
  detail = await openDetails(page, title)
  const history = detail.locator('.return-history')
  await expect(history).toBeVisible()
  await expect(history).toContainText(returnComment)
  await expect(history).toContainText(rejectComment)
  await expect(history.locator('li')).toHaveCount(2)

  await submitForReview(detail)
  await expect(page.getByRole('status')).toContainText('for Division: Review')
  await expectNotPastDivision(page, title)
  expect(problems).toEqual([])
})
