import { expect, test, type Locator, type Page } from '@playwright/test'
import { mkdirSync } from 'node:fs'
import { dirname, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'
import { adminCredentials, localCredentials, seedNotifications, seedSampleDocuments } from './support/credentials'
import { watchConsole } from './support/session'

// Stage 5b walkthrough. It drives the real Laravel API against the fictional sample
// documents and captures the screens the closing report cites. Screenshots are written
// to the gitignored e2e/screenshots/walkthrough folder, like the other evidence suites.

const here = dirname(fileURLToPath(import.meta.url))
const shots = resolve(here, 'screenshots/walkthrough')

const SAMPLE_PASSWORD = 'LocalDemo!2026'
const OWNER = 'process.owner@example.test'
const DIVISION_HEAD = 'division.head@example.test'
const SECOND_REVIEWER = 'reviewer.two@example.test'
const KMT_RELEASE = 'kmt.release@example.test'

function localDate(offsetDays = 0) {
  const date = new Date()
  date.setDate(date.getDate() + offsetDays)
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${date.getFullYear()}-${month}-${day}`
}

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

async function openScreen(page: Page, screen: string) {
  await page.getByRole('button', { name: screen, exact: true }).click()
  await expect(page.getByRole('heading', { level: 1, name: screen })).toBeVisible()
}

async function openRegistry(page: Page) {
  await openScreen(page, 'Document registry')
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

async function setAccountActive(page: Page, email: string, active: boolean) {
  await openScreen(page, 'Users & access')
  // The email is a form field value, not text, so match the rendered input value.
  const account = page.locator('article.managed-user').filter({ has: page.locator(`input[name="email"][value="${email}"]`) }).first()
  await expect(account).toBeVisible()
  const checkbox = account.getByRole('checkbox', { name: 'Account active' })
  if ((await checkbox.isChecked()) !== active) {
    if (active) await checkbox.check()
    else await checkbox.uncheck()
    await account.getByRole('button', { name: 'Save account' }).click()
    await expect(page.getByRole('status')).toContainText('Changes saved.')
  }
  await expect(checkbox).toBeChecked({ checked: active })
}

test.describe.configure({ mode: 'serial' })

test.beforeAll(() => {
  seedSampleDocuments()
  mkdirSync(shots, { recursive: true })
})

test('registration form: pending registration, the server error, and the effective date', async ({ page }) => {
  test.setTimeout(180_000)
  const problems = watchConsole(page, { ignoreStatuses: [422] })
  await signInAs(page, KMT_RELEASE)
  await openRegistry(page)

  let detail = await openDetails(page, 'Sample — Legacy label procedure')
  const form = detail.locator('.registration-form')
  await expect(form).toBeVisible()
  await expect(detail.locator('.version-card').last().locator('.version-head strong')).toHaveText('Pending registration')
  await detail.locator('.version-card').last().scrollIntoViewIfNeeded()
  await page.screenshot({ path: resolve(shots, '01-pending-registration.png') })

  await form.getByLabel('Revision type').selectOption('minor')
  await form.getByLabel('Retention period (years)').fill('5')
  await form.getByRole('button', { name: 'Register and archive' }).click()
  await expect(form.locator('#register-revision_label-error')).toContainText('must enter the new revision label explicitly')
  await form.scrollIntoViewIfNeeded()
  await page.screenshot({ path: resolve(shots, '02-registration-server-error.png') })

  const future = localDate(30)
  await form.getByLabel('Revision label (only if the server asks)').fill('1.1')
  await form.getByLabel('Date of Effectivity').fill(future)
  await form.getByRole('button', { name: 'Register and archive' }).click()
  await expect(page.getByRole('status')).toContainText('Registered Sample — Legacy label procedure.')

  detail = await openDetails(page, 'Sample — Legacy label procedure')
  await expect(detail).toContainText(`Effective from ${future}`)
  await expect(detail.getByRole('heading', { name: 'Document Control Register' })).toBeVisible()
  await detail.getByRole('heading', { name: 'Document Control Register' }).scrollIntoViewIfNeeded()
  await page.screenshot({ path: resolve(shots, '03-effective-from.png') })

  expect(problems).toEqual([])
})

test('the owner sees the return history with each reason', async ({ page }) => {
  test.setTimeout(120_000)
  const problems = watchConsole(page)
  await signInAs(page, OWNER)
  await openRegistry(page)

  const detail = await openDetails(page, 'Sample — Returned procedure')
  const history = detail.getByRole('region', { name: /Return history/ })
  await expect(history).toBeVisible()
  await expect(history).toContainText('Return to Owner')
  await expect(history).toContainText('Sample: fictional submission returned so the correction form can be exercised.')
  await history.scrollIntoViewIfNeeded()
  await page.screenshot({ path: resolve(shots, '04-owner-return-history.png') })

  expect(problems).toEqual([])
})

test('another role sees the Document Control Register row read-only', async ({ page }) => {
  test.setTimeout(120_000)
  const problems = watchConsole(page)
  await signInAs(page, DIVISION_HEAD)
  await openRegistry(page)

  const detail = await openDetails(page, 'Sample — Legacy label procedure')
  const controlRegister = detail.locator('.document-control-register')
  await expect(controlRegister).toBeVisible()
  await expect(controlRegister).toContainText('Rev 1.1')
  await expect(controlRegister).toContainText('Date of Effectivity')
  await expect(detail.locator('.registration-form')).toHaveCount(0)
  await expect(detail.getByRole('button', { name: /Register and archive|Submit for/ })).toHaveCount(0)
  await controlRegister.scrollIntoViewIfNeeded()
  await page.screenshot({ path: resolve(shots, '05-read-only-register-row.png') })

  expect(problems).toEqual([])
})

test('a submit with no eligible account is blocked', async ({ page }) => {
  test.setTimeout(240_000)
  const problems = watchConsole(page)
  // Users & access is an administration screen, so this step needs the administrator.
  const { email: adminEmail, password: adminPassword } = adminCredentials()

  await signInAs(page, adminEmail, adminPassword)
  await setAccountActive(page, DIVISION_HEAD, false)
    await setAccountActive(page, SECOND_REVIEWER, false)

  try {
    await signInAs(page, OWNER)
    await openRegistry(page)
    const detail = await openDetails(page, 'Sample — Draft procedure')
    // Both seeded Reviewers are inactive, so no reviewer is available and the
    // submit is blocked.
    const submitButton = detail.getByRole('button', { name: 'No Reviewer available' })
    await expect(submitButton).toBeVisible()
    await expect(submitButton).toBeDisabled()
    // The version stays a draft.
    await expect(detail.locator('.version-head .stamp')).toHaveText('Draft')
  } finally {
    // Leave the seeded roles usable for every later suite.
    await signInAs(page, adminEmail, adminPassword)
    await setAccountActive(page, DIVISION_HEAD, true)
    await setAccountActive(page, SECOND_REVIEWER, true)
  }

  expect(problems).toEqual([])
})

test('the notification panel shows the seeded unread and read items', async ({ page }) => {
  test.setTimeout(120_000)
  const problems = watchConsole(page)
  seedNotifications()
  const { email, password } = localCredentials()
  await signInAs(page, email, password)

  const trigger = page.getByRole('button', { name: 'Notifications, 1 unread' })
  await trigger.click()
  const panel = page.locator('#notifications-panel')
  await expect(panel).toBeVisible()
  // The title also appears in the "Mark read" button's screen-reader text.
  await expect(panel.getByText('Sample unread notification').first()).toBeVisible()
  await expect(panel.getByText('Sample read notification').first()).toBeVisible()
  // A popover sits in the top layer, so this one is a viewport shot rather than full page.
  await page.screenshot({ path: resolve(shots, '07-notification-panel.png') })

  expect(problems).toEqual([])
})
