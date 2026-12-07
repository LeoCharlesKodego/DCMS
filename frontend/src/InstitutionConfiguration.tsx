import { useEffect, useId, useRef, useState, type FormEvent } from 'react'
import { ApiError, authRequest, authUpload } from './api'

type Institution = {
  name: string
  short_name: string | null
  contact_details: string | null
  facility_type: string | null
  timezone: string | null
  status: string
  logo_path: string | null
}

type Unit = {
  id: number
  parent_id: number | null
  parent_name: string | null
  name: string
  unit_type: string
  is_active: boolean
}

/** Plain-language advice for the fields the server may reject. */
const FIELD_HELP: Record<string, string> = {
  name: 'Enter a name.',
  short_name: 'Use 80 characters or fewer for the short name.',
  facility_type: 'Use 120 characters or fewer for the kind of organization.',
  timezone: 'Enter a time zone name such as Asia/Manila.',
  contact_details: 'Use 2,000 characters or fewer for the contact details.',
  status: 'Choose whether your organization is in use.',
  logo: 'Choose a PNG, JPG or WebP picture that is smaller than 2 MB.',
  unit_type: 'Choose the kind of office, or type your own after choosing “Other…” (80 characters or fewer).',
  parent_id: 'Choose which office this one reports under, or leave it blank.',
}

function plainError(reason: unknown, action: string): string {
  if (reason instanceof ApiError) {
    const field = Object.keys(reason.fieldErrors)[0]
    if (field && FIELD_HELP[field]) return FIELD_HELP[field]
    if (reason.status === 422) return `We couldn’t ${action}. Check the details you typed and try again.`
    if (reason.status === 403) return 'Only an administrator can change these settings.'
    if (reason.status === 404) return `We couldn’t ${action} because that record no longer exists. Reload the page and try again.`
    return reason.message
  }
  return `We couldn’t ${action}. Check your internet connection and try again.`
}

/** Lists each office under the office it reports to, so the structure reads top to bottom. */
function officeRows(units: Unit[]): { unit: Unit; depth: number }[] {
  const known = new Set(units.map((unit) => unit.id))
  const seen = new Set<number>()
  const rows: { unit: Unit; depth: number }[] = []
  const walk = (parentId: number | null, depth: number) => {
    for (const unit of units) {
      if (unit.parent_id !== parentId || seen.has(unit.id)) continue
      seen.add(unit.id)
      rows.push({ unit, depth: Math.min(depth, 3) })
      walk(unit.id, depth + 1)
    }
  }
  walk(null, 0)
  for (const unit of units) {
    if (seen.has(unit.id) || (unit.parent_id && known.has(unit.parent_id))) continue
    seen.add(unit.id)
    rows.push({ unit, depth: 0 })
    walk(unit.id, 1)
  }
  for (const unit of units) {
    if (seen.has(unit.id)) continue
    seen.add(unit.id)
    rows.push({ unit, depth: 0 })
  }
  return rows
}

function officeSummary(unit: Unit): string {
  const parts = [unit.unit_type || 'Kind not set']
  parts.push(unit.parent_name ? `Reports under ${unit.parent_name}` : 'Top-level office')
  parts.push(unit.is_active ? 'In use' : 'No longer in use')
  return parts.join(' · ')
}

/** The kinds offered in the dropdown; anything else is entered through “Other…”. */
const COMMON_UNIT_TYPES = ['Division', 'Department', 'Section', 'Unit', 'Office', 'Committee']
const OTHER_UNIT_TYPE = '__other__'

/**
 * A dropdown of common kinds plus “Other…”. An office whose saved kind is not one
 * of the common ones opens in the “Other…” state with its own text prefilled, so an
 * unchanged edit sends back exactly the string that was stored.
 */
function UnitTypeField({ defaultValue = '' }: { defaultValue?: string }) {
  const fieldId = useId()
  const kindId = `${fieldId}-kind`
  const kindHintId = `${fieldId}-kind-hint`
  const customId = `${fieldId}-custom`
  const customHintId = `${fieldId}-custom-hint`
  const customErrorId = `${fieldId}-custom-error`
  // Strict, case-sensitive and untrimmed: a stored "section" or " Section" is not a common kind.
  const known = COMMON_UNIT_TYPES.includes(defaultValue)
  const [kind, setKind] = useState(defaultValue === '' ? '' : known ? defaultValue : OTHER_UNIT_TYPE)
  const [custom, setCustom] = useState(known ? '' : defaultValue)
  // Only text typed by the person is trimmed; a stored value saved unchanged is not.
  const [customEdited, setCustomEdited] = useState(false)
  const [customError, setCustomError] = useState('')
  const customRef = useRef<HTMLInputElement>(null)
  const focusCustom = useRef(false)

  useEffect(() => {
    if (focusCustom.current && kind === OTHER_UNIT_TYPE) {
      focusCustom.current = false
      customRef.current?.focus()
    }
  }, [kind])

  const submitted = kind === OTHER_UNIT_TYPE ? (customEdited ? custom.trim() : custom) : kind

  return <>
    <input type="hidden" name="unit_type" value={submitted} />
    <label className="auth-label" htmlFor={kindId}>
      Kind of office
      <select
        className="auth-input"
        id={kindId}
        name="unit_type_kind"
        required
        value={kind}
        aria-describedby={kindHintId}
        onChange={(event) => {
          if (event.target.value === OTHER_UNIT_TYPE) focusCustom.current = true
          setKind(event.target.value)
        }}
      >
        <option value="" disabled>Choose the kind of office</option>
        {COMMON_UNIT_TYPES.map((type) => <option key={type} value={type}>{type}</option>)}
        <option value={OTHER_UNIT_TYPE}>Other…</option>
      </select>
      <span className="form-hint" id={kindHintId}>Choose the level this office sits at, or “Other…” to type your own.</span>
    </label>
    {kind === OTHER_UNIT_TYPE && <label className="auth-label" htmlFor={customId}>
      Kind of office (please specify)
      <input
        className="auth-input"
        id={customId}
        ref={customRef}
        name="unit_type_other"
        required
        pattern="[\s\S]*[^\s][\s\S]*"
        maxLength={80}
        autoComplete="off"
        value={custom}
        aria-invalid={customError ? true : undefined}
        aria-describedby={customError ? `${customHintId} ${customErrorId}` : customHintId}
        onChange={(event) => {
          setCustomEdited(true)
          setCustom(event.target.value)
          if (event.target.value.trim() !== '') setCustomError('')
        }}
        onInvalid={() => setCustomError('Enter the kind of office, or choose one from the list.')}
        placeholder="Type the kind of office"
      />
      <span className="form-hint" id={customHintId}>80 characters or fewer.</span>
    </label>}
    {kind === OTHER_UNIT_TYPE && customError && <p className="field-error" id={customErrorId} role="alert">{customError}</p>}
  </>
}

export default function InstitutionConfiguration() {
  const [institution, setInstitution] = useState<Institution | null>(null)
  const [units, setUnits] = useState<Unit[]>([])
  const [editingId, setEditingId] = useState<number | null>(null)
  const [adding, setAdding] = useState(false)
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  async function load() {
    const [profileResult, unitResult] = await Promise.all([
      authRequest('/admin/institution'), authRequest('/admin/organizational-units'),
    ])
    setInstitution(profileResult.data)
    setUnits(unitResult.data)
  }

  useEffect(() => {
    let active = true
    void (async () => {
      try {
        await load()
      } catch {
        if (active) setError('We couldn’t load your organization details. Reload the page to try again.')
      } finally {
        if (active) setLoading(false)
      }
    })()

    return () => { active = false }
  }, [])

  async function submit(event: FormEvent<HTMLFormElement>, action: (form: FormData) => Promise<void>, saved: string) {
    event.preventDefault()
    setBusy(true)
    setError('')
    setSuccess('')
    const form = event.currentTarget
    try {
      await action(new FormData(form))
      form.reset()
      setEditingId(null)
      setAdding(false)
      await load()
      setSuccess(saved)
    } catch (reason) {
      setError(plainError(reason, 'save your changes'))
    } finally {
      setBusy(false)
    }
  }

  const value = (form: FormData, key: string) => String(form.get(key) ?? '')

  if (loading || !institution) return <div className="config-loading">{loading ? 'Loading your organization…' : error}</div>

  const rows = officeRows(units)
  const parentOptions = (currentId: number | null) => units
    .filter((candidate) => candidate.id !== currentId && candidate.is_active)
    .map((candidate) => <option key={candidate.id} value={candidate.id}>{candidate.name} · {candidate.unit_type || 'office'}</option>)

  return <div className="institution-admin">
    <div className="document-config-intro">
      <p>Use this screen to describe your organization and the offices or divisions inside it. Start here, then create user accounts.</p>
      <ol className="institution-steps">
        <li><strong>Type your organization’s name</strong> and save it.</li>
        <li><strong>Add your offices or divisions</strong>, one at a time.</li>
        <li><strong>Create user accounts</strong> for the people who work in them in “Users &amp; access”.</li>
      </ol>
    </div>
    {error && <p className="config-message" role="alert">{error}</p>}
    {success && <p className="config-success" role="status">{success}</p>}

    <section className="panel config-panel institution-profile">
      <div className="panel-heading"><div><h2>Your organization</h2><p>The name and details that appear on screens and printed documents.</p></div></div>
      <form className="config-form institution-form" onSubmit={(event) => submit(event, async (form) => {
        const upload = new FormData()
        for (const key of ['name', 'short_name', 'contact_details', 'facility_type', 'timezone', 'status']) upload.set(key, value(form, key))
        const logo = form.get('logo')
        if (logo instanceof File && logo.size > 0) upload.set('logo', logo)
        upload.set('_method', 'PUT')
        const result = await authUpload('/admin/institution', upload)
        setInstitution(result.data)
      }, 'Saved. Your organization details are up to date.')}>
        <label className="auth-label">
          Organization name
          <input className="auth-input" name="name" required maxLength={255} autoComplete="off" placeholder="Your organization's full name" defaultValue={institution.name} />
          <span className="form-hint">The full name people will see. You can change it later.</span>
        </label>
        <label className="auth-label">
          Short name
          <input className="auth-input" name="short_name" maxLength={80} autoComplete="off" placeholder="For example, RMO" defaultValue={institution.short_name ?? ''} />
          <span className="form-hint">Optional. A short form used where space is tight.</span>
        </label>
        <label className="auth-label">
          Contact details
          <textarea className="auth-input config-textarea" name="contact_details" maxLength={2000} autoComplete="off" placeholder="For example, (02) 8888 1234 or records@example.org" defaultValue={institution.contact_details ?? ''} />
          <span className="form-hint">Optional. A phone number, email address or office address.</span>
        </label>

        <details className="config-more">
          <summary>More options</summary>
          <div className="config-more-body">
            <label className="auth-label">
              Kind of organization
              <input className="auth-input" name="facility_type" maxLength={120} autoComplete="off" placeholder="For example, hospital or parish office" defaultValue={institution.facility_type ?? ''} />
              <span className="form-hint">Optional. Helps describe what your organization is.</span>
            </label>
            <label className="auth-label">
              Time zone
              <input className="auth-input" name="timezone" placeholder="For example, Asia/Manila" autoComplete="off" spellCheck={false} aria-describedby="institution-timezone-help" defaultValue={institution.timezone ?? ''} />
              <span className="form-hint" id="institution-timezone-help">Decides the time shown on records. Leave blank to use the default.</span>
            </label>
            <label className="auth-label">
              Is your organization still in use?
              <select className="auth-input" name="status" defaultValue={institution.status}>
                <option value="active">Yes, it is in use</option>
                <option value="inactive">No, it is no longer in use</option>
              </select>
              <span className="form-hint">Choose “no longer in use” only when the whole organization has stopped.</span>
            </label>
            <label className="auth-label">
              Logo
              <input className="auth-input" name="logo" type="file" accept="image/png,image/jpeg,image/webp" />
              <span className="form-hint">Optional. A PNG, JPG or WebP picture up to 2 MB. A square picture works best.</span>
            </label>
            {institution.logo_path && <img className="institution-logo-preview" src={`/api/admin/institution/logo?version=${encodeURIComponent(institution.logo_path)}`} alt="Current organization logo" />}
          </div>
        </details>

        <button className="button button-primary" disabled={busy}>{busy ? 'Saving…' : 'Save organization details'}</button>
      </form>
    </section>

    <section className="panel config-panel institution-profile institution-offices">
      <div className="panel-heading">
        <div>
          <h2>Offices and divisions</h2>
          <p>{units.length === 0 ? 'Nothing added yet.' : `${units.length} ${units.length === 1 ? 'office' : 'offices'}, listed from the top down. An office that reports under another is indented.`}</p>
        </div>
        {units.length > 0 && !adding && <button className="button button-primary" type="button" onClick={() => { setAdding(true); setEditingId(null) }}>Add office</button>}
      </div>

      {adding && <form className="config-form office-form" onSubmit={(event) => submit(event, async (form) => {
        await authRequest('/admin/organizational-units', 'POST', {
          parent_id: value(form, 'parent_id') ? Number(value(form, 'parent_id')) : null,
          name: value(form, 'name'), unit_type: value(form, 'unit_type'),
        })
      }, 'Office added.')}>
        <div className="office-form-grid">
          <label className="auth-label">
            Office name
            <input className="auth-input" name="name" required maxLength={180} autoComplete="off" placeholder="For example, Records Office" />
            <span className="form-hint">The name people use for this office.</span>
          </label>
          <UnitTypeField />
          <label className="auth-label">
            Reports under
            <select className="auth-input" name="parent_id" defaultValue=""><option value="">No office — this is a top-level office</option>{parentOptions(null)}</select>
            <span className="form-hint">Optional. Choose the office this one belongs to.</span>
          </label>
        </div>
        <div className="config-form-actions">
          <button className="button button-primary" disabled={busy}>{busy ? 'Adding…' : 'Add office'}</button>
          <button className="button button-secondary" type="button" disabled={busy} onClick={() => setAdding(false)}>Cancel</button>
        </div>
      </form>}

      {units.length === 0 && !adding ? <div className="institution-empty">
        <strong>No offices or divisions yet</strong>
        <p>Add the offices in your organization, for example “Records Office” or “Nursing Division”. You can add more at any time.</p>
        <button className="button button-primary" type="button" onClick={() => setAdding(true)}>Add your first office</button>
      </div> : <div className="config-list">{rows.map(({ unit, depth }) => editingId === unit.id ? (
        <form className="unit-edit-form" key={unit.id} onSubmit={(event) => submit(event, async (form) => {
          await authRequest(`/admin/organizational-units/${unit.id}`, 'PATCH', {
            parent_id: value(form, 'parent_id') ? Number(value(form, 'parent_id')) : null,
            name: value(form, 'name'), unit_type: value(form, 'unit_type'), is_active: form.get('inactive') !== 'on',
          })
        }, 'Changes saved.')}>
          <label className="auth-label">
            Office name
            <input className="auth-input" name="name" required maxLength={180} autoComplete="off" defaultValue={unit.name} />
          </label>
          <UnitTypeField defaultValue={unit.unit_type} />
          <label className="auth-label">
            Reports under
            <select className="auth-input" name="parent_id" defaultValue={unit.parent_id ?? ''}><option value="">No office — this is a top-level office</option>{parentOptions(unit.id)}</select>
          </label>
          <details className="config-more">
            <summary>More options</summary>
            <div className="config-more-body">
              <label className="config-checkbox"><input type="checkbox" name="inactive" defaultChecked={!unit.is_active} /> This office is no longer in use</label>
            </div>
          </details>
          <div className="config-form-actions">
            <button className="button button-primary" disabled={busy}>{busy ? 'Saving…' : 'Save changes'}</button>
            <button className="button button-secondary" type="button" disabled={busy} onClick={() => setEditingId(null)}>Cancel</button>
          </div>
        </form>
      ) : <div className="config-row office-row" key={unit.id} style={{ paddingInlineStart: `${depth * 22}px` }}>
        <div className="config-row-copy"><strong>{unit.name}</strong><span>{officeSummary(unit)}</span></div>
        <button className="config-edit" type="button" onClick={() => { setEditingId(unit.id); setAdding(false) }}>Edit</button>
      </div>)}</div>}
      <p className="form-hint institution-offices-note">Adding an office here only describes your organization. It does not give anyone approval rights; that is set when you assign roles in “Users &amp; access”.</p>
    </section>
  </div>
}
