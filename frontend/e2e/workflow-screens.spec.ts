import { expect, test, type Page } from '@playwright/test'
import { E2E_OWNER_EMAIL, localCredentials, seedSampleDocuments } from './support/credentials'
import { watchConsole } from './support/session'
import { chooseSubmitReviewer } from './support/submitReviewer'

// Real-data coverage for the review screen. Samples come from
// Database\Seeders\LocalPhase8DemoSeeder; nothing here is mocked.

const SAMPLE_PASSWORD = 'LocalDemo!2026'
const KMT = 'kmt@example.test'
const MCC = 'mcc@example.test'
const DIVISION_HEAD = 'reviewer.two@example.test' // Draft submits go to the free second Reviewer; the primary Reviewer stays reserved by the seeded returned sample (D-082).
const STAFF = 'staff.recipient@example.test'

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

async function openScreen(page: Page, name: string) {
  await page.getByRole('button', { name, exact: true }).click()
  await expect(page.getByRole('heading', { level: 1, name })).toBeVisible()
}

function reviewRegion(page: Page) {
  return page.getByRole('region', { name: /Approval workflow/ })
}

function reviewRow(page: Page, title: string) {
  return reviewRegion(page).locator('tbody tr').filter({ hasText: title })
}

async function openReviewDetails(page: Page, title: string) {
  const row = reviewRow(page, title).first()
  await expect(row).toBeVisible()
  const toggle = row.locator('button[aria-controls^="document-detail-"]')
  const detailId = await toggle.getAttribute('aria-controls')
  if ((await toggle.getAttribute('aria-expanded')) !== 'true') {
    // Keyboard activation: a pointer click can be intercepted by the sticky top bar.
    await toggle.focus()
    await page.keyboard.press('Enter')
  }
  const detail = page.locator(`#${detailId}`)
  await expect(detail).toBeVisible()

  return detail
}

test.describe.configure({ mode: 'serial' })

test.beforeAll(() => {
  seedSampleDocuments()
})

test('Approval workflow shows an empty state when no decision waits for the role', async ({ page }) => {
  test.setTimeout(120_000)
  const { email, password } = localCredentials()
  await signInAs(page, MCC)
  expect(email).not.toBe('')

  await openScreen(page, 'Approval workflow')
  await expect(page.getByText('No workflow decisions are waiting for your role.')).toBeVisible()
  await expect(reviewRegion(page)).toHaveCount(0)
  expect(password).toBeTruthy()
})

test('the Division Head reviews step 2 and gets the next pass after resubmission', async ({ page }) => {
  test.setTimeout(240_000)
  const problems = watchConsole(page, { ignoreStatuses: [422] })

  // The seeded sample Process Owner owns the draft, so it can submit it and put
  // revision 1.0 into step 2 of the fixed workflow.
  await signInAs(page, E2E_OWNER_EMAIL)
  await openScreen(page, 'Document registry')
  const registryRow = page.getByRole('region', { name: /Document control register/ }).locator('tbody tr').filter({ hasText: 'Sample — Draft procedure' }).first()
  const toggle = registryRow.locator('button[aria-controls^="document-detail-"]')
  const detailId = await toggle.getAttribute('aria-controls')
  if ((await toggle.getAttribute('aria-expanded')) !== 'true') {
    await toggle.focus()
    await page.keyboard.press('Enter')
  }
  const detail = page.locator(`#${detailId}`)
  await chooseSubmitReviewer(detail)
  await detail.getByRole('button', { name: 'Submit for Division: Review', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('for Division: Review')

  // The Division Head owns step 2 of the fixed chain.
  await signInAs(page, DIVISION_HEAD)
  await openScreen(page, 'Approval workflow')

  // The register's creation form is not offered on a review screen.
  await expect(page.getByRole('heading', { name: 'Register a document' })).toHaveCount(0)

  const region = reviewRegion(page)
  await expect(region).toBeVisible()
  const table = region.getByRole('table')
  await expect(table).toBeVisible()

  // Table treatment: sticky header, an end-aligned date column, and stamped status.
  const headCell = table.locator('thead th').first()
  await expect(headCell).toHaveCSS('position', 'sticky')
  await expect(table.locator('td.is-date').first()).toHaveCSS('text-align', 'end')

  const firstRow = reviewRow(page, 'Sample — Draft procedure').first()
  await expect(firstRow).toBeVisible()
  await expect(firstRow.locator('.stamp').first()).toHaveText(/Code assigned/)
  await expect(page.getByText('No workflow decisions are waiting for your role.')).toHaveCount(0)

  // The five-step progress puts the current step (2, Division Head review) first.
  let reviewDetail = await openReviewDetails(page, 'Sample — Draft procedure')
  const progress = reviewDetail.getByRole('region', { name: /Approval workflow progress/ }).first()
  await expect(progress.locator('li')).toHaveCount(5)
  await expect(progress.locator('li[aria-current="step"]')).toContainText('Division: Review')
  await expect(progress).toContainText('Owner: Creation / Revision')
  await expect(progress).toContainText('KMT: Format Review')
  await expect(progress).toContainText('MCC: Approval')
  await expect(progress).toContainText('KMT: Registration and Archiving')

  // Corrections need a written reason, then the version goes back to its owner.
  const reviewForm = reviewDetail.locator('form').filter({ has: page.getByRole('button', { name: 'Return to Owner' }) }).first()
  await reviewForm.getByRole('button', { name: 'Return to Owner', exact: true }).click()
  await expect(reviewForm.locator('.field-error')).toContainText('A reason is required')
  await reviewForm.locator('textarea[name="comment"]').fill('Fictional browser test: section 2 needs correction before approval.')
  await reviewForm.getByRole('button', { name: 'Return to Owner', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('Recorded Return to Owner')

  // The owner resubmits the corrected version.
  await signInAs(page, E2E_OWNER_EMAIL)
  await openScreen(page, 'Document registry')
  const resubmitRow = page.getByRole('region', { name: /Document control register/ }).locator('tbody tr').filter({ hasText: 'Sample — Draft procedure' }).first()
  const resubmitToggle = resubmitRow.locator('button[aria-controls^="document-detail-"]')
  const resubmitDetailId = await resubmitToggle.getAttribute('aria-controls')
  if ((await resubmitToggle.getAttribute('aria-expanded')) !== 'true') {
    await resubmitToggle.focus()
    await page.keyboard.press('Enter')
  }
  await chooseSubmitReviewer(page.locator(`#${resubmitDetailId}`))
  await page.locator(`#${resubmitDetailId}`).getByRole('button', { name: 'Submit for Division: Review', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('for Division: Review')

  // The same Division Head reviews pass 2 instead of a silent stall.
  await signInAs(page, DIVISION_HEAD)
  await openScreen(page, 'Approval workflow')
  const newRow = reviewRow(page, 'Sample — Draft procedure').first()
  await expect(newRow).toBeVisible()
  await expect(page.getByText('No workflow decisions are waiting for your role.')).toHaveCount(0)

  reviewDetail = await openReviewDetails(page, 'Sample — Draft procedure')
  const secondPass = reviewDetail.getByRole('region', { name: /Approval workflow progress/ }).first()
  await expect(secondPass).toContainText('Review pass 2')
  await expect(secondPass.locator('li[aria-current="step"]')).toContainText('Division: Review')
  await expect(reviewDetail.getByRole('button', { name: 'Forward to KMT', exact: true })).toBeVisible()

  expect(problems).toEqual([])
})

test('Distribution lists the receipt as a table and acknowledges it', async ({ page }) => {
  test.setTimeout(120_000)
  const problems = watchConsole(page)
  await signInAs(page, STAFF)
  await openScreen(page, 'Distribution')

  const table = page.getByTestId('distribution-table')
  await expect(table).toBeVisible()
  await expect(page.getByRole('region', { name: /Distributed to me/ })).toBeVisible()

  const headCell = table.locator('thead th').first()
  await expect(headCell).toHaveCSS('position', 'sticky')
  const issued = table.locator('thead th', { hasText: 'Issued' })
  await expect(issued).toHaveCSS('text-align', 'end')

  const row = table.locator('tbody tr').filter({ hasText: 'Sample — Released procedure' }).first()
  await expect(row.locator('.stamp').first()).toHaveText(/Pending/)
  await expect(row).toContainText('Rev 1.0')

  await row.getByRole('button', { name: 'Acknowledge receipt' }).click()
  await expect(page.getByRole('status')).toContainText('Receipt acknowledged for Sample — Released procedure')
  const receiptRow = table.locator('tbody tr').filter({ hasText: 'Sample — Released procedure' }).first()
  await expect(receiptRow.locator('.stamp').first()).toHaveText(/Acknowledged/)
  await expect(receiptRow.getByRole('button', { name: 'Acknowledge receipt' })).toHaveCount(0)

  expect(problems).toEqual([])
})

test('Distribution shows an empty state for an account with nothing issued to it', async ({ page }) => {
  test.setTimeout(120_000)
  await signInAs(page, KMT)
  await openScreen(page, 'Distribution')

  await expect(page.getByTestId('distribution-empty')).toHaveText('No document versions have been distributed to you.')
  await expect(page.getByTestId('distribution-table')).toHaveCount(0)
})
