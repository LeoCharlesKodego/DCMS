import { expect, test, type Page } from '@playwright/test'
import { localCredentials, seedSampleDocuments } from './support/credentials'
import { signIn, watchConsole } from './support/session'

// Real-data coverage for two access rules: the register is only offered to accounts
// with document-control scope, and the save-edit upload form follows the backend rule
// (the document Owner only, version draft or returned). The sample accounts come from
// Database\Seeders\LocalPhase8DemoSeeder.
//
// One case mocks a 403 response to reach the screen state directly; the API itself is
// not mocked anywhere else.

const SAMPLE_PASSWORD = 'LocalDemo!2026'
const STAFF = 'staff.recipient@example.test'
const KMT = 'kmt@example.test'
const OWNER = 'process.owner@example.test'
const REVIEWER = 'division.head@example.test'

const PDF = Buffer.from(
  '%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n' +
    '3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n' +
    '4 0 obj\n<< /Length 60 >>\nstream\nBT /F1 12 Tf 72 720 Td (Fictional browser test file) Tj ET\nendstream\nendobj\n' +
    '5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\ntrailer\n<< /Root 1 0 R /Size 6 >>\n%%EOF\n',
)

const upload = { name: 'fictional-replacement.pdf', mimeType: 'application/pdf', buffer: PDF }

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

test.describe.configure({ mode: 'serial' })

test.beforeAll(() => {
  seedSampleDocuments()
})

test('an account without registry scope is not offered the register', async ({ page }) => {
  test.setTimeout(120_000)
  await signInAs(page, STAFF)

  await expect(page.getByRole('button', { name: 'Document registry', exact: true })).toHaveCount(0)
  await expect(page.getByRole('button', { name: /Find a document/ })).toHaveCount(0)
  // The API agrees: a direct request from this account is refused, and 403 is the
  // approved authorization rule, not an error state.
  const response = await page.request.get('/api/documents')
  expect(response.status()).toBe(403)
})

test('reaching the register without access shows a plain state, not an error', async ({ page }) => {
  test.setTimeout(120_000)
  const { email, password } = localCredentials()
  await signIn(page)
  expect(email).not.toBe('')

  // The navigation entry is hidden, so this response is mocked to reach the screen
  // state that a scope change or stale session would produce.
  await page.route('**/api/documents', (route) =>
    route.fulfill({ status: 403, contentType: 'application/json', body: JSON.stringify({ message: 'No active role grants access to the document register.' }) }),
  )
  await page.getByRole('button', { name: 'Document registry', exact: true }).click()
  await expect(page.getByText('You don’t have access to the document registry.')).toBeVisible()
  await expect(page.getByRole('alert')).toHaveCount(0)
  await expect(page.locator('.registry-error')).toHaveCount(0)
  await page.unroute('**/api/documents')
  expect(password).toBeTruthy()
})

test('the document Owner can save an edited file and a non-owner cannot', async ({ page }) => {
  test.setTimeout(180_000)
  const problems = watchConsole(page)

  // Owner: the sample documents are owned by this Process Owner account.
  await signInAs(page, OWNER, SAMPLE_PASSWORD)
  await openRegistry(page)
  let detail = await openDetails(page, 'Sample — Returned procedure')
  const editForm = detail.locator('details.version-upload').filter({ hasText: 'Upload edited files and rerun checks' }).first()
  await expect(editForm).toBeVisible()

  await editForm.locator('summary').click()
  await editForm.locator('input[type="file"]').setInputFiles(upload)
  await editForm.getByRole('button', { name: 'Save edited files' }).click()
  await expect(page.getByRole('status')).toContainText('Edited files saved for Pending registration')
  await expect(page.getByRole('alert')).toHaveCount(0)

  // Non-owner: a KMT account can see the register but never owns the sample document.
  await signInAs(page, KMT)
  await openRegistry(page)
  detail = await openDetails(page, 'Sample — Returned procedure')
  await expect(detail.locator('details.version-upload').filter({ hasText: 'Upload edited files and rerun checks' })).toHaveCount(0)

  // The backend still refuses the same request from that account.
  const csrf = await page.request.get('/api/auth/csrf-cookie')
  expect(csrf.ok()).toBe(true)
  const xsrf = (await page.context().cookies()).find((cookie) => cookie.name === 'XSRF-TOKEN')
  expect(xsrf, 'the XSRF cookie must be set before a state-changing request').toBeTruthy()
  const registry = await (await page.request.get('/api/documents')).json()
  const returned = registry.data.find((item: { title: string }) => item.title === 'Sample — Returned procedure')
  expect(returned, 'the returned sample must be present').toBeTruthy()
  const response = await page.request.post(
    `/api/documents/${returned.id}/versions/${returned.versions[0].id}/files`,
    {
      headers: { 'X-XSRF-TOKEN': decodeURIComponent(xsrf!.value) },
      multipart: { 'files[]': upload },
    },
  )
  expect(response.status(), await response.text()).toBe(403)

  expect(problems).toEqual([])
})

test('the edit context is requested and the download block follows the Owner rule', async ({ page }) => {
  test.setTimeout(180_000)

  // Owner on a draft: opening the preview asks for the context, then shows the
  // uncontrolled-copy download block.
  await signInAs(page, OWNER, SAMPLE_PASSWORD)
  await openRegistry(page)
  const draft = await openDetails(page, 'Sample — Draft procedure')
  const contextRequest = page.waitForResponse((response) => response.url().includes('/context') && response.request().method() === 'GET')
  await draft.locator('button.text-button').first().click()
  const dialog = page.getByRole('dialog', { name: 'Document preview' })
  await expect(dialog).toBeVisible()
  expect((await contextRequest).status()).toBe(200)
  await expect(dialog.getByRole('button', { name: 'Download to edit' })).toBeVisible()
  await expect(dialog.getByText('Uncontrolled copy: only the file you upload back into DCMS is official.')).toBeVisible()
  // The sample files are PDFs, so the DOCX-only fonts line stays hidden.
  await expect(dialog.getByText(/Fonts in this document:/)).toHaveCount(0)

  // Reviewer: the same preview opens on a released file, but the API refuses the
  // context, so the download block is absent.
  const reviewerProblems = watchConsole(page, { ignoreStatuses: [403] })
  await signInAs(page, REVIEWER, SAMPLE_PASSWORD)
  await openRegistry(page)
  const released = await openDetails(page, 'Sample — Released procedure')
  const refusedContext = page.waitForResponse((response) => response.url().includes('/context'))
  await released.locator('button.text-button').first().click()
  await expect(page.getByRole('dialog', { name: 'Document preview' })).toBeVisible()
  expect((await refusedContext).status()).toBe(403)
  await expect(page.getByRole('button', { name: 'Download to edit' })).toHaveCount(0)
  expect(reviewerProblems).toEqual([])
})

test('KMT can download and print a registered document', async ({ page }) => {
  test.setTimeout(180_000)
  const problems = watchConsole(page)

  // D-088: KMT: Registration and Archiving chooses a registered document and
  // downloads the exact registered file, or prints it from the preview.
  await signInAs(page, KMT, SAMPLE_PASSWORD)
  await openRegistry(page)
  const released = await openDetails(page, 'Sample — Released procedure')

  // The registered version offers the download right on its card.
  await expect(released.getByRole('link', { name: 'Download registered document' })).toBeVisible()

  const contextRequest = page.waitForResponse((response) => response.url().includes('/context') && response.request().method() === 'GET')
  await released.locator('button.text-button').first().click()
  const dialog = page.getByRole('dialog', { name: 'Document preview' })
  await expect(dialog).toBeVisible()
  expect((await contextRequest).status()).toBe(200)

  await expect(dialog.getByRole('link', { name: 'Download registered document' })).toBeVisible()
  await expect(dialog.getByRole('button', { name: 'Print registered document' })).toBeVisible()

  const downloadPromise = page.waitForEvent('download')
  await dialog.getByRole('link', { name: 'Download registered document' }).click()
  const download = await downloadPromise
  expect(download.suggestedFilename()).toMatch(/\.pdf$/i)

  expect(problems).toEqual([])
})
