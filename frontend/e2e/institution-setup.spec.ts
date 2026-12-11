import { expect, test, type Page } from '@playwright/test'
import { watchConsole } from './support/session'

// Institution setup is administration-only. The edit form's checkbox is inverted
// (the box means "no longer in use"), so this spec proves the mapping both ways: the
// committee stops being in use, survives a reload, and comes back when the box is
// cleared. It also exercises the "Kind of committee" dropdown. A separate test covers
// the "May submit directly to MCC" toggle.

const SAMPLE_PASSWORD = 'LocalDemo!2026'
const ADMIN = 'system.admin@example.test'

// The seeded administrator may already have a session, so sign out first.
async function signInAsAdmin(page: Page) {
  await page.goto('/')
  const signOut = page.getByRole('button', { name: 'Sign out' })
  const emailField = page.getByLabel('Username or email')
  await expect.poll(async () => (await signOut.isVisible()) || (await emailField.isVisible())).toBe(true)
  if (await signOut.isVisible()) {
    await signOut.click()
    await expect(emailField).toBeVisible()
  }
  await emailField.fill(ADMIN)
  await page.getByLabel('Password', { exact: true }).fill(SAMPLE_PASSWORD)
  await page.getByRole('button', { name: 'Sign in' }).click()
  await expect(page.getByRole('heading', { level: 1, name: 'Overview' })).toBeVisible()
}

function committeeRow(page: Page, name: string) {
  return page.locator('.office-row').filter({ hasText: name })
}

async function openInstitutionSetup(page: Page) {
  await page.getByRole('button', { name: 'Institution setup', exact: true }).click()
  await expect(page.getByRole('heading', { level: 1, name: 'Institution setup' })).toBeVisible()
  await expect(page.getByRole('heading', { level: 2, name: 'Committees' })).toBeVisible()
}

async function saveAndWait(page: Page, button: ReturnType<Page['getByRole']>, method: 'POST' | 'PATCH') {
  const response = page.waitForResponse((candidate) =>
    candidate.url().includes('/api/admin/organizational-units') && candidate.request().method() === method,
  )
  await button.click()
  expect((await response).ok(), 'the organizational unit must be saved').toBe(true)
}

/** Saves the open edit form and returns the exact unit_type the client sent. */
async function saveKindAndCapture(page: Page, button: ReturnType<Page['getByRole']>): Promise<string> {
  const requestPromise = page.waitForRequest((request) =>
    request.url().includes('/api/admin/organizational-units') && request.method() === 'PATCH',
  )
  const responsePromise = page.waitForResponse((response) =>
    response.url().includes('/api/admin/organizational-units') && response.request().method() === 'PATCH',
  )
  await button.click()
  const [request, response] = await Promise.all([requestPromise, responsePromise])
  expect(response.ok(), 'the organizational unit must be saved').toBe(true)
  return (request.postDataJSON() as { unit_type: string }).unit_type
}

/** Writes a kind straight to the API so the UI has to read back an unusual stored value. */
async function storeKindDirectly(page: Page, name: string, unitType: string) {
  const csrf = await page.request.get('/api/auth/csrf-cookie')
  expect(csrf.ok()).toBe(true)
  const xsrf = (await page.context().cookies()).find((cookie) => cookie.name === 'XSRF-TOKEN')
  expect(xsrf, 'the XSRF cookie must be set before a state-changing request').toBeTruthy()
  const listed = await (await page.request.get('/api/admin/organizational-units')).json()
  const unit = listed.data.find((candidate: { name: string }) => candidate.name === name)
  expect(unit, 'the test committee must exist').toBeTruthy()
  const response = await page.request.patch(`/api/admin/organizational-units/${unit.id}`, {
    headers: { 'X-XSRF-TOKEN': decodeURIComponent(xsrf!.value) },
    data: { name: unit.name, unit_type: unitType, parent_id: unit.parent_id, is_active: unit.is_active },
  })
  expect(response.ok(), await response.text()).toBe(true)
}

test('a committee can be added, renamed, retired and brought back', async ({ page }) => {
  test.setTimeout(180_000)
  const problems = watchConsole(page)
  const name = `E2E proof committee ${Date.now()}`
  const renamed = `${name} renamed`

  await signInAsAdmin(page)
  await openInstitutionSetup(page)

  // Add: the seeded database may already hold committees, so cover either entry button.
  await page.getByRole('button', { name: /^Add (committee|your first committee)$/ }).first().click()
  const addForm = page.locator('form.office-form')
  await expect(addForm).toBeVisible()
  await addForm.locator('input[name="name"]').fill(name)
  await addForm.locator('select[name="unit_type_kind"]').selectOption('Committee')
  await saveAndWait(page, addForm.getByRole('button', { name: 'Add committee', exact: true }), 'POST')
  await expect(committeeRow(page, name)).toContainText('Committee · Top-level committee · In use')

  // Edit: rename it, keeping the common kind the dropdown shows.
  await committeeRow(page, name).getByRole('button', { name: 'Edit' }).click()
  let form = page.locator('form.unit-edit-form')
  await expect(form.locator('select[name="unit_type_kind"]')).toHaveValue('Committee')
  await form.locator('input[name="name"]').fill(renamed)
  await saveAndWait(page, form.getByRole('button', { name: 'Save changes' }), 'PATCH')
  await expect(committeeRow(page, renamed)).toContainText('Committee · Top-level committee · In use')

  // Retire: the checkbox reads "no longer in use", so checking it sends is_active false.
  await committeeRow(page, renamed).getByRole('button', { name: 'Edit' }).click()
  form = page.locator('form.unit-edit-form')
  await form.locator('summary').filter({ hasText: 'More options' }).click()
  const inactive = form.getByRole('checkbox', { name: 'This committee is no longer in use' })
  await expect(inactive).not.toBeChecked()
  await inactive.check()
  await saveAndWait(page, form.getByRole('button', { name: 'Save changes' }), 'PATCH')

  // Reload: the saved state must come back from the API, not from local state.
  await page.reload()
  await openInstitutionSetup(page)
  await expect(committeeRow(page, renamed)).toContainText('· No longer in use')

  // Bring it back: unchecking must send is_active true again.
  await committeeRow(page, renamed).getByRole('button', { name: 'Edit' }).click()
  form = page.locator('form.unit-edit-form')
  await form.locator('summary').filter({ hasText: 'More options' }).click()
  const restored = form.getByRole('checkbox', { name: 'This committee is no longer in use' })
  await expect(restored).toBeChecked()
  await restored.uncheck()
  await saveAndWait(page, form.getByRole('button', { name: 'Save changes' }), 'PATCH')

  await page.reload()
  await openInstitutionSetup(page)
  await expect(committeeRow(page, renamed)).toContainText('· In use')
  await expect(committeeRow(page, renamed)).not.toContainText('No longer in use')

  // "Other…" stores the typed kind, and reopening the committee shows it as "Other…"
  // with its own text prefilled, so an unchanged edit sends the same string back.
  await committeeRow(page, renamed).getByRole('button', { name: 'Edit' }).click()
  form = page.locator('form.unit-edit-form')
  await form.locator('select[name="unit_type_kind"]').selectOption({ label: 'Other…' })
  const custom = form.locator('input[name="unit_type_other"]')
  await expect(custom).toBeVisible()
  await custom.fill('Working Party')
  await saveAndWait(page, form.getByRole('button', { name: 'Save changes' }), 'PATCH')
  await expect(committeeRow(page, renamed)).toContainText('Working Party')

  await committeeRow(page, renamed).getByRole('button', { name: 'Edit' }).click()
  form = page.locator('form.unit-edit-form')
  await expect(form.locator('select[name="unit_type_kind"]')).toHaveValue('__other__')
  await expect(form.locator('input[name="unit_type_other"]')).toHaveValue('Working Party')
  await form.getByRole('button', { name: 'Cancel' }).click()

  await page.reload()
  await openInstitutionSetup(page)
  await expect(committeeRow(page, renamed)).toContainText('Working Party')

  // A stored "section" is not one of the dropdown's kinds: it must open as "Other…"
  // with the exact string prefilled, and saving unchanged must send it back as-is.
  await storeKindDirectly(page, renamed, 'section')
  await page.reload()
  await openInstitutionSetup(page)
  await committeeRow(page, renamed).getByRole('button', { name: 'Edit' }).click()
  form = page.locator('form.unit-edit-form')
  await expect(form.locator('select[name="unit_type_kind"]')).toHaveValue('__other__')
  await expect(form.locator('input[name="unit_type_other"]')).toHaveValue('section')
  expect(await saveKindAndCapture(page, form.getByRole('button', { name: 'Save changes' }))).toBe('section')
  const saved = await (await page.request.get('/api/admin/organizational-units')).json()
  expect(saved.data.find((unit: { name: string }) => unit.name === renamed).unit_type).toBe('section')

  // A leading space is stripped from every HTTP request by the server's global trim
  // middleware, so that shape can only arrive from an import. Serve it through a
  // stubbed read and check the client's own payload keeps the string byte-for-byte.
  await page.route('**/api/admin/organizational-units', async (route) => {
    if (route.request().method() !== 'GET') {
      await route.continue()
      return
    }
    const response = await route.fetch()
    const body = await response.json()
    body.data = body.data.map((unit: { name: string }) =>
      unit.name === renamed ? { ...unit, unit_type: ' Section' } : unit,
    )
    await route.fulfill({ response, json: body })
  })
  await page.reload()
  await openInstitutionSetup(page)
  await committeeRow(page, renamed).getByRole('button', { name: 'Edit' }).click()
  form = page.locator('form.unit-edit-form')
  await expect(form.locator('select[name="unit_type_kind"]')).toHaveValue('__other__')
  await expect(form.locator('input[name="unit_type_other"]')).toHaveValue(' Section')
  expect(await saveKindAndCapture(page, form.getByRole('button', { name: 'Save changes' }))).toBe(' Section')
  await page.unroute('**/api/admin/organizational-units')

  expect(problems).toEqual([])
})

test('choosing "Other…" with no kind text blocks saving', async ({ page }) => {
  test.setTimeout(120_000)
  const problems = watchConsole(page)
  await signInAsAdmin(page)
  await openInstitutionSetup(page)

  const writes: string[] = []
  page.on('request', (request) => {
    if (request.url().includes('/api/admin/organizational-units') && request.method() !== 'GET') {
      writes.push(`${request.method()} ${request.url()}`)
    }
  })

  // Add form: choosing "Other…" reveals the text box and moves focus into it.
  await page.getByRole('button', { name: /^Add (committee|your first committee)$/ }).first().click()
  const addForm = page.locator('form.office-form')
  await addForm.locator('input[name="name"]').fill(`E2E blank kind ${Date.now()}`)
  const kind = addForm.locator('select[name="unit_type_kind"]')
  const custom = addForm.locator('input[name="unit_type_other"]')
  await kind.selectOption({ label: 'Other…' })
  await expect(custom).toBeFocused()
  expect(await kind.evaluate((element) => element.labels?.length ?? 0), 'the select needs a label').toBe(1)
  expect(await custom.evaluate((element) => element.labels?.length ?? 0), 'the text box needs a label').toBe(1)

  // Submit from the field: WebKit never reports the button as stable while the
  // browser's validation popup is opening. Enter still runs constraint validation.
  await custom.press('Enter')
  const error = addForm.getByRole('alert')
  await expect(error).toHaveText('Enter the kind of committee, or choose one from the list.')
  await expect(custom).toHaveAttribute('aria-invalid', 'true')
  const describedBy = (await custom.getAttribute('aria-describedby'))?.split(' ') ?? []
  expect(describedBy).toContain(await error.getAttribute('id'))
  expect(writes, 'a blank kind must not be sent').toEqual([])

  // Whitespace only is rejected the same way.
  await custom.fill('   ')
  await custom.press('Enter')
  await expect(error).toBeVisible()
  expect(writes, 'a whitespace-only kind must not be sent').toEqual([])
  await addForm.getByRole('button', { name: 'Cancel' }).click()

  // Edit form: clearing the stored kind text blocks the save too.
  const seededName = `E2E stored kind ${Date.now()}`
  await page.getByRole('button', { name: /^Add (committee|your first committee)$/ }).first().click()
  const seededAddForm = page.locator('form.office-form')
  await seededAddForm.locator('input[name="name"]').fill(seededName)
  await seededAddForm.locator('select[name="unit_type_kind"]').selectOption('Committee')
  await saveAndWait(page, seededAddForm.getByRole('button', { name: 'Add committee', exact: true }), 'POST')
  // Store a kind outside the common list so the edit form opens in "Other…".
  await storeKindDirectly(page, seededName, 'section')
  writes.length = 0
  await page.reload()
  await openInstitutionSetup(page)
  const seeded = committeeRow(page, seededName)
  await expect(seeded).toBeVisible()
  await seeded.getByRole('button', { name: 'Edit' }).click()
  const editForm = page.locator('form.unit-edit-form')
  await expect(editForm.locator('select[name="unit_type_kind"]')).toHaveValue('__other__')
  const editCustom = editForm.locator('input[name="unit_type_other"]')
  await editCustom.fill('')
  await editCustom.press('Enter')
  await expect(editForm.getByRole('alert')).toHaveText('Enter the kind of committee, or choose one from the list.')
  expect(writes, 'an empty edit must not be sent').toEqual([])
  await editForm.getByRole('button', { name: 'Cancel' }).click()

  expect(problems).toEqual([])
})

test('direct-to-MCC toggle can be enabled and disabled on a committee', async ({ page }) => {
  test.setTimeout(120_000)
  const problems = watchConsole(page)
  const name = `E2E direct-MCC committee ${Date.now()}`

  await signInAsAdmin(page)
  await openInstitutionSetup(page)

  // Add a new committee with direct-to-MCC off.
  await page.getByRole('button', { name: /^Add (committee|your first committee)$/ }).first().click()
  const addForm = page.locator('form.office-form')
  await expect(addForm).toBeVisible()
  await addForm.locator('input[name="name"]').fill(name)
  await addForm.locator('select[name="unit_type_kind"]').selectOption('Committee')
  await saveAndWait(page, addForm.getByRole('button', { name: 'Add committee', exact: true }), 'POST')
  await expect(committeeRow(page, name)).toContainText('Direct to MCC: off')

  // Edit: enable direct-to-MCC.
  await committeeRow(page, name).getByRole('button', { name: 'Edit' }).click()
  const editForm = page.locator('form.unit-edit-form')
  await editForm.locator('summary').filter({ hasText: 'More options' }).click()
  const directToggle = editForm.getByRole('checkbox', { name: 'May submit directly to MCC' })
  await expect(directToggle).not.toBeChecked()
  await directToggle.check()
  await saveAndWait(page, editForm.getByRole('button', { name: 'Save changes' }), 'PATCH')
  await expect(committeeRow(page, name)).toContainText('Direct to MCC: on')

  // Reload: the saved state must come back from the API.
  await page.reload()
  await openInstitutionSetup(page)
  await expect(committeeRow(page, name)).toContainText('Direct to MCC: on')

  // Edit: disable direct-to-MCC again.
  await committeeRow(page, name).getByRole('button', { name: 'Edit' }).click()
  const editForm2 = page.locator('form.unit-edit-form')
  await editForm2.locator('summary').filter({ hasText: 'More options' }).click()
  const directToggle2 = editForm2.getByRole('checkbox', { name: 'May submit directly to MCC' })
  await expect(directToggle2).toBeChecked()
  await directToggle2.uncheck()
  await saveAndWait(page, editForm2.getByRole('button', { name: 'Save changes' }), 'PATCH')
  await expect(committeeRow(page, name)).toContainText('Direct to MCC: off')

  expect(problems).toEqual([])
})

test('the network step lists this Host connections and checks a port', async ({ page }) => {
  test.setTimeout(180_000)
  const problems = watchConsole(page)

  await signInAsAdmin(page)
  await openInstitutionSetup(page)

  await expect(page.getByRole('heading', { name: 'Network for other PCs' })).toBeVisible()
  const select = page.getByLabel('Connection on this Host', { exact: true })
  await expect(select).toBeVisible()
  // Whatever interfaces this PC has, loopback is always offered.
  await select.selectOption('127.0.0.1')
  await page.getByLabel('Port', { exact: true }).fill('8898')

  const responsePromise = page.waitForResponse((response) =>
    response.url().includes('/api/admin/host-network/check') && response.request().method() === 'POST',
  )
  await page.getByRole('button', { name: 'Check address and port' }).click()
  const response = await responsePromise
  expect(response.ok(), await response.text()).toBe(true)

  await expect(page.getByText(/Loopback only/)).toBeVisible()
  await expect(page.getByRole('status').filter({ hasText: 'Give this to IT' })).toContainText('http://127.0.0.1:8898')

  expect(problems).toEqual([])
})
