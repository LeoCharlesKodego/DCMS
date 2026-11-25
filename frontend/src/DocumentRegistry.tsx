import { Fragment, useEffect, useMemo, useState, type FormEvent } from 'react'
import { ApiError, authRequest, authUpload, firstFieldErrors, uploadLimitLabel } from './api'

type DocumentRow = {
  id: number; title: string; document_type: string | null; category: string | null
  owner: string | null; owning_unit: string | null; base_code: string | null
  display_code: string | null; revision_label: string; status: string
  owning_unit_id: number; versions: VersionRow[]
  audit_events: { id: number; event_type: string; target_type: string; from_state: string | null; to_state: string | null; actor: string | null; reason: string | null; occurred_at: string | null }[]
  effective_date: string | null; retention_years: number | null; remarks: string | null
}
type VersionRow = {
  id: number; revision_label: string; status: string; change_summary: string | null; proposed_effective_date: string | null; effective_date: string | null
  created_at: string | null; available_actions: string[]; lifecycle_note: string | null; files: { id: number; original_filename: string; media_type: string; byte_size: number; sha256: string; uploaded_at: string | null; is_current: boolean; validation_runs?: { run_number: number; status: string; code_source: string | null; extracted_code: string | null; findings: { rule: string; result: string; detail?: unknown }[] }[] }[]
  workflow: { step: string | null; step_no: number | null; label: string | null; action_type: string | null; decisions: string[]; can_decide: boolean; waiting_on: string | null; pass_no: number; completed: boolean }
  decision_reason?: string | null
  return_reason: { decision_type: string; label: string; step_no: number | null; step_label: string | null; reason: string | null; decided_at: string | null; actor: string | null } | null
  distributions: { id: number; issued_at: string | null; issued_by: string | null; targets: string[]; recipients: { id: number; user_id: number; name: string; acknowledgment_required: boolean; status: string; due_at: string | null; acknowledged_at: string | null; acknowledged_by: string | null; can_acknowledge: boolean; can_exempt: boolean }[] }[]
}
type Option = { id: number; name: string; unit_type?: string; parent_service_id?: number; code?: string; source_group?: string }
type RegistryData = {
  data: DocumentRow[]; can_assign_code: boolean; can_distribute: boolean; can_view_master_code_register: boolean; create_units: Option[]
  document_types: Option[]; categories: Option[]
}
type CodeData = { services: Option[]; section_units: Option[]; document_types: Option[] }
type DistributionTargetOption = { target_type: 'organizational_unit' | 'role' | 'user'; id: number; label: string }
type MasterEntry = { id: number; base_code: string; sequence_number: number; requested_at: string; assigned_at: string; document: { title: string; current_revision_label: string; owning_unit: { name: string } }; service_component: Option; section_component: Option; unit_component: Option | null; document_type_component: Option; assigned_by: { name: string } }

export type RegistryView = 'registry' | 'workflows' | 'tasks'

const VIEW_COPY: Record<RegistryView, { loading: string; heading: string; description: string; empty: string; caption: string }> = {
  registry: {
    loading: 'Loading document register…',
    heading: 'Document Control Register',
    description: 'Documents visible within your assigned role and unit scope.',
    empty: 'No documents recorded in your scope yet.',
    caption: 'Document control register — documents visible within your assigned role and unit scope.',
  },
  workflows: {
    loading: 'Loading review tasks…',
    heading: 'Approval workflow',
    description: 'Documents waiting for your decision in the fixed five-step approval workflow.',
    empty: 'No workflow decisions are waiting for your role.',
    caption: 'Approval workflow — documents waiting for your decision in the fixed five-step approval workflow.',
  },
  tasks: {
    loading: 'Loading your tasks…',
    heading: 'My tasks',
    description: 'Documents with a workflow decision or lifecycle action waiting for your active role and unit scope.',
    empty: 'No tasks are waiting for you right now.',
    caption: 'My tasks — documents with a workflow decision or lifecycle action waiting for your active role and unit scope.',
  },
}

const WORKFLOW_STEPS = [
  { number: 1, label: 'Owner: Creation / Revision' },
  { number: 2, label: 'Division: Review' },
  { number: 3, label: 'KMT: Format Review' },
  { number: 4, label: 'MCC: Approval' },
  { number: 5, label: 'KMT: Registration and Archiving' },
]

/** The decision wording the ONP flow diagram uses, per step. */
const DECISION_LABELS: Record<string, Record<string, string>> = {
  division_head_review: { reviewed: 'Forward to KMT', returned_for_revision: 'Return to Owner' },
  kmt_verification: { verified: 'Accepted', returned_for_revision: 'Corrections needed' },
  mcc_approval: { approved: 'Approved', returned_for_revision: 'Returned', rejected: 'Rejected' },
}

function decisionLabel(step: string | null, decision: string) {
  const label = step === null ? undefined : DECISION_LABELS[step]?.[decision]

  return label ?? readableStatus(decision)
}

const NEGATIVE_DECISIONS = new Set(['returned_for_revision', 'rejected'])

export default function DocumentRegistry({ view = 'registry' }: { view?: RegistryView }) {
  const copy = VIEW_COPY[view]
  const [registry, setRegistry] = useState<RegistryData | null>(null)
  const [codes, setCodes] = useState<CodeData | null>(null)
  const [masterEntries, setMasterEntries] = useState<MasterEntry[] | null>(null)
  const [distributionTargets, setDistributionTargets] = useState<DistributionTargetOption[] | null>(null)
  const [serviceId, setServiceId] = useState('')
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [busy, setBusy] = useState(false)
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({})
  const [accessDenied, setAccessDenied] = useState(false)
  const [decisionError, setDecisionError] = useState<{ versionId: number; message: string } | null>(null)
  const [titleSizePt, setTitleSizePt] = useState<number | null>(null)
  const [titleSettingHistory, setTitleSettingHistory] = useState<{ old_value: string | null; new_value: string; changed_by: string; changed_at: string }[]>([])

  function clearFieldError(name: string) {
    setFieldErrors((current) => {
      if (!current[name]) return current
      const next = { ...current }
      delete next[name]
      return next
    })
  }

  function fieldErrorProps(name: string) {
    return {
      'aria-invalid': fieldErrors[name] ? true : undefined,
      'aria-describedby': fieldErrors[name] ? `register-${name}-error` : undefined,
    } as const
  }

  async function refresh() {
    const result = await authRequest('/documents') as RegistryData
    setRegistry(result)
    if (result.can_assign_code) {
      const settings = await authRequest('/configuration/phase4b-settings')
      setTitleSizePt(settings.title_size_pt)
      setTitleSettingHistory(settings.history ?? [])
    }
  }

  async function saveTitleSize(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); setBusy(true); setError(''); setNotice('')
    try {
      const result = await authRequest('/configuration/phase4b-title-size', 'PUT', { title_size_pt: titleSizePt })
      setTitleSizePt(result.title_size_pt)
      const settings = await authRequest('/configuration/phase4b-settings')
      setTitleSettingHistory(settings.history ?? [])
      setNotice('Title-size setting saved with version history.')
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not save title-size setting.') }
    finally { setBusy(false) }
  }

  useEffect(() => {
    let active = true
    void (async () => {
      try {
        await refresh()
      } catch (reason) {
        if (!active) return
        // A 403 is a scope decision, not a failure: state it plainly.
        if (reason instanceof ApiError && reason.status === 403) setAccessDenied(true)
        else setError(reason instanceof Error ? reason.message : 'Could not load documents.')
      }
    })()

    return () => { active = false }
  }, [])

  const scopedCodes = useMemo(() => codes?.section_units.filter((item) => item.parent_service_id === Number(serviceId)) ?? [], [codes, serviceId])

  async function createDocument(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); setBusy(true); setError(''); setNotice(''); setFieldErrors({})
    const formElement = event.currentTarget
    const form = new FormData(formElement)
    try {
      await authRequest('/documents', 'POST', {
        title: String(form.get('title') ?? ''), document_type_id: Number(form.get('document_type_id')),
        category_id: form.get('category_id') ? Number(form.get('category_id')) : null,
        owning_unit_id: Number(form.get('owning_unit_id')),
        retention_years: form.get('retention_years') ? Number(form.get('retention_years')) : null,
        remarks: String(form.get('remarks') || '') || null,
      })
      formElement.reset(); await refresh(); setNotice('Document request added to the register, awaiting code assignment.')
    } catch (reason) {
      // Server validation messages are keyed by field, so each one is shown under
      // the control it belongs to instead of only in the panel message.
      const errors = firstFieldErrors(reason)
      if (Object.keys(errors).length > 0) setFieldErrors(errors)
      else setError(reason instanceof Error ? reason.message : 'Could not create the document request.')
    }
    finally { setBusy(false) }
  }

  async function assignCode(event: FormEvent<HTMLFormElement>, documentId: number) {
    event.preventDefault(); setBusy(true); setError(''); setNotice('')
    const form = new FormData(event.currentTarget)
    try {
      await authRequest(`/documents/${documentId}/assign-code`, 'POST', {
        service_component_id: Number(form.get('service_component_id')),
        section_component_id: Number(form.get('section_component_id')),
        unit_component_id: form.get('unit_component_id') ? Number(form.get('unit_component_id')) : null,
        document_type_component_id: Number(form.get('document_type_component_id')),
      })
      await refresh(); setNotice('Official code assigned and added to the Master Code Register.')
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not assign the code.') }
    finally { setBusy(false) }
  }

  async function loadCodeLists() {
    try { setCodes(await authRequest('/documents/code-components') as CodeData) }
    catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not load official code lists.') }
  }

  async function loadMasterRegister() {
    try { const result = await authRequest('/master-code-register') as { data: MasterEntry[] }; setMasterEntries(result.data) }
    catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not load the Master Code Register.') }
  }

  async function loadDistributionTargets() {
    try {
      const result = await authRequest('/distribution/target-options') as { targets: DistributionTargetOption[] }
      setDistributionTargets(result.targets)
      setError('')
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not load distribution targets.') }
  }

  async function uploadVersion(event: FormEvent<HTMLFormElement>, document: DocumentRow) {
    event.preventDefault(); setBusy(true); setError(''); setNotice('')
    const form = new FormData(event.currentTarget)
    try {
      await authUpload(`/documents/${document.id}/versions`, form)
      await refresh(); setNotice('Draft version and file hashes were saved in private storage.')
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not store the document version.') }
    finally { setBusy(false) }
  }

  async function replaceFiles(event: FormEvent<HTMLFormElement>, document: DocumentRow, version: VersionRow) {
    event.preventDefault(); setBusy(true); setError(''); setNotice('')
    const form = new FormData(event.currentTarget)
    try {
      await authUpload(`/documents/${document.id}/versions/${version.id}/files`, form)
      await refresh(); setNotice(`Replacement files saved for revision ${version.revision_label}; checks reran and prior findings remain in history.`)
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not replace the current files.') }
    finally { setBusy(false) }
  }

  async function lifecycleAction(event: FormEvent<HTMLFormElement>, document: DocumentRow, version: VersionRow) {
    event.preventDefault(); setBusy(true); setError(''); setNotice('')
    const form = new FormData(event.currentTarget)
    const action = String(form.get('action') ?? '')
    try {
      await authRequest(`/documents/${document.id}/versions/${version.id}/actions`, 'POST', {
        action,
        reason: String(form.get('reason') || '') || null,
        effective_date: String(form.get('effective_date') || '') || null,
      })
      await refresh(); setNotice(`Recorded ${action.replaceAll('_', ' ')} for revision ${version.revision_label}.`)
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not record the lifecycle action.') }
    finally { setBusy(false) }
  }

  async function workflowDecision(event: FormEvent<HTMLFormElement>, document: DocumentRow, version: VersionRow) {
    event.preventDefault(); setBusy(true); setError(''); setNotice('')
    const form = new FormData(event.currentTarget)
    const submitter = (event.nativeEvent as SubmitEvent).submitter as HTMLButtonElement | null
    const decisionType = submitter?.value ?? ''
    setDecisionError(null)
    const comment = String(form.get('comment') ?? '').trim()
    const label = decisionLabel(version.workflow.step, decisionType)
    if (NEGATIVE_DECISIONS.has(decisionType) && !comment) {
      const message = `A reason is required to record ${label}.`
      setDecisionError({ versionId: version.id, message })
      setError(message)
      setBusy(false)
      return
    }
    try {
      await authRequest(`/documents/${document.id}/versions/${version.id}/workflow-decisions`, 'POST', { decision_type: decisionType, comment: comment || null })
      await refresh(); setNotice(`Recorded ${label} for revision ${version.revision_label} of ${document.title}.`)
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not record the workflow decision.') }
    finally { setBusy(false) }
  }

  async function issueDistribution(event: FormEvent<HTMLFormElement>, document: DocumentRow, version: VersionRow) {
    event.preventDefault(); setBusy(true); setError(''); setNotice('')
    const form = new FormData(event.currentTarget)
    const targets = form.getAll('targets').map((value) => {
      const [target_type, target_id] = String(value).split(':')
      return { target_type, target_id: Number(target_id) }
    })
    try {
      await authRequest(`/documents/${document.id}/versions/${version.id}/distributions`, 'POST', {
        acknowledgment_required: form.get('acknowledgment_required') === 'on',
        due_at: String(form.get('due_at') || '') || null,
        targets,
      })
      await refresh(); setNotice(`Distributed revision ${version.revision_label} of ${document.title} to ${targets.length} target(s).`)
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not issue the distribution.') }
    finally { setBusy(false) }
  }

  async function acknowledgeDistribution(recipientId: number, document: DocumentRow, version: VersionRow) {
    setBusy(true); setError(''); setNotice('')
    try {
      await authRequest(`/distribution-recipients/${recipientId}/acknowledge`, 'POST', {})
      await refresh(); setNotice(`Acknowledged receipt of revision ${version.revision_label} of ${document.title}.`)
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not acknowledge receipt.') }
    finally { setBusy(false) }
  }

  async function exemptDistribution(event: FormEvent<HTMLFormElement>, recipientId: number, document: DocumentRow, version: VersionRow) {
    event.preventDefault(); setBusy(true); setError(''); setNotice('')
    const form = new FormData(event.currentTarget)
    try {
      await authRequest(`/distribution-recipients/${recipientId}/exempt`, 'POST', { reason: String(form.get('reason') ?? '').trim() })
      await refresh(); setNotice(`Exempted one recipient from acknowledgment for revision ${version.revision_label} of ${document.title}.`)
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not exempt acknowledgment.') }
    finally { setBusy(false) }
  }

  const [expandedId, setExpandedId] = useState<number | null>(null)
  const isRegister = view === 'registry'
  if (accessDenied) return <section className="panel registry-panel"><h2>Document registry</h2><p className="registry-empty">You don’t have access to the document registry.</p></section>
  // A document belongs on the review screen when the viewer can decide the current
  // step or confirm release. Release is step 5 of the same workflow, not a decision.
  const openForViewer = (version: VersionRow) => version.workflow.can_decide || version.available_actions.includes('release')
  const rows = view === 'workflows'
    ? (registry?.data.filter((document) => document.versions.some(openForViewer)) ?? [])
    : view === 'tasks'
      // A task is either a decision offered here or a lifecycle action the viewer can record.
      ? (registry?.data.filter((document) => document.versions.some((version) => openForViewer(version) || version.available_actions.length > 0)) ?? [])
      : (registry?.data ?? [])

  if (!registry && !error) return <section className="panel registry-panel" aria-busy="true"><p>{copy.loading}</p></section>

  function renderDetails(document: DocumentRow) {
    const canEditUnit = registry!.create_units.some((unit) => unit.id === document.owning_unit_id)
    const canUpload = canEditUnit
      && (document.versions.length === 0 || document.versions[document.versions.length - 1]?.status === 'released')

    return <div className="registry-detail">
      <div className="registry-detail-head">
        <h3>Versions and actions</h3>
        <p>{document.display_code ?? 'Awaiting official code'} · {document.versions.length === 0 ? 'No versions recorded yet.' : `${document.versions.length} recorded version${document.versions.length === 1 ? '' : 's'}.`}</p>
      </div>
      {document.versions.map((version) => <article className="version-card" key={version.id}>
        <div className="version-head">
          <strong>Revision {version.revision_label}</strong>
          <span className={`stamp stamp-${statusTone(version.status)}`}>{readableStatus(version.status)}</span>
        </div>
        <small>{version.effective_date ? `Effective ${version.effective_date}` : 'No effective date recorded'}</small>
        {version.change_summary && <p>{version.change_summary}</p>}
        {version.lifecycle_note && <small className="lifecycle-note">{version.lifecycle_note}</small>}
        {(version.workflow.step_no !== null || version.status === 'returned_for_revision') && <WorkflowProgress version={version} />}
        {version.return_reason && <section className="panel return-reason" aria-labelledby={`return-${version.id}`}>
          <h4 id={`return-${version.id}`}>{version.return_reason.label}</h4>
          <p>{version.return_reason.reason ?? 'No reason was recorded.'}</p>
          <small>{version.return_reason.step_label ? `${version.return_reason.step_label} · ` : ''}{version.return_reason.actor ?? 'Recorded'}{version.return_reason.decided_at ? ` · ${new Date(version.return_reason.decided_at).toLocaleString()}` : ''} · Revise the file and submit this version again.</small>
        </section>}

        {(() => {
          const decisionVersions = document.versions.filter((item) => item.workflow.can_decide || item.decision_reason)
          if (!decisionVersions.length) return null
          return <section className="panel decision-panel" aria-labelledby={`decision-${document.id}`}>
            <div className="panel-heading"><div><h2 id={`decision-${document.id}`}>Your decision</h2><p>Steps 2 to 4 of the fixed approval workflow, when your active role and unit scope allow a decision.</p></div></div>
            {decisionVersions.map((decisionVersion) => {
              const state = decisionVersion.workflow
              if (!state.can_decide || !state.decisions.length) {
                return <p className="decision-reason" key={decisionVersion.id}>{decisionVersion.decision_reason ?? 'No approval decision is waiting for you on this document.'}</p>
              }
              const reasonOptions = state.decisions.filter((decision) => NEGATIVE_DECISIONS.has(decision)).map((decision) => decisionLabel(state.step, decision))
              return <form key={decisionVersion.id} className="decision-form" onSubmit={(event) => workflowDecision(event, document, decisionVersion)}>
                <p><strong>{state.label}</strong> is waiting for you on revision {decisionVersion.revision_label}.</p>
                <small>{state.waiting_on}{state.pass_no > 1 ? ` · Review pass ${state.pass_no}` : ''}</small>
                <label>Reason<textarea name="comment" rows={3} maxLength={4000} placeholder="Write the reason when correcting or rejecting this version" aria-invalid={decisionError?.versionId === decisionVersion.id ? true : undefined} aria-describedby={decisionError?.versionId === decisionVersion.id ? `decision-${decisionVersion.id}-help decision-${decisionVersion.id}-error` : `decision-${decisionVersion.id}-help`} /></label>
                <p className="form-hint" id={`decision-${decisionVersion.id}-help`}>A written reason is required for {reasonOptions.join(' or ')}.</p>
                {decisionError?.versionId === decisionVersion.id && <p className="field-error" id={`decision-${decisionVersion.id}-error`} role="alert">{decisionError.message}</p>}
                <div className="decision-actions">{state.decisions.map((decision) => <button key={decision} className={`button ${NEGATIVE_DECISIONS.has(decision) ? 'button-secondary' : 'button-primary'}`} type="submit" name="decision_type" value={decision} disabled={busy}>{busy ? 'Recording…' : decisionLabel(state.step, decision)}</button>)}</div>
              </form>
            })}
          </section>
        })()}

        {!!version.distributions.length && <div className="lifecycle-actions"><h4>Distribution history</h4>{version.distributions.map((distribution) => <article className="detail-record" key={distribution.id}><div><strong>Issued {distribution.issued_at ? new Date(distribution.issued_at).toLocaleString() : ''}</strong><small>By {distribution.issued_by ?? 'KMT'}{distribution.targets.length ? ` · ${distribution.targets.join(', ')}` : ''}</small>{distribution.recipients.map((recipient) => <div key={recipient.id}><span>{recipient.name}: {readableStatus(recipient.status)}</span>{recipient.due_at && <small> · due {recipient.due_at}</small>}{recipient.acknowledged_at && <small> · acknowledged {new Date(recipient.acknowledged_at).toLocaleString()}</small>}{recipient.can_acknowledge && <button className="button button-secondary" type="button" disabled={busy} onClick={() => acknowledgeDistribution(recipient.id, document, version)}>{busy ? 'Acknowledging…' : 'Acknowledge receipt'}</button>}{recipient.can_exempt && <form onSubmit={(event) => exemptDistribution(event, recipient.id, document, version)}><label>Exemption reason<textarea name="reason" rows={2} required maxLength={4000} aria-describedby={`exempt-${recipient.id}-help`} /></label><p className="form-hint" id={`exempt-${recipient.id}-help`}>{'The reason is recorded in the distribution history.'}</p><button className="button button-secondary" disabled={busy}>{busy ? 'Exempting…' : 'Exempt this recipient'}</button></form>}</div>)}</div></article>)}</div>}

        {registry!.can_distribute && version.status === 'released' && <div className="lifecycle-actions"><button className="button button-secondary" type="button" disabled={busy} onClick={loadDistributionTargets}>Prepare distribution</button>{distributionTargets && <form onSubmit={(event) => issueDistribution(event, document, version)}><label>Targets<select name="targets" required multiple size={5} aria-describedby={`distribution-${version.id}-help`}>{distributionTargets.map((target) => <option key={`${target.target_type}:${target.id}`} value={`${target.target_type}:${target.id}`}>{target.target_type.replaceAll('_', ' ')} · {target.label}</option>)}</select></label><p className="form-hint" id={`distribution-${version.id}-help`}>{'Choose one or more units, roles, or individual recipients.'}</p><label><input type="checkbox" name="acknowledgment_required" defaultChecked /> Require recipient acknowledgment</label><label>Optional acknowledgment due date<input name="due_at" type="date" autoComplete="off" /></label><button className="button button-primary" disabled={busy}>{busy ? 'Issuing…' : 'Issue exact-version distribution'}</button></form>}</div>}


        {version.files.map((file) => <a key={file.id} href={`/api/document-files/${file.id}/download`}>{file.original_filename}<small>{(file.byte_size / 1048576).toFixed(2)} MiB · SHA-256 {file.sha256}</small></a>)}
        {canEditUnit && (version.status === 'draft' || version.status === 'returned_for_revision' || version.status === 'in_review') && <details className="version-upload"><summary>Replace current files and rerun checks</summary><form onSubmit={(event) => replaceFiles(event, document, version)} encType="multipart/form-data"><label>Corrected files (PDF, DOCX, XLSX, JPEG, PNG; up to {uploadLimitLabel} each)<input type="file" name="files[]" multiple required accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png" /></label><button className="button button-primary" disabled={busy}>Replace current file set</button></form></details>}
        {!!version.available_actions.length && <div className="lifecycle-actions">{version.available_actions.map((action) => <form key={action} onSubmit={(event) => lifecycleAction(event, document, version)}><input type="hidden" name="action" value={action} />{action === 'return_for_revision' && <><textarea name="reason" rows={2} required placeholder="Reason for return" aria-describedby={`lifecycle-${version.id}-${action}-help`} /><p className="form-hint" id={`lifecycle-${version.id}-${action}-help`}>{'The reason is recorded against this version.'}</p></>}{(action === 'propose_effective_date' || action === 'confirm_effective_date') && <label>{action === 'propose_effective_date' ? 'Proposed effective date' : 'Confirm proposed effective date'}<input name="effective_date" type="date" required defaultValue={action === 'confirm_effective_date' ? version.proposed_effective_date ?? '' : ''} /></label>}<button className="button button-secondary" disabled={busy}>{busy ? 'Recording…' : action.replaceAll('_', ' ')}</button></form>)}</div>}
      </article>)}

      <div className="registry-detail-forms">
        {canUpload && <details className="version-upload"><summary>{document.versions.length ? 'Upload revision' : 'Upload first draft'}</summary><form onSubmit={(event) => uploadVersion(event, document)} encType="multipart/form-data">
          {document.versions.length > 0 && <><label>Revision type<select name="revision_kind" required defaultValue=""><option value="" disabled>Select revision type</option><option value="minor">Minor (+0.1)</option><option value="major">Major (next .0)</option></select></label><label>Change summary<textarea name="change_summary" rows={2} required maxLength={4000} /></label></>}
          <label>Files (PDF, DOCX, XLSX, JPEG, PNG; up to {uploadLimitLabel} each)<input type="file" name="files[]" multiple required accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png" /></label>
          <button className="button button-primary" disabled={busy}>{busy ? 'Saving draft…' : 'Save draft version'}</button>
        </form></details>}

        {registry!.can_assign_code && document.status === 'pending_code' && codes && <details className="code-assignment"><summary>Assign official code</summary><form onSubmit={(event) => assignCode(event, document.id)}>
          <label>Service<select name="service_component_id" required value={serviceId} onChange={(event) => setServiceId(event.target.value)}><option value="">Select service</option>{codes.services.map((item) => <option key={item.id} value={item.id}>{item.code} — {item.name}</option>)}</select></label>
          <label>Section<select name="section_component_id" required defaultValue=""><option value="">Select section</option>{scopedCodes.map((item) => <option key={item.id} value={item.id}>{item.code} — {item.name}</option>)}</select></label>
          <label>Unit (optional)<select name="unit_component_id" defaultValue=""><option value="">None</option>{scopedCodes.map((item) => <option key={item.id} value={item.id}>{item.code} — {item.name}</option>)}</select></label>
          <label>Code document type<select name="document_type_component_id" required defaultValue=""><option value="">Select official type</option>{codes.document_types.map((item) => <option key={item.id} value={item.id}>{item.code} — {item.name}</option>)}</select></label>
          <button className="button button-primary" disabled={busy}>{busy ? 'Assigning code…' : 'Assign code'}</button>
        </form></details>}
      </div>
    </div>
  }

  return <div className="registry-layout">
    {error && <p className="registry-message registry-error" role="alert">{error}</p>}
    {notice && <p className="registry-message registry-success" role="status">{notice}</p>}

    {isRegister && !!registry?.create_units.length && <form className="panel registry-create" onSubmit={createDocument}>
      <div className="panel-heading"><div><h2>Register a document</h2><p>Requests begin at revision 1.0 and await official code assignment.</p></div></div>
      <label>Document title<input name="title" required maxLength={500} autoComplete="off" {...fieldErrorProps('title')} onChange={() => clearFieldError('title')} />{fieldError(fieldErrors, 'title')}</label>
      <div className="registry-form-grid">
        <label>Document type<select name="document_type_id" required defaultValue="" {...fieldErrorProps('document_type_id')} onChange={() => clearFieldError('document_type_id')}><option value="" disabled>Select type</option>{registry.document_types.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select>{fieldError(fieldErrors, 'document_type_id')}</label>
        <label>Category<select name="category_id" defaultValue="" {...fieldErrorProps('category_id')} onChange={() => clearFieldError('category_id')}><option value="">No category</option>{registry.categories.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select>{fieldError(fieldErrors, 'category_id')}</label>
        <label>Owning unit<select name="owning_unit_id" required defaultValue="" {...fieldErrorProps('owning_unit_id')} onChange={() => clearFieldError('owning_unit_id')}><option value="" disabled>Select unit</option>{registry.create_units.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select>{fieldError(fieldErrors, 'owning_unit_id')}</label>
        <label>Retention period (years)<input name="retention_years" type="number" min="0" max="65535" inputMode="numeric" autoComplete="off" {...fieldErrorProps('retention_years')} onChange={() => clearFieldError('retention_years')} />{fieldError(fieldErrors, 'retention_years')}</label>
      </div>
      <label>Remarks<textarea name="remarks" rows={2} maxLength={4000} autoComplete="off" {...fieldErrorProps('remarks')} onChange={() => clearFieldError('remarks')} />{fieldError(fieldErrors, 'remarks')}</label>
      <button className="button button-primary" disabled={busy}>{busy ? 'Adding…' : 'Add to register'}</button>
    </form>}

    <section className="panel registry-panel">
      <div className="panel-heading"><div><h2>{copy.heading}</h2><p>{copy.description}</p></div>
        {isRegister && <div className="registry-actions">
          {registry?.can_view_master_code_register && <button className="button button-secondary" type="button" onClick={loadMasterRegister}>View Master Code Register</button>}
          {registry?.can_assign_code && <button className="button button-secondary" type="button" onClick={loadCodeLists}>Load official code lists</button>}
        </div>}
      </div>
      {isRegister && registry?.can_assign_code && titleSizePt !== null && <form className="lifecycle-actions" onSubmit={(event) => void saveTitleSize(event)}><label>KMT title-size default (pt)<input type="number" min="1" max="200" inputMode="numeric" value={titleSizePt} onChange={(event) => setTitleSizePt(Number(event.target.value))} required /></label><button className="button button-secondary" disabled={busy}>{busy ? 'Saving…' : 'Save setting'}</button><details><summary>Setting version history</summary><ul>{titleSettingHistory.map((entry, index) => <li key={`${entry.changed_at}-${index}`}>{entry.old_value ?? 'unset'} → {entry.new_value} pt · {entry.changed_by} · {new Date(entry.changed_at).toLocaleString()}</li>)}</ul></details></form>}

      {!rows.length ? <div className="registry-empty">{copy.empty}</div> : <div className="registry-table-wrap" role="region" tabIndex={0} aria-labelledby="registry-table-caption">
        <table className="registry-table">
          <caption className="sr-only" id="registry-table-caption">{copy.caption}</caption>
          <colgroup><col className="col-code" /><col className="col-title" /><col className="col-owner" /><col className="col-status" /><col className="col-date" /><col className="col-actions" /></colgroup>
          <thead><tr><th scope="col">Code / revision</th><th scope="col">Title</th><th scope="col">Owner / unit</th><th scope="col">Status</th><th scope="col" className="is-date">Effective</th><th scope="col"><span className="sr-only">Row actions</span></th></tr></thead>
          <tbody>
            {rows.map((document) => {
              const latest = document.versions[document.versions.length - 1]
              const open = expandedId === document.id
              return <Fragment key={document.id}>
                <tr>
                  <th scope="row" className="registry-code"><strong>{document.display_code ?? 'Awaiting code'}</strong><small>Rev {latest?.revision_label ?? '—'}</small></th>
                  <td>{document.title}<small>{document.document_type ?? 'Type not recorded'}{document.category ? ` · ${document.category}` : ''}</small></td>
                  <td>{document.owner ?? 'Owner not recorded'}<small>{document.owning_unit ?? 'No owning unit recorded'}</small></td>
                  <td><span className={`stamp stamp-${statusTone(document.status)}`}>{readableStatus(document.status)}</span></td>
                  <td className="is-date">{document.effective_date ?? '—'}</td>
                  <td className="registry-row-actions"><button className="button button-secondary" type="button" aria-expanded={open} aria-controls={`document-detail-${document.id}`} onClick={() => setExpandedId(open ? null : document.id)}>{open ? 'Hide details' : 'Details'}</button></td>
                </tr>
                {open && <tr className="registry-detail-row"><td colSpan={6} id={`document-detail-${document.id}`}>{renderDetails(document)}</td></tr>}
              </Fragment>
            })}
          </tbody>
        </table>
      </div>}
    </section>

    {isRegister && registry?.data.some((document) => document.versions.some((version) => version.files.some((file) => file.validation_runs?.length))) && <section className="panel registry-panel"><div className="panel-heading"><div><h2>Submission check results</h2><p>Automatic findings are tied to each exact uploaded file and validation run.</p></div></div>{registry.data.flatMap((document) => document.versions.flatMap((version) => version.files.flatMap((file) => (file.validation_runs ?? []).map((run) => <article className="detail-record check-run" key={`${file.id}-${run.run_number}`}><div className="check-run-head"><strong>{document.title} · Rev {version.revision_label} · {file.original_filename}</strong><small>Run {run.run_number}: {readableStatus(run.status)}{run.code_source ? ` · code ${run.code_source}` : ''}{run.extracted_code ? ` · ${run.extracted_code}` : ''}</small></div><ul className="check-findings">{run.findings.map((finding, index) => { const detail = formatFindingDetail(finding.rule, finding.detail); return <li className="check-finding" key={`${finding.rule}-${index}`}><span className="check-finding-name">{readableStatus(finding.rule.replaceAll('_', ' '))}</span><span className={`stamp stamp-${findingTone(finding.result)}`}>{readableStatus(finding.result)}</span>{detail && <span className="check-finding-detail">{detail}</span>}</li> })}</ul></article>))))}</section>}
    {isRegister && !!registry?.data.some((document) => document.audit_events.length > 0) && <section className="panel registry-panel"><div className="panel-heading"><div><h2>Audit history</h2><p>Recorded actions for documents visible within your scope.</p></div></div><div className="audit-timeline">{registry.data.flatMap((document) => document.audit_events.map((event) => ({ ...event, documentTitle: document.title, code: document.display_code }))).map((event) => <article key={event.id} className="audit-event"><span className="audit-event-mark" /><div><strong>{event.event_type.replaceAll('.', ' ').replaceAll('_', ' ')}</strong><p>{event.documentTitle}{event.code ? ` · ${event.code}` : ''}</p>{event.from_state && event.to_state && <small>{event.from_state.replaceAll('_', ' ')} → {event.to_state.replaceAll('_', ' ')}</small>}{event.reason && <small>{event.reason}</small>}</div><time>{event.occurred_at ? new Date(event.occurred_at).toLocaleString() : ''}<small>{event.actor ?? 'System'}</small></time></article>)}</div></section>}
    {isRegister && masterEntries && <section className="panel registry-panel"><div className="panel-heading"><div><h2>Master Code Register</h2><p>Official code assignments maintained separately from document metadata.</p></div></div>
      <div className="registry-table-wrap"><table className="registry-table"><thead><tr><th>Base code</th><th>Components</th><th>Document</th><th>Requested</th><th>Assigned by / date</th></tr></thead><tbody>{masterEntries.map((entry) => <tr key={entry.id}><td><strong>{entry.base_code}</strong><small>Rev {entry.document.current_revision_label}</small></td><td>{[entry.service_component, entry.section_component, entry.unit_component, entry.document_type_component].filter(Boolean).map((item) => item!.code).join(' / ')}</td><td>{entry.document.title}<small>{entry.document.owning_unit.name}</small></td><td>{new Date(entry.requested_at).toLocaleDateString()}</td><td>{entry.assigned_by.name}<small>{new Date(entry.assigned_at).toLocaleDateString()}</small></td></tr>)}</tbody></table></div>
    </section>}
  </div>
}

/** The fixed five-step chain, with the step this version is waiting on highlighted. */
function WorkflowProgress({ version }: { version: VersionRow }) {
  const current = version.workflow.step_no

  return <section className="workflow-progress" aria-label={`Approval workflow progress, pass ${version.workflow.pass_no}`}>
    <p className="workflow-progress-meta">{version.workflow.pass_no > 1 ? `Review pass ${version.workflow.pass_no}` : 'First review pass'}{version.workflow.label ? ` · Current step: ${version.workflow.label}` : version.status === 'returned_for_revision' ? ' · Returned to the Process Owner' : ''}</p>
    <ol>
      {WORKFLOW_STEPS.map((step) => {
        const state = current === null ? '' : step.number < current ? 'is-done' : step.number === current ? 'is-current' : ''
        return <li key={step.number} className={state} aria-current={step.number === current ? 'step' : undefined}>
          <span className="workflow-step-number">{step.number}</span>
          <span className="workflow-step-label">{step.label}</span>
          {step.number === current && <small>Current step</small>}
        </li>
      })}
    </ol>
  </section>
}

function fieldError(errors: Record<string, string>, name: string) {
  const message = errors[name]
  if (!message) return null

  return <p className="field-error" id={`register-${name}-error`} role="alert">{message}</p>
}

function readableStatus(value: string) {
  const text = value.replaceAll('_', ' ')
  return text.charAt(0).toUpperCase() + text.slice(1)
}

/** Turns validation details into plain text: no raw JSON ever reaches the page. */
function formatFindingDetail(rule: string, detail: unknown): string {
  if (detail === null || detail === undefined || detail === '') return ''
  if (rule === 'size' && typeof detail === 'number') return `${detail.toLocaleString()} bytes`
  if (typeof detail === 'object' && !Array.isArray(detail)) {
    const text = Object.entries(detail as Record<string, unknown>)
      .map(([key, value]) => `${key.replaceAll('_', ' ')} ${detailValue(value)}`)
      .join(', ')
    return text.charAt(0).toUpperCase() + text.slice(1)
  }

  return detailValue(detail)
}

function detailValue(value: unknown): string {
  if (value === null || value === undefined) return ''
  if (typeof value === 'string') return /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(value) ? value.toUpperCase() : value
  if (typeof value === 'number' || typeof value === 'boolean') return String(value)
  if (Array.isArray(value)) return value.map(detailValue).filter(Boolean).join('; ')
  if (typeof value === 'object') return Object.entries(value as Record<string, unknown>).map(([key, item]) => `${key.replaceAll('_', ' ')} ${detailValue(item)}`).join(', ')

  return String(value)
}

function findingTone(value: string) {
  if (value === 'pass') return 'released'
  if (['block', 'fail', 'failed'].includes(value)) return 'returned'
  if (['warning', 'manual', 'pending'].includes(value)) return 'pending'

  return 'neutral'
}

function statusTone(value: string) {
  if (['released', 'effective', 'acknowledged'].includes(value)) return 'released'
  if (['draft', 'pending_code'].includes(value)) return 'pending'
  if (['returned_for_revision', 'rejected', 'rejected_for_migration', 'expired'].includes(value)) return 'returned'
  return 'neutral'
}
