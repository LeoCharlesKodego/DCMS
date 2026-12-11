import { useEffect, useId, useRef, useState, type FormEvent } from 'react'
import { ApiError, authRequest, authUpload, type SetupStatus } from './api'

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
  is_committee: boolean
  direct_to_mcc: boolean
  is_active: boolean
}

type HostNetworkChoice = {
  Name: string
  IPAddress: string
  Ssid: string | null
  MediaType: string
  Status: string
  PrefixOrigin: string
  IsWireless: boolean
  IsDynamic: boolean
  IsLoopback: boolean
}

type HostNetworkAssessment = {
  Address: string
  Port: number
  BelongsToHost: boolean
  IsWireless: boolean
  IsDynamic: boolean
  IsLoopback: boolean
  PortAvailable: boolean
  SuggestedPort: number | null
  Warnings: string[]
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
  unit_type: 'Choose the kind of committee, or type your own after choosing “Other…” (80 characters or fewer).',
  parent_id: 'Choose which committee this one reports under, or leave it blank.',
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
  parts.push(unit.parent_name ? `Reports under ${unit.parent_name}` : 'Top-level committee')
  parts.push(unit.is_active ? 'In use' : 'No longer in use')
  return parts.join(' · ')
}

/** The kinds offered in the dropdown; anything else is entered through “Other…”. */
const COMMON_UNIT_TYPES = ['Committee']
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
      Kind of committee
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
        <option value="" disabled>Choose the kind of committee</option>
        {COMMON_UNIT_TYPES.map((type) => <option key={type} value={type}>{type}</option>)}
        <option value={OTHER_UNIT_TYPE}>Other…</option>
      </select>
      <span className="form-hint" id={kindHintId}>Choose the level this committee sits at, or “Other…” to type your own.</span>
    </label>
    {kind === OTHER_UNIT_TYPE && <label className="auth-label" htmlFor={customId}>
      Kind of committee (please specify)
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
        onInvalid={() => setCustomError('Enter the kind of committee, or choose one from the list.')}
        placeholder="Type the kind of committee"
      />
      <span className="form-hint" id={customHintId}>80 characters or fewer.</span>
    </label>}
    {kind === OTHER_UNIT_TYPE && customError && <p className="field-error" id={customErrorId} role="alert">{customError}</p>}
  </>
}

export default function InstitutionConfiguration({ onSetupStatusChange }: { onSetupStatusChange?: (status: SetupStatus) => void }) {
  const [institution, setInstitution] = useState<Institution | null>(null)
  const [setupStatus, setSetupStatus] = useState<SetupStatus | null>(null)
  const [units, setUnits] = useState<Unit[]>([])
  const [editingId, setEditingId] = useState<number | null>(null)
  const [adding, setAdding] = useState(false)
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')
  const [networkChoices, setNetworkChoices] = useState<HostNetworkChoice[]>([])
  const [networkAddress, setNetworkAddress] = useState('')
  const [networkPort, setNetworkPort] = useState('8800')
  const [networkBusy, setNetworkBusy] = useState(false)
  const [networkWarnings, setNetworkWarnings] = useState<string[]>([])
  const [networkSummary, setNetworkSummary] = useState('')
  const [networkError, setNetworkError] = useState('')

  async function load() {
    const [profileResult, unitResult, setupResult] = await Promise.all([
      authRequest('/admin/institution'),
      authRequest('/admin/organizational-units'),
      authRequest('/admin/setup-status'),
    ])
    setInstitution(profileResult.data)
    setUnits(unitResult.data)
    setSetupStatus(setupResult.data)
    onSetupStatusChange?.(setupResult.data)
  }

  async function checkHostNetwork() {
    setNetworkBusy(true)
    setNetworkError('')
    setNetworkWarnings([])
    setNetworkSummary('')
    try {
      const portValue = Number(networkPort)
      if (!Number.isInteger(portValue) || portValue < 1 || portValue > 65535) {
        setNetworkError('Enter a port number between 1 and 65535.')
        return
      }
      const result = await authRequest('/admin/host-network/check', 'POST', { address: networkAddress, port: portValue })
      const assessment = result.data as HostNetworkAssessment
      setNetworkWarnings(assessment.Warnings ?? [])
      const usePort = assessment.PortAvailable ? assessment.Port : assessment.SuggestedPort
      if (assessment.BelongsToHost && usePort) {
        setNetworkSummary(`Give this to IT: open http://${assessment.Address}:${usePort} in a browser on client PCs. The Host PC must stay on and must not sleep.`)
      }
    } catch (reason) {
      setNetworkError(plainError(reason, 'check the network'))
    } finally {
      setNetworkBusy(false)
    }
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
      // Network choices load in the background: the helper can take a few
      // seconds to enumerate adapters and must not block the setup screen.
      try {
        const networkResult = await authRequest('/admin/host-network/choices')
        const choices = (networkResult.data?.choices ?? []) as HostNetworkChoice[]
        if (active) {
          setNetworkChoices(choices)
          const preferred = choices.find((c) => !c.IsLoopback) ?? choices[0]
          if (preferred) setNetworkAddress(preferred.IPAddress)
        }
      } catch {
        if (active) setNetworkError('Network choices could not be read on this Host yet. You can continue setup and check the network again later.')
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
    .map((candidate) => <option key={candidate.id} value={candidate.id}>{candidate.name} · {candidate.unit_type || 'committee'}</option>)

  return <div className="institution-admin">
    <div className="document-config-intro">
      <p>Use this screen to describe your organization and the committees inside it. Start here, then create user accounts.</p>
      <ol className="institution-steps">
        <li><strong>Type your organization’s name</strong> and save it.</li>
        <li><strong>Add your committees</strong>, one at a time.</li>
        <li><strong>Create user accounts</strong> for the people who work in them in “Users &amp; access”.</li>
        <li><strong>Choose this Host’s network</strong> below so other PCs can reach DCMS.</li>
      </ol>
    </div>
    {error && <p className="config-message" role="alert">{error}</p>}
    {success && <p className="config-success" role="status">{success}</p>}

    {setupStatus && <section className="panel config-panel setup-checklist-panel">
      <div className="panel-heading">
        <div><h2>Setup checklist</h2><p>Each item is checked from the data you have saved. When all four are done, setup is marked complete.</p></div>
        <div className="setup-progress"><span>{setupStatus.items.filter((item) => item.done).length}</span> / {setupStatus.items.length}</div>
      </div>
      <ul className="setup-checklist">
        {setupStatus.items.map((item) => (
          <li className={item.done ? 'is-done' : ''} key={item.key}>
            <span className="setup-checklist-mark" aria-hidden="true">{item.done ? '✓' : '–'}</span>
            <span>{item.label}</span>
            <small>{item.done ? 'Done' : 'Not done'}</small>
          </li>
        ))}
      </ul>
      {setupStatus.completed
        ? <p className="config-success" role="status">Setup is complete. Everyone can sign in now.</p>
        : <p className="form-hint">Until all four items are done, only the system administrator can sign in.</p>}
      {setupStatus.database?.location && <p className="form-hint">Database location: <strong>{setupStatus.database.location}</strong> — chosen during installation and shown here for reference only.</p>}
    </section>}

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

    <section className="panel config-panel institution-profile">
      <div className="panel-heading"><div><h2>Network for other PCs</h2><p>Choose the connection this Host will use. Other PCs open the address shown here in their browser.</p></div></div>
      {networkError && <p className="config-message" role="alert">{networkError}</p>}
      <label className="auth-label">
        Connection on this Host
        <select className="auth-input" aria-label="Connection on this Host" value={networkAddress} onChange={(event) => setNetworkAddress(event.target.value)} disabled={networkChoices.length === 0}>
          {networkChoices.length === 0 && <option value="">No connections found yet</option>}
          {networkChoices.map((choice) => {
            const kind = choice.IsLoopback ? 'Loopback' : choice.IsWireless ? 'Wi-Fi' : 'Wired'
            const ssid = choice.IsWireless && choice.Ssid ? ` '${choice.Ssid}'` : ''
            const addressKind = choice.IsDynamic ? 'dynamic (DHCP)' : 'static/reserved'
            return <option key={`${choice.Name}-${choice.IPAddress}`} value={choice.IPAddress}>{`${choice.Name} - ${choice.IPAddress} (${kind}${ssid}, ${addressKind})`}</option>
          })}
        </select>
        <span className="form-hint">Choose the hospital network connection (LAN cable or Wi-Fi). Wired with a reserved/static address is recommended for a Host.</span>
      </label>
      <label className="auth-label">
        Port
        <input className="auth-input" aria-label="Port" inputMode="numeric" value={networkPort} onChange={(event) => setNetworkPort(event.target.value)} />
        <span className="form-hint">Default is 8800. The check tells you if it is already in use and suggests the next free port.</span>
      </label>
      <button className="button button-primary" type="button" disabled={busy || networkBusy || !networkAddress} onClick={() => void checkHostNetwork()}>{networkBusy ? 'Checking…' : 'Check address and port'}</button>
      {networkWarnings.length > 0 && <div className="config-message" role="alert">{networkWarnings.map((warning) => <p key={warning}>{warning}</p>)}</div>}
      {networkSummary && <p className="config-success" role="status">{networkSummary}</p>}
      <p className="form-hint">Checking does not change Windows network settings. The installer applies the chosen address and port to this Host's web server and firewall when services start.</p>
    </section>

    <section className="panel config-panel institution-profile institution-offices">
      <div className="panel-heading">
        <div>
          <h2>Committees</h2>
          <p>{units.length === 0 ? 'Nothing added yet.' : `${units.length} ${units.length === 1 ? 'committee' : 'committees'}, listed from the top down. A committee that reports under another is indented.`}</p>
        </div>
        {units.length > 0 && !adding && <button className="button button-primary" type="button" onClick={() => { setAdding(true); setEditingId(null) }}>Add committee</button>}
      </div>

      {adding && <form className="config-form office-form" onSubmit={(event) => submit(event, async (form) => {
        await authRequest('/admin/organizational-units', 'POST', {
          parent_id: value(form, 'parent_id') ? Number(value(form, 'parent_id')) : null,
          name: value(form, 'name'), unit_type: value(form, 'unit_type'),
          is_committee: form.get('is_committee') === 'on',
          direct_to_mcc: form.get('direct_to_mcc') === 'on',
        })
      }, 'Committee added.')}>
        <div className="office-form-grid">
          <label className="auth-label">
            Committee name
            <input className="auth-input" name="name" required maxLength={180} autoComplete="off" placeholder="For example, Records Committee" />
            <span className="form-hint">The name people use for this committee.</span>
          </label>
          <UnitTypeField />
          <label className="auth-label">
            Reports under
            <select className="auth-input" name="parent_id" defaultValue=""><option value="">No committee — this is a top-level committee</option>{parentOptions(null)}</select>
            <span className="form-hint">Optional. Choose the committee this one belongs to.</span>
          </label>
        </div>
        <div className="config-more">
          <summary>Committee settings</summary>
          <div className="config-more-body">
            <label className="config-checkbox"><input type="checkbox" name="direct_to_mcc" defaultChecked={false} /> May submit directly to MCC</label>
            <span className="form-hint">When enabled, an Owner in this committee may submit documents directly to MCC approval, skipping KMT Format Review and KMT Registration steps. MCC acts as both reviewer and approver for direct-path documents.</span>
          </div>
        </div>
        <div className="config-form-actions">
          <button className="button button-primary" disabled={busy}>{busy ? 'Adding…' : 'Add committee'}</button>
          <button className="button button-secondary" type="button" disabled={busy} onClick={() => setAdding(false)}>Cancel</button>
        </div>
      </form>}

      {units.length === 0 && !adding ? <div className="institution-empty">
        <strong>No committees yet</strong>
        <p>Add the committees in your organization, for example “Records Committee” or “Nursing Committee”. You can add more at any time.</p>
        <button className="button button-primary" type="button" onClick={() => setAdding(true)}>Add your first committee</button>
      </div> : <div className="config-list">{rows.map(({ unit, depth }) => editingId === unit.id ? (
        <form className="unit-edit-form" key={unit.id} onSubmit={(event) => submit(event, async (form) => {
          await authRequest(`/admin/organizational-units/${unit.id}`, 'PATCH', {
            parent_id: value(form, 'parent_id') ? Number(value(form, 'parent_id')) : null,
            name: value(form, 'name'), unit_type: value(form, 'unit_type'), is_active: form.get('inactive') !== 'on',
            direct_to_mcc: form.get('direct_to_mcc') === 'on',
          })
        }, 'Changes saved.')}>
          <label className="auth-label">
            Committee name
            <input className="auth-input" name="name" required maxLength={180} autoComplete="off" defaultValue={unit.name} />
          </label>
          <UnitTypeField defaultValue={unit.unit_type} />
          <label className="auth-label">
            Reports under
            <select className="auth-input" name="parent_id" defaultValue={unit.parent_id ?? ''}><option value="">No committee — this is a top-level committee</option>{parentOptions(unit.id)}</select>
          </label>
          <details className="config-more">
            <summary>More options</summary>
            <div className="config-more-body">
              <label className="config-checkbox"><input type="checkbox" name="direct_to_mcc" defaultChecked={unit.direct_to_mcc} /> May submit directly to MCC</label>
              <label className="config-checkbox"><input type="checkbox" name="inactive" defaultChecked={!unit.is_active} /> This committee is no longer in use</label>
            </div>
          </details>
          <div className="config-form-actions">
            <button className="button button-primary" disabled={busy}>{busy ? 'Saving…' : 'Save changes'}</button>
            <button className="button button-secondary" type="button" disabled={busy} onClick={() => setEditingId(null)}>Cancel</button>
          </div>
        </form>
      ) : <div className="config-row office-row" key={unit.id} style={{ paddingInlineStart: `${depth * 22}px` }}>
        <div className="config-row-copy"><strong>{unit.name}</strong><span>{officeSummary(unit)}{unit.direct_to_mcc ? ' · Direct to MCC: on' : ' · Direct to MCC: off'}</span></div>
        <button className="config-edit" type="button" onClick={() => { setEditingId(unit.id); setAdding(false) }}>Edit</button>
      </div>)}</div>}
      <p className="form-hint institution-offices-note">Adding a committee here only describes your organization. It does not give anyone approval rights; that is set when you assign roles in “Users &amp; access”.</p>
    </section>
  </div>
}
