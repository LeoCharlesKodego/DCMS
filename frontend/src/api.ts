export type SetupItem = { key: string; label: string; done: boolean }

export type SetupStatus = {
  completed: boolean
  completed_at: string | null
  items: SetupItem[]
  database?: { engine: string; location: string | null }
}

export const uploadLimitLabel = import.meta.env.MODE === 'ngrok' ? '2 MiB' : '50 MiB'

/** A single return or rejection in a version's full history. */
export type ReturnHistoryEntry = {
  decision_type: string
  label: string
  step_no: number | null
  step_label: string | null
  pass_no: number
  reason: string | null
  decided_at: string | null
  actor: string | null
  self_action: boolean
}

export type WorkflowState = {
  step: string | null
  step_no: number | null
  label: string | null
  action_type: string | null
  decisions: string[]
  can_decide: boolean
  waiting_on: string | null
  pass_no: number
  completed: boolean
}

export type ValidationRun = {
  run_number: number
  status: string
  code_source: string | null
  extracted_code: string | null
  findings: { rule: string; result: string; detail?: unknown }[]
}

export type VersionFile = {
  id: number
  original_filename: string
  media_type: string
  byte_size: number
  sha256: string
  uploaded_at: string | null
  is_current: boolean
  validation_runs?: ValidationRun[]
}

export type DistributionRecipient = {
  id: number
  user_id: number
  name: string
  acknowledgment_required: boolean
  status: string
  due_at: string | null
  acknowledged_at: string | null
  acknowledged_by: string | null
  can_acknowledge: boolean
  can_exempt: boolean
}

export type DocumentVersionRow = {
  id: number
  sequence_no: number
  /** Null until step-5 registration; show "Pending registration" instead of a Rev. */
  revision_label: string | null
  version_code: string | null
  revision_status: 'pending_registration' | 'registered'
  status: string
  change_summary: string | null
  proposed_effective_date: string | null
  effective_date: string | null
  next_review_date: string | null
  effective_from: string | null
  is_effective_from_future: boolean
  registered_at: string | null
  superseded_at: string | null
  supersession_remark: string | null
  supersession_remark_date: string | null
  created_at: string | null
  /** True only for the document Owner while the version is Drafting or Returned. */
  can_edit: boolean
  available_actions: string[]
  lifecycle_note: string | null
  files: VersionFile[]
  workflow: WorkflowState
  decision_reason?: string | null
  return_reason: ReturnHistoryEntry | null
  return_history: ReturnHistoryEntry[]
  distributions: {
    id: number
    issued_at: string | null
    issued_by: string | null
    targets: string[]
    recipients: DistributionRecipient[]
  }[]
}

export type DocumentFileRow = {
  id: number
  original_filename: string
  media_type: string
  byte_size: number
  sha256: string
  uploaded_at: string | null
  is_current: boolean
  can_download_for_edit: boolean
  can_download_registered?: boolean
  detected_fonts: string[]
}

/** Fetch the edit-context for a single document file (download-allowed and fonts). */
export async function fetchDocumentFileContext(path: string): Promise<DocumentFileRow> {
  const result = await authRequest(path)
  return result as unknown as DocumentFileRow
}

export type DocumentRow = {
  id: number
  title: string
  document_type: string | null
  category: string | null
  owner: string | null
  owning_unit: string | null
  base_code: string | null
  code_assigned_at: string | null
  display_code: string | null
  revision_label: string | null
  revision_status: 'pending_registration' | 'registered'
  version_code: string | null
  status: string
  workflow_warning: string | null
  owning_unit_id: number
  versions: DocumentVersionRow[]
  audit_events: {
    id: number
    event_type: string
    target_type: string
    from_state: string | null
    to_state: string | null
    actor: string | null
    reason: string | null
    occurred_at: string | null
    self_action: boolean
  }[]
  effective_date: string | null
  next_review_date: string | null
  effective_from: string | null
  is_effective_from_future: boolean
  retention_years: number | null
  retention_until: string | null
  registered_at: string | null
  registered_by: string | null
  remarks: string | null
}

export type RegistryData = {
  data: DocumentRow[]
  can_assign_code: boolean
  can_distribute: boolean
  can_view_master_code_register: boolean
  create_units: { id: number; name: string; unit_type?: string }[]
  document_types: { id: number; name: string }[]
  categories: { id: number; name: string }[]
}

export type MasterEntry = {
  id: number
  base_code: string
  sequence_number: number
  requested_at: string
  assigned_at: string
  revision_label: string | null
  revision_status: 'pending_registration' | 'registered'
  display_code: string
  document: { title: string; current_revision_label: string | null; owning_unit: { name: string } }
  service_component: { id: number; code: string; name: string }
  section_component: { id: number; code: string; name: string }
  unit_component: { id: number; code: string; name: string } | null
  document_type_component: { id: number; code: string; name: string }
  assigned_by: { name: string }
}

/** An API failure that keeps the status and the per-field validation messages. */
export class ApiError extends Error {
  readonly status: number
  readonly fieldErrors: Record<string, string[]>

  constructor(message: string, status: number, fieldErrors: Record<string, string[]> = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.fieldErrors = fieldErrors
  }
}

/** Returns the first message the server recorded for each field. */
export function firstFieldErrors(error: unknown): Record<string, string> {
  if (!(error instanceof ApiError)) return {}
  return Object.fromEntries(
    Object.entries(error.fieldErrors).map(([field, messages]) => [field, messages[0] ?? 'This value is not accepted.']),
  )
}

export async function authRequest(
  path: string,
  method = 'GET',
  body?: Record<string, unknown>,
) {
  const headers = new Headers({ Accept: 'application/json' })

  if (body) {
    await fetch('/api/auth/csrf-cookie', { credentials: 'same-origin' })
    const xsrfCookie = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='))
    if (xsrfCookie) headers.set('X-XSRF-TOKEN', decodeURIComponent(xsrfCookie.slice('XSRF-TOKEN='.length)))
    headers.set('Content-Type', 'application/json')
  }

  const response = await fetch(`/api${path}`, {
    method,
    headers,
    credentials: 'same-origin',
    body: body ? JSON.stringify(body) : undefined,
  })
  const result = await response.json().catch(() => ({}))

  if (!response.ok) {
    const validationMessage = result.errors ? Object.values(result.errors).flat()[0] : undefined
    throw new ApiError(
      validationMessage ?? result.message ?? 'The request could not be completed.',
      response.status,
      result.errors ?? {},
    )
  }

  return result
}

export async function authUpload(path: string, form: FormData, method = 'POST') {
  await fetch('/api/auth/csrf-cookie', { credentials: 'same-origin' })
  const headers = new Headers({ Accept: 'application/json' })
  const xsrfCookie = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='))
  if (xsrfCookie) headers.set('X-XSRF-TOKEN', decodeURIComponent(xsrfCookie.slice('XSRF-TOKEN='.length)))

  const response = await fetch(`/api${path}`, { method, headers, credentials: 'same-origin', body: form })
  const result = await response.json().catch(() => ({}))
  if (!response.ok) {
    const validationMessage = result.errors ? Object.values(result.errors).flat()[0] : undefined
    throw new ApiError(
      validationMessage ?? result.message ?? 'The request could not be completed.',
      response.status,
      result.errors ?? {},
    )
  }
  return result
}
