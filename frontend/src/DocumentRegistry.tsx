import { Fragment, useEffect, useMemo, useState, type FormEvent } from 'react'
import {
  ApiError, authRequest, authUpload, fetchDocumentFileContext, firstFieldErrors, uploadLimitLabel,
  type DocumentRow, type DocumentVersionRow, type DocumentFileRow, type MasterEntry, type RegistryData, type ReturnHistoryEntry, type VersionFile,
} from './api'

type Option = { id: number; name: string; unit_type?: string; parent_service_id?: number; code?: string; source_group?: string }
type CodeData = { services: Option[]; section_units: Option[]; document_types: Option[] }
type DistributionTargetOption = { target_type: 'committee' | 'role' | 'user'; id: number; label: string }
type SubmitterOption = { id: number; name: string }
type SubmitOptions = { direct_to_mcc: boolean; reviewers: SubmitterOption[]; can_submit: boolean }
type VersionRow = DocumentVersionRow
type RegistrationFields = {
  revision_kind: string
  effective_date: string
  retention_years: string
  next_review_date: string
  revision_label: string
  supersession_remark: string
  supersession_remark_date: string
}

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

/** The decision wording the workflow diagram uses, per step. */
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
  const [submitOptions, setSubmitOptions] = useState<Record<number, SubmitOptions>>({})
  const [serviceId, setServiceId] = useState('')
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [busy, setBusy] = useState(false)
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({})
  const [accessDenied, setAccessDenied] = useState(false)
  const [decisionError, setDecisionError] = useState<{ versionId: number; message: string } | null>(null)
  const [preview, setPreview] = useState<{ file: any; version: any; document: any; context: DocumentFileRow | null } | null>(null)
  const [titleSizePt, setTitleSizePt] = useState<number | null>(null)
  const [contextError] = useState('')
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
    // Load submit options for versions that can be submitted.
    for (const document of result.data ?? []) {
      for (const version of document.versions ?? []) {
        if (version.available_actions.includes('submit') && !submitOptions[version.id]) {
          void loadSubmitOptions(document.id, version.id)
        }
      }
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

  async function loadSubmitOptions(documentId: number, versionId: number) {
    try {
      const result = await authRequest(`/documents/${documentId}/versions/${versionId}/submit-options`) as { data: SubmitOptions }
      setSubmitOptions(prev => ({ ...prev, [versionId]: result.data }))
    } catch {
      // Submit options are optional; if unavailable, the form shows an empty reviewer list.
    }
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

  async function openPreview(file: VersionFile, version: VersionRow, document: DocumentRow) {
    setPreview({ file, version, document, context: null })
    try {
      const context = await fetchDocumentFileContext(`/document-files/${file.id}/context`)
      setPreview((current) => current && current.file.id === file.id ? { ...current, context } : current)
    } catch {
      // The file still previews; only the edit-context block stays hidden.
      setPreview((current) => current && current.file.id === file.id ? { ...current, context: null } : current)
    }
  }

  async function saveEditedFiles(event: FormEvent<HTMLFormElement>, document: DocumentRow, version: VersionRow) {
    event.preventDefault(); setBusy(true); setError(''); setNotice('')
    const form = new FormData(event.currentTarget)
    try {
      await authUpload(`/documents/${document.id}/versions/${version.id}/edit-save`, form)
      await refresh(); setNotice(`Edited files saved for ${revisionText(version)}; checks reran and prior findings remain in history.`)
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not save the edited files.') }
    finally { setBusy(false) }
  }

  async function submitVersion(event: FormEvent<HTMLFormElement>, document: DocumentRow, version: VersionRow) {
    event.preventDefault(); setBusy(true); setError(''); setNotice(''); setFieldErrors({})
    const form = new FormData(event.currentTarget)
    try {
      await authRequest(`/documents/${document.id}/versions/${version.id}/actions`, 'POST', {
        action: 'submit',
        reason: String(form.get('reason') || '') || null,
        reviewer_id: form.get('reviewer_id') ? Number(form.get('reviewer_id')) : null,
      })
      await refresh(); setNotice(`Submitted ${document.title} for Division: Review.`)
    } catch (reason) {
      setFieldErrors(firstFieldErrors(reason))
      setError(reason instanceof Error ? reason.message : 'Could not submit the version.')
    } finally { setBusy(false) }
  }

  async function registerVersion(document: DocumentRow, version: VersionRow, fields: RegistrationFields) {
    setBusy(true); setError(''); setNotice(''); setFieldErrors({})
    try {
      await authRequest(`/documents/${document.id}/versions/${version.id}/actions`, 'POST', {
        action: 'register',
        effective_date: fields.effective_date,
        retention_years: Number(fields.retention_years),
        next_review_date: fields.next_review_date || null,
        revision_kind: fields.revision_kind || null,
        revision_label: fields.revision_label || null,
        supersession_remark: fields.supersession_remark || null,
        supersession_remark_date: fields.supersession_remark_date || null,
      })
      await refresh()
      setNotice(`Registered ${document.title}. The Rev label and registration dates are now recorded.`)
    } catch (reason) {
      // Field-level messages, including the explicit revision_label request when
      // the previous released label cannot be parsed.
      setFieldErrors(firstFieldErrors(reason))
      setError(reason instanceof Error ? reason.message : 'Could not register the document.')
    } finally { setBusy(false) }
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
      await refresh(); setNotice(`Recorded ${label} for ${revisionText(version)} of ${document.title}.`)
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
      await refresh(); setNotice(`Distributed ${revisionText(version)} of ${document.title} to ${targets.length} target(s).`)
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not issue the distribution.') }
    finally { setBusy(false) }
  }

  async function acknowledgeDistribution(recipientId: number, document: DocumentRow, version: VersionRow) {
    setBusy(true); setError(''); setNotice('')
    try {
      await authRequest(`/distribution-recipients/${recipientId}/acknowledge`, 'POST', {})
      await refresh(); setNotice(`Acknowledged receipt of ${revisionText(version)} of ${document.title}.`)
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not acknowledge receipt.') }
    finally { setBusy(false) }
  }

  async function exemptDistribution(event: FormEvent<HTMLFormElement>, recipientId: number, document: DocumentRow, version: VersionRow) {
    event.preventDefault(); setBusy(true); setError(''); setNotice('')
    const form = new FormData(event.currentTarget)
    try {
      await authRequest(`/distribution-recipients/${recipientId}/exempt`, 'POST', { reason: String(form.get('reason') ?? '').trim() })
      await refresh(); setNotice(`Exempted one recipient from acknowledgment for ${revisionText(version)} of ${document.title}.`)
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not exempt acknowledgment.') }
    finally { setBusy(false) }
  }

  const [expandedId, setExpandedId] = useState<number | null>(null)
  const isRegister = view === 'registry'
  if (accessDenied) return <section className="panel registry-panel"><h2>Document registry</h2><p className="registry-empty">You don’t have access to the document registry.</p></section>
  // A document belongs on the review screen when the viewer can decide the current
  // step or confirm release. Release is step 5 of the same workflow, not a decision.
  const openForViewer = (version: VersionRow) => version.workflow.can_decide || version.available_actions.includes('register')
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
        <p>{document.display_code ?? 'Awaiting official code'} · {document.revision_status === 'pending_registration' ? 'Pending registration' : 'Registered'} · {document.versions.length === 0 ? 'No versions recorded yet.' : `${document.versions.length} recorded version${document.versions.length === 1 ? '' : 's'}.`}</p>
      </div>
      {document.workflow_warning && <p className="registry-message registry-error" role="alert">{document.workflow_warning}</p>}
      {document.revision_status === 'registered' && <section className="panel document-control-register" aria-labelledby={`dcr-${document.id}`}>
        <h3 id={`dcr-${document.id}`}>Document Control Register</h3>
        <p className="form-hint">Read-only Annex 1 row, assembled from the stored registration record.</p>
        <div className="registry-table-wrap"><table className="registry-table"><tbody>
          <tr><th scope="row">Code and version</th><td>{document.display_code ?? '—'}</td></tr>
          <tr><th scope="row">Title</th><td>{document.title}</td></tr>
          <tr><th scope="row">Type</th><td>{document.document_type ?? '—'}</td></tr>
          <tr><th scope="row">Origination</th><td>{document.owning_unit ?? '—'}</td></tr>
          <tr><th scope="row">Date of Effectivity</th><td>{effectiveFromText(document) ?? '—'}</td></tr>
          <tr><th scope="row">Date Registered</th><td>{document.registered_at ? new Date(document.registered_at).toLocaleDateString() : '—'}</td></tr>
          <tr><th scope="row">Retention period</th><td>{document.retention_years !== null ? `${document.retention_years} year(s)` : '—'}</td></tr>
          <tr><th scope="row">Retention until</th><td>{document.retention_until ? new Date(document.retention_until).toLocaleDateString() : '—'}</td></tr>
          <tr><th scope="row">Next review</th><td>{document.next_review_date ?? '—'}</td></tr>
          <tr><th scope="row">Remarks</th><td>{document.remarks ?? '—'}</td></tr>
          <tr><th scope="row">Registered by (KMT)</th><td>{document.registered_by ?? '—'}</td></tr>
        </tbody></table></div>
      </section>}
      {document.versions.map((version) => <article className="version-card" key={version.id}>
        <div className="version-head">
          <strong>{revisionText(version)}</strong>
          <span className={`stamp stamp-${statusTone(version.status)}`}>{readableStatus(version.status)}</span>
        </div>
        <small>{version.is_effective_from_future && version.effective_from ? `Effective from ${version.effective_from}` : version.effective_date ? `Effective ${version.effective_date}` : version.revision_status === 'pending_registration' ? 'No Rev until KMT registers this version' : 'No effective date recorded'}</small>
        {version.next_review_date && <small>Next review {version.next_review_date}</small>}
        {version.registered_at && <small>Registered {new Date(version.registered_at).toLocaleDateString()}</small>}
        {version.superseded_at && <small>Superseded {new Date(version.superseded_at).toLocaleDateString()}</small>}
        {version.change_summary && <p>{version.change_summary}</p>}
        {version.lifecycle_note && <small className="lifecycle-note">{version.lifecycle_note}</small>}
        {(version.workflow.step_no !== null || version.status === 'returned_for_revision') && <WorkflowProgress version={version} />}
        {version.return_history.length > 0 && <ReturnHistory version={version} />}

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
                <p><strong>{state.label}</strong> is waiting for you on {revisionText(decisionVersion)}.</p>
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


        {!['released', 'superseded'].includes(version.status) && <p className="uncontrolled-mark">Uncontrolled, not for official use</p>}
        {version.files.map((file) => <span key={file.id}><button type="button" className="text-button" onClick={() => void openPreview(file, version, document)}>{file.original_filename}<small>{(file.byte_size / 1048576).toFixed(2)} MiB · SHA-256 {file.sha256}</small></button>{version.available_actions.includes('download') && <a className="button button-secondary" href={`/api/document-files/${file.id}/download`}>Download registered document</a>}</span>)}
        {preview && (
          <dialog open className="surface-glass preview-dialog" aria-label="Document preview">
            <div className="panel-heading"><div><h2>{preview.document.display_code ?? preview.document.base_code ?? 'Document'} · {preview.document.title}</h2><p>Status: {preview.version.status}</p></div><button type="button" className="icon-button" onClick={() => setPreview(null)} aria-label="Close preview">×</button></div>
            {!['released', 'superseded'].includes(preview.version.status) && <p className="uncontrolled-mark">Uncontrolled, not for official use</p>}
            {['application/pdf'].includes(preview.file.media_type) ? (
              <iframe title="PDF preview" src={`/api/document-files/${preview.file.id}/preview#toolbar=0&navpanes=0`} style={{ width: '100%', height: '70vh', border: '0' }} />
            ) : ['image/jpeg', 'image/jpg', 'image/png'].includes(preview.file.media_type) ? (
              <img alt={preview.file.original_filename} src={`/api/document-files/${preview.file.id}/preview`} style={{ maxWidth: '100%' }} />
            ) : (
              <p>Preview not available yet.</p>
            )}
            {preview.version.status === 'draft' || preview.version.status === 'returned_for_revision' ? (
              <div className="lifecycle-actions"><button type="button" className="button button-secondary" onClick={() => window.alert('Editor not available yet.')}>Edit</button></div>
            ) : null}
            <p className="form-hint">Comment and return actions are available in the workflow panel for Reviewer, KMT and MCC.</p>
            {preview.context && (
              <div className="preview-context">
                {preview.context.can_download_for_edit && (
                  <div className="preview-context-row">
                    <button type="button" className="button button-secondary"
                      onClick={() => window.open(`/api/document-files/${preview.file.id}/download`)}>
                      Download to edit
                    </button>
                    <p className="form-hint">Uncontrolled copy: only the file you upload back into DCMS is official.</p>
                  </div>
                )}
                {preview.context.can_download_registered && (
                  <div className="preview-context-row">
                    <a className="button button-secondary" href={`/api/document-files/${preview.file.id}/download`}>Download registered document</a>
                    <button type="button" className="button button-secondary" onClick={() => { const frame = window.document.querySelector<HTMLIFrameElement>('.preview-dialog iframe'); if (frame?.contentWindow) { frame.contentWindow.focus(); frame.contentWindow.print(); } else { window.open(`/api/document-files/${preview.file.id}/preview`, '_blank'); } }}>Print registered document</button>
                    <p className="form-hint">Registered copy: this is the exact file stored at registration.</p>
                  </div>
                )}
                {(preview.context.detected_fonts ?? []).length > 0 && (
                  <p className="form-hint">Fonts in this document: {(preview.context.detected_fonts ?? []).join(', ')}.</p>
                )}
                {contextError && <p className="field-error" role="alert">{contextError}</p>}
              </div>
            )}
          </dialog>
        )}
        {version.can_edit && <details className="version-upload"><summary>Upload edited files and rerun checks</summary><form onSubmit={(event) => saveEditedFiles(event, document, version)} encType="multipart/form-data"><label>Edited files (PDF, DOCX, XLSX, JPEG, PNG; up to {uploadLimitLabel} each)<input type="file" name="files[]" multiple required accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png" /></label><p className="form-hint">Saves the edit on this version; the version number and status do not change.</p><button className="button button-primary" disabled={busy}>{busy ? 'Saving…' : 'Save edited files'}</button></form></details>}

        {version.available_actions.includes('submit') && <div className="lifecycle-actions"><form onSubmit={(event) => submitVersion(event, document, version)}><label>Submit to:&nbsp;<select name="reviewer_id" defaultValue=""><option value="">Choose a Reviewer</option>{submitOptions[version.id]?.reviewers.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}</select>&nbsp;<small className="form-hint">Reviewer is busy until the document is forwarded to KMT.</small>{submitOptions[version.id]?.direct_to_mcc && <span className="form-hint" style={{ color: '#0a7' }}>Direct-to-MCC enabled: you may submit without a Reviewer; MCC acts as both reviewer and approver.</span>}</label><label>Submission note (optional)<textarea name="reason" rows={2} maxLength={4000} /></label><button className="button button-primary" disabled={busy || !submitOptions[version.id]?.can_submit}>{busy ? 'Submitting…' : submitOptions[version.id]?.can_submit ? 'Submit for Division: Review' : 'No Reviewer available'}</button></form></div>}
        {version.available_actions.includes('register') && <RegistrationForm document={document} version={version} busy={busy} fieldErrors={fieldErrors} onSubmit={(fields) => void registerVersion(document, version, fields)} />}
      </article>)}

      <div className="registry-detail-forms">
        {canUpload && <details className="version-upload"><summary>{document.versions.length ? 'Upload revision' : 'Upload first draft'}</summary><form onSubmit={(event) => uploadVersion(event, document)} encType="multipart/form-data">
          {document.versions.length > 0 && <label>Change summary<textarea name="change_summary" rows={2} required maxLength={4000} /></label>}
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
      <div className="panel-heading"><div><h2>Register a document</h2><p>Requests await official code assignment; the Rev is assigned when KMT registers the first release.</p></div></div>
      <label>Document title<input name="title" required maxLength={500} autoComplete="off" {...fieldErrorProps('title')} onChange={() => clearFieldError('title')} />{fieldError(fieldErrors, 'title')}</label>
      <div className="registry-form-grid">
        <label>Document type<select name="document_type_id" required defaultValue="" {...fieldErrorProps('document_type_id')} onChange={() => clearFieldError('document_type_id')}><option value="" disabled>Select type</option>{registry.document_types.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select>{fieldError(fieldErrors, 'document_type_id')}</label>
        <label>Category<select name="category_id" defaultValue="" {...fieldErrorProps('category_id')} onChange={() => clearFieldError('category_id')}><option value="">No category</option>{registry.categories.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select>{fieldError(fieldErrors, 'category_id')}</label>
        <label>Owning unit<select name="owning_unit_id" required defaultValue="" {...fieldErrorProps('owning_unit_id')} onChange={() => clearFieldError('owning_unit_id')}><option value="" disabled>Select unit</option>{registry.create_units.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select>{fieldError(fieldErrors, 'owning_unit_id')}</label>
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
                  <th scope="row" className="registry-code"><strong>{document.display_code ?? 'Awaiting code'}</strong><small>{latest ? revisionText(latest) : 'No version yet'}</small></th>
                  <td>{document.title}<small>{document.document_type ?? 'Type not recorded'}{document.category ? ` · ${document.category}` : ''}</small></td>
                  <td>{document.owner ?? 'Owner not recorded'}<small>{document.owning_unit ?? 'No owning unit recorded'}</small></td>
                  <td><span className={`stamp stamp-${statusTone(document.status)}`}>{readableStatus(document.status)}</span></td>
                  <td className={`is-date${document.is_effective_from_future && document.effective_from ? ' is-effective' : ''}`}>{document.is_effective_from_future && document.effective_from ? <><small className="effective-from-label">Effective from</small> {document.effective_from}</> : (effectiveFromText(document) ?? '—')}</td>
                  <td className="registry-row-actions"><button className="button button-secondary" type="button" aria-expanded={open} aria-controls={`document-detail-${document.id}`} onClick={() => setExpandedId(open ? null : document.id)}>{open ? 'Hide details' : 'Details'}</button></td>
                </tr>
                {open && <tr className="registry-detail-row"><td colSpan={6} id={`document-detail-${document.id}`}>{renderDetails(document)}</td></tr>}
              </Fragment>
            })}
          </tbody>
        </table>
      </div>}
    </section>

    {isRegister && registry?.data.some((document) => document.versions.some((version) => version.files.some((file) => file.validation_runs?.length))) && <section className="panel registry-panel"><div className="panel-heading"><div><h2>Submission check results</h2><p>Automatic findings are tied to each exact uploaded file and validation run.</p></div></div>{registry.data.flatMap((document) => document.versions.flatMap((version) => version.files.flatMap((file) => (file.validation_runs ?? []).map((run) => <article className="detail-record check-run" key={`${file.id}-${run.run_number}`}><div className="check-run-head"><strong>{document.title} · {revisionText(version)} · {file.original_filename}</strong><small>Run {run.run_number}: {readableStatus(run.status)}{run.code_source ? ` · code ${run.code_source}` : ''}{run.extracted_code ? ` · ${run.extracted_code}` : ''}</small></div><ul className="check-findings">{run.findings.map((finding, index) => { const detail = formatFindingDetail(finding.rule, finding.detail); return <li className="check-finding" key={`${finding.rule}-${index}`}><span className="check-finding-name">{readableStatus(finding.rule.replaceAll('_', ' '))}</span><span className={`stamp stamp-${findingTone(finding.result)}`}>{readableStatus(finding.result)}</span>{detail && <span className="check-finding-detail">{detail}</span>}</li> })}</ul></article>))))}</section>}
    {isRegister && !!registry?.data.some((document) => document.audit_events.length > 0) && <section className="panel registry-panel"><div className="panel-heading"><div><h2>Audit history</h2><p>Recorded actions for documents visible within your scope.</p></div></div><div className="audit-timeline">{registry.data.flatMap((document) => document.audit_events.map((event) => ({ ...event, documentTitle: document.title, code: document.display_code }))).map((event) => <article key={event.id} className="audit-event"><span className="audit-event-mark" /><div><strong>{event.event_type.replaceAll('.', ' ').replaceAll('_', ' ')}</strong><p>{event.documentTitle}{event.code ? ` · ${event.code}` : ''}</p>{event.from_state && event.to_state && <small>{event.from_state.replaceAll('_', ' ')} → {event.to_state.replaceAll('_', ' ')}</small>}{event.reason && <small>{event.reason}</small>}{event.self_action && <small>self-review</small>}</div><time>{event.occurred_at ? new Date(event.occurred_at).toLocaleString() : ''}<small>{event.actor ?? 'System'}</small></time></article>)}</div></section>}
    {isRegister && masterEntries && <section className="panel registry-panel"><div className="panel-heading"><div><h2>Master Code Register</h2><p>Official code assignments maintained separately from document metadata.</p></div></div>
      <div className="registry-table-wrap"><table className="registry-table"><thead><tr><th>Base code</th><th>Components</th><th>Document</th><th>Requested</th><th>Assigned by / date</th></tr></thead><tbody>{masterEntries.map((entry) => <tr key={entry.id}><td><strong>{entry.display_code}</strong><small>{entry.revision_status === 'registered' ? 'Registered' : 'Pending registration'}</small></td><td>{[entry.service_component, entry.section_component, entry.unit_component, entry.document_type_component].filter(Boolean).map((item) => item!.code).join(' / ')}</td><td>{entry.document.title}<small>{entry.document.owning_unit.name}</small></td><td>{new Date(entry.requested_at).toLocaleDateString()}</td><td>{entry.assigned_by.name}<small>{new Date(entry.assigned_at).toLocaleDateString()}</small></td></tr>)}</tbody></table></div>
    </section>}
  </div>
}

/** Every return and rejection for this version, oldest first — not only the latest. */
function ReturnHistory({ version }: { version: VersionRow }) {
  return <section className="panel return-reason" aria-labelledby={`return-${version.id}`}>
    <h4 id={`return-${version.id}`}>Return history ({version.return_history.length})</h4>
    <ol className="return-history">
      {version.return_history.map((entry: ReturnHistoryEntry, index: number) => <li key={`${entry.decided_at ?? 'unknown'}-${index}`}>
        <strong>{entry.label}{entry.self_action ? ' · self-review' : ''}</strong>
        <p>{entry.reason ?? 'No reason was recorded.'}</p>
        <small>
          {entry.step_label ? `${entry.step_label} · ` : ''}{entry.actor ?? 'Recorded'}
          {entry.decided_at ? ` · ${new Date(entry.decided_at).toLocaleString()}` : ''}
          {entry.pass_no > 0 ? ` · pass ${entry.pass_no}` : ''}
        </small>
      </li>)}
    </ol>
    <small>Revise the file and submit this version again; the next pass restarts at Division: Review.</small>
  </section>
}

/** Step-5 registration form, with the server's field messages shown in place. */
function RegistrationForm({
  document, version, busy, fieldErrors, onSubmit,
}: {
  document: DocumentRow
  version: VersionRow
  busy: boolean
  fieldErrors: Record<string, string>
  onSubmit: (fields: RegistrationFields) => void
}) {
  const today = localDate()
  const [effective, setEffective] = useState(today)
  const [nextReview, setNextReview] = useState(addYears(today, 3))
  const [nextReviewTouched, setNextReviewTouched] = useState(false)
  const [revisionKind, setRevisionKind] = useState('')
  const [retention, setRetention] = useState('')
  const [revisionLabel, setRevisionLabel] = useState('')
  const [remark, setRemark] = useState('')
  const [remarkDate, setRemarkDate] = useState(today)
  const isRevision = document.revision_status === 'registered'

  function changeEffective(value: string) {
    setEffective(value)
    if (!nextReviewTouched) setNextReview(addYears(value, 3))
  }

  return <section className="lifecycle-actions registration-form" aria-labelledby={`register-${version.id}`}>
    <h4 id={`register-${version.id}`}>Register and archive this version</h4>
    <p className="form-hint">The Rev label, registration identity, Date of Effectivity, retention, and Next Review Date are recorded together. Nothing is assigned before this step.</p>
    <form onSubmit={(event) => {
      event.preventDefault()
      onSubmit({
        revision_kind: isRevision ? revisionKind : '',
        effective_date: effective,
        retention_years: retention,
        next_review_date: nextReview,
        revision_label: revisionLabel,
        supersession_remark: remark,
        supersession_remark_date: remark === '' ? '' : remarkDate,
      })
    }}>
      {isRevision && <label>Revision type<select value={revisionKind} onChange={(event) => setRevisionKind(event.target.value)} required aria-invalid={fieldErrors.revision_kind ? true : undefined} aria-describedby={fieldErrors.revision_kind ? 'register-revision_kind-error' : undefined}>
        <option value="" disabled>Select revision type</option>
        <option value="minor">Minor (+0.1)</option>
        <option value="major">Major (next .0)</option>
      </select>{fieldError(fieldErrors, 'revision_kind')}</label>}
      <label>Date of Effectivity<input type="date" value={effective} onChange={(event) => changeEffective(event.target.value)} required aria-invalid={fieldErrors.effective_date ? true : undefined} aria-describedby={fieldErrors.effective_date ? 'register-effective_date-error' : undefined} />{fieldError(fieldErrors, 'effective_date')}</label>
      <label>Retention period (years)<input type="number" min="0" max="65535" inputMode="numeric" value={retention} onChange={(event) => setRetention(event.target.value)} required aria-invalid={fieldErrors.retention_years ? true : undefined} aria-describedby={fieldErrors.retention_years ? 'register-retention_years-error' : undefined} />{fieldError(fieldErrors, 'retention_years')}</label>
      <label>Next Review Date<input type="date" value={nextReview} onChange={(event) => { setNextReview(event.target.value); setNextReviewTouched(true) }} required aria-invalid={fieldErrors.next_review_date ? true : undefined} aria-describedby={fieldErrors.next_review_date ? 'register-next_review_date-error' : undefined} />{fieldError(fieldErrors, 'next_review_date')}</label>
      <label>Revision label (only if the server asks)<input value={revisionLabel} onChange={(event) => setRevisionLabel(event.target.value)} placeholder="Example 1.1" autoComplete="off" aria-describedby={fieldErrors.revision_label ? `register-${version.id}-label-help register-revision_label-error` : `register-${version.id}-label-help`} aria-invalid={fieldErrors.revision_label ? true : undefined} />{fieldError(fieldErrors, 'revision_label')}<small className="form-hint" id={`register-${version.id}-label-help`}>Required only when the previous released label cannot be parsed; the server never guesses it.</small></label>
      <label>Superseded remark (optional)<select value={remark} onChange={(event) => setRemark(event.target.value)}>
        <option value="">No remark</option>
        <option value="SF">SF — Superseded-Reference</option>
        <option value="SS">SS — Superseded-Shredded</option>
      </select>{fieldError(fieldErrors, 'supersession_remark')}</label>
      {remark !== '' && <label>Remark date<input type="date" value={remarkDate} onChange={(event) => setRemarkDate(event.target.value)} />{fieldError(fieldErrors, 'supersession_remark_date')}</label>}
      <button className="button button-primary" disabled={busy}>{busy ? 'Registering…' : 'Register and archive'}</button>
    </form>
  </section>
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

/** No Rev exists before step-5 registration; never show a blank or a stale label. */
function revisionText(version: { revision_label: string | null }) {
  return version.revision_label ? `Rev ${version.revision_label}` : 'Pending registration'
}

function localDate(offsetDays = 0) {
  const date = new Date()
  date.setDate(date.getDate() + offsetDays)
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${date.getFullYear()}-${month}-${day}`
}

function addYears(value: string, years: number) {
  if (!value) return ''
  const date = new Date(`${value}T00:00:00`)
  date.setFullYear(date.getFullYear() + years)
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${date.getFullYear()}-${month}-${day}`
}

function effectiveFromText(row: { is_effective_from_future: boolean; effective_from: string | null; effective_date: string | null }) {
  if (row.is_effective_from_future && row.effective_from) return `Effective from ${row.effective_from}`
  return row.effective_date ?? null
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
