import { expect, test, type Locator, type Page } from '@playwright/test'
import { seedSampleDocuments } from './support/credentials'
import { watchConsole } from './support/session'
import { chooseSubmitReviewer } from './support/submitReviewer'

// Real-data coverage for the fixed five-step workflow: adding a register entry,
// acknowledging a distributed version, a full pass to step-5 registration, and
// the explicit-label validation when the prior source label cannot be parsed.
// Every request goes to the running Laravel API against fictional sample data.

const SAMPLE_PASSWORD = 'LocalDemo!2026'
const OWNER = 'process.owner@example.test'
const KMT = 'kmt@example.test'
const DIVISION_HEAD = 'reviewer.two@example.test' // Draft submits go to the free second Reviewer; the primary Reviewer stays reserved by the seeded returned sample (D-082).
const MCC = 'mcc@example.test'
const KMT_RELEASE = 'kmt.release@example.test'
const STAFF = 'staff.recipient@example.test'

function localDate(offsetDays = 0) {
  const date = new Date()
  date.setDate(date.getDate() + offsetDays)
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${date.getFullYear()}-${month}-${day}`
}

function addYears(value: string, years: number) {
  const date = new Date(`${value}T00:00:00`)
  date.setFullYear(date.getFullYear() + years)
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${date.getFullYear()}-${month}-${day}`
}

async function signInAs(page: Page, email: string, password = SAMPLE_PASSWORD) {
  await page.goto('/')
  const signOut = page.getByRole('button', { name: 'Sign out' })
  const emailField = page.getByLabel('Username or email')
  // The session probe settles asynchronously, so wait for either state before choosing.
  await expect.poll(async () => (await signOut.isVisible()) || (await emailField.isVisible())).toBe(true)
  if (await signOut.isVisible()) {
    await signOut.click()
    await expect(emailField).toBeVisible()
  }
  await page.getByLabel('Username or email').fill(email)
  await page.getByLabel('Password', { exact: true }).fill(password)
  await page.getByRole('button', { name: 'Sign in' }).click()
  await expect(page.getByRole('heading', { level: 1, name: 'Overview' })).toBeVisible()
}

async function openScreen(page: Page, screen: string) {
  await page.getByRole('button', { name: screen, exact: true }).click()
  await expect(page.getByRole('heading', { level: 1, name: screen })).toBeVisible()
}

async function openRegistry(page: Page) {
  await openScreen(page, 'Document registry')
  await expect(page.getByRole('table', { name: /Document control register/ })).toBeVisible()
}

async function selectByText(select: Locator, pattern: RegExp) {
  let label = ''
  await expect.poll(async () => {
    const texts = await select.locator('option').allTextContents()
    label = texts.find((candidate) => pattern.test(candidate)) ?? ''
    return label
  }, { message: `no option matched ${pattern}` }).not.toBe('')
  await select.selectOption({ label })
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
    // Keyboard activation: a pointer click can be intercepted by the sticky top bar.
    await toggle.focus()
    await page.keyboard.press('Enter')
  }
  const detail = page.locator(`#${detailId}`)
  await expect(detail).toBeVisible()

  return detail
}

function workflowTask(detail: Locator, decision: string) {
  return detail.locator('form').filter({ has: detail.page().getByRole('button', { name: decision, exact: true }) }).first()
}

test.describe.configure({ mode: 'serial' })

test.beforeAll(() => {
  seedSampleDocuments()
})

test('Add to register creates a pending-code row and reports a blank title on the field', async ({ page }) => {
  test.setTimeout(120_000)
  const problems = watchConsole(page, { ignoreStatuses: [422] })
  await signInAs(page, OWNER)
  await openRegistry(page)

  const createForm = page.locator('form.registry-create')
  await expect(createForm).toBeVisible()
  const title = 'Sample — Browser register entry'
  await selectByText(createForm.getByLabel('Document type'), /Sample Procedure/)
  await selectByText(createForm.getByLabel('Owning unit'), /Sample Operations Unit/)

  // A whitespace-only title passes the browser's required check and is rejected by
  // the API, which must report the problem on the title field itself.
  await createForm.getByLabel('Document title').fill('   ')
  await createForm.getByRole('button', { name: 'Add to register' }).click()
  const fieldError = page.locator('#register-title-error')
  await expect(fieldError).toBeVisible()
  await expect(fieldError).toContainText('title')
  await expect(createForm.getByLabel('Document title')).toHaveAttribute('aria-invalid', 'true')
  await expect(documentRow(page, title)).toHaveCount(0)

  // Typing again clears the field error and the valid path creates the request.
  await createForm.getByLabel('Document title').fill(title)
  await expect(fieldError).toHaveCount(0)
  await createForm.getByRole('button', { name: 'Add to register' }).click()

  await expect(page.getByRole('status')).toContainText('Document request added to the register, awaiting code assignment.')
  const row = documentRow(page, title)
  await expect(row).toBeVisible()
  await expect(row.getByText('Awaiting code', { exact: true })).toBeVisible()

  expect(problems).toEqual([])
})

test('a distributed version can be acknowledged from the receipt inbox', async ({ page }) => {
  test.setTimeout(120_000)
  const problems = watchConsole(page)
  await signInAs(page, STAFF)
  await openScreen(page, 'Distribution')

  const inbox = page.getByTestId('distribution-table')
  await expect(inbox).toBeVisible()
  const receipt = inbox.locator('tbody tr').filter({ hasText: 'Sample — Released procedure' }).first()
  await expect(receipt.locator('.stamp').first()).toHaveText(/Pending/)
  await receipt.getByRole('button', { name: 'Acknowledge receipt' }).click()

  await expect(page.getByRole('status')).toContainText('Receipt acknowledged for Sample — Released procedure')
  await expect(receipt.locator('.stamp').first()).toHaveText(/Acknowledged/)
  await expect(receipt.getByRole('button', { name: 'Acknowledge receipt' })).toHaveCount(0)

  expect(problems).toEqual([])
})

test('a draft is approved and registered with a Rev, dates, and a Document Control Register row', async ({ page }) => {
  test.setTimeout(300_000)
  const problems = watchConsole(page, { ignoreStatuses: [422] })

  // The seeded sample Process Owner owns the sample draft, so it submits at step 1.
  await signInAs(page, OWNER)
  await openRegistry(page)
  let detail = await openDetails(page, 'Sample — Draft procedure')
  await expect(detail.locator('.version-head .stamp')).toHaveText('Draft')
  // Before step 5 the version has no Rev at all.
  await expect(detail.getByText('Pending registration', { exact: true }).first()).toBeVisible()
  await chooseSubmitReviewer(detail)
  await detail.getByRole('button', { name: 'Submit for Division: Review', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('Submitted Sample — Draft procedure for Division: Review.')
  await expect(detail.locator('.version-head .stamp')).toHaveText('Submitted')

  // Step 2, the owning Division Head. An empty correction reason is reported on the
  // field before any request is sent; the review itself then records the decision.
  await signInAs(page, DIVISION_HEAD)
  await openRegistry(page)
  detail = await openDetails(page, 'Sample — Draft procedure')
  await expect(detail.getByRole('heading', { name: 'Your decision' })).toBeVisible()
  await expect(detail.getByRole('region', { name: /Approval workflow progress/ }).first().locator('li[aria-current="step"]')).toContainText('Division: Review')
  const reviewForm = workflowTask(detail, 'Forward to KMT')
  await expect(reviewForm).toBeVisible()
  await expect(reviewForm.getByRole('button', { name: 'Return to Owner', exact: true })).toBeVisible()
  await reviewForm.getByRole('button', { name: 'Return to Owner', exact: true }).click()
  await expect(reviewForm.locator('.field-error')).toContainText('A reason is required')
  await expect(reviewForm.locator('textarea[name="comment"]')).toHaveAttribute('aria-invalid', 'true')
  await expect(detail.locator('.version-head .stamp')).toHaveText('Submitted')
  await reviewForm.getByRole('button', { name: 'Forward to KMT', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('Recorded Forward to KMT')
  await expect(detail.locator('.version-head .stamp')).toHaveText('In review')

  // Step 3: KMT: Format Review.
  await signInAs(page, KMT)
  await openRegistry(page)
  detail = await openDetails(page, 'Sample — Draft procedure')
  await expect(detail.getByRole('region', { name: /Approval workflow progress/ }).first().locator('li[aria-current="step"]')).toContainText('KMT: Format Review')
  const verifyForm = workflowTask(detail, 'Accepted')
  await verifyForm.locator('textarea[name="comment"]').fill('Fictional browser test: warnings reviewed against the sample file.')
  await verifyForm.getByRole('button', { name: 'Accepted', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('Recorded Accepted')
  await expect(detail.locator('.version-head .stamp')).toHaveText('Ready for approval')

  // Step 4: MCC: Approval.
  await signInAs(page, MCC)
  await openRegistry(page)
  detail = await openDetails(page, 'Sample — Draft procedure')
  await expect(detail.getByRole('region', { name: /Approval workflow progress/ }).first().locator('li[aria-current="step"]')).toContainText('MCC: Approval')
  const approvalForm = workflowTask(detail, 'Approved')
  await expect(approvalForm.getByRole('button', { name: 'Returned', exact: true })).toBeVisible()
  await expect(approvalForm.getByRole('button', { name: 'Rejected', exact: true })).toBeVisible()
  await approvalForm.getByRole('button', { name: 'Approved', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('Recorded Approved')
  await expect(detail.locator('.version-head .stamp')).toHaveText('Approved')

  // Step 5: KMT registration. The form defaults Date of Effectivity to today and
  // Next Review Date to three years later; both remain editable.
  await signInAs(page, KMT_RELEASE)
  await openRegistry(page)
  const pendingRow = documentRow(page, 'Sample — Draft procedure')
  await expect(pendingRow).toContainText('Pending registration')
  detail = await openDetails(page, 'Sample — Draft procedure')
  await expect(detail.getByRole('heading', { name: 'Register and archive this version' })).toBeVisible()
  const registerForm = detail.locator('.registration-form')
  await expect(registerForm.getByLabel('Revision type')).toHaveCount(0)
  await expect(registerForm.getByLabel('Date of Effectivity')).toHaveValue(localDate())
  await expect(registerForm.getByLabel('Next Review Date')).toHaveValue(addYears(localDate(), 3))

  const future = localDate(30)
  await registerForm.getByLabel('Date of Effectivity').fill(future)
  await expect(registerForm.getByLabel('Next Review Date')).toHaveValue(addYears(future, 3))
  await registerForm.getByLabel('Retention period (years)').fill('7')
  await registerForm.getByRole('button', { name: 'Register and archive' }).click()
  await expect(page.getByRole('status')).toContainText('Registered Sample — Draft procedure.')

  // The released version now carries its Rev and registration identity.
  detail = await openDetails(page, 'Sample — Draft procedure')
  await expect(detail.locator('.version-head strong')).toHaveText('Rev 1.0')
  await expect(detail).toContainText(`Effective from ${future}`)
  await expect(detail).toContainText(`Next review ${addYears(future, 3)}`)
  await expect(detail.getByRole('heading', { name: 'Document Control Register' })).toBeVisible()
  const controlRegister = detail.locator('.document-control-register')
  await expect(controlRegister).toContainText('Rev 1.0')
  await expect(controlRegister).toContainText('Date Registered')
  await expect(controlRegister).toContainText('7 year(s)')
  await expect(controlRegister).toContainText(addYears(future, 3))
  await expect(controlRegister).toContainText('Sample KMT Release Officer')
  await expect(documentRow(page, 'Sample — Draft procedure')).toContainText(`Effective from ${future}`)
  await expect(documentRow(page, 'Sample — Draft procedure')).toContainText('Rev 1.0')

  expect(problems).toEqual([])
})

test('an unparseable prior label asks KMT for an explicit revision label', async ({ page }) => {
  test.setTimeout(180_000)
  const problems = watchConsole(page, { ignoreStatuses: [422] })
  await signInAs(page, KMT_RELEASE)
  await openRegistry(page)
  const detail = await openDetails(page, 'Sample — Legacy label procedure')

  const form = detail.locator('.registration-form')
  await expect(form).toBeVisible()
  await form.getByLabel('Revision type').selectOption('minor')
  await form.getByLabel('Retention period (years)').fill('5')
  await form.getByRole('button', { name: 'Register and archive' }).click()

  // The server refuses to guess: the field asks for an explicit Major.Minor label.
  const labelField = form.getByLabel('Revision label (only if the server asks)')
  await expect(form.locator('#register-revision_label-error')).toContainText('must enter the new revision label explicitly')
  await expect(labelField).toHaveAttribute('aria-invalid', 'true')
  await expect(labelField).toHaveAttribute('aria-describedby', /register-revision_label-error/)

  await labelField.fill('1.1')
  await form.getByRole('button', { name: 'Register and archive' }).click()
  await expect(page.getByRole('status')).toContainText('Registered Sample — Legacy label procedure.')

  const reloaded = await openDetails(page, 'Sample — Legacy label procedure')
  await expect(reloaded.locator('.version-head strong').filter({ hasText: 'Rev 1.1' })).toHaveText('Rev 1.1')
  await expect(reloaded.locator('.document-control-register')).toContainText('Rev 1.1')
  expect(problems).toEqual([])
})
