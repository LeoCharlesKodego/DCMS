import { useState, type FormEvent } from 'react'
import { authRequest } from './api'

type AccountUser = {
  id: number
  name: string
  username?: string | null
  email: string
  is_default_admin?: boolean
}

type Props = {
  user: AccountUser
  onUpdated: (user: AccountUser) => void
}

export default function MyAccount({ user, onUpdated }: Props) {
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  async function saveProfile(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    setBusy(true)
    setError('')
    setSuccess('')
    try {
      const result = await authRequest('/auth/account', 'PATCH', {
        name: String(form.get('name') ?? ''),
        username: String(form.get('username') ?? ''),
        email: String(form.get('email') ?? ''),
      })
      onUpdated(result.user)
      setSuccess('Account details saved.')
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Could not save account details.')
    } finally {
      setBusy(false)
    }
  }

  async function changePassword(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const formElement = event.currentTarget
    const form = new FormData(formElement)
    setBusy(true)
    setError('')
    setSuccess('')
    try {
      await authRequest('/auth/password', 'POST', {
        current_password: String(form.get('current_password') ?? ''),
        password: String(form.get('password') ?? ''),
        password_confirmation: String(form.get('password_confirmation') ?? ''),
      })
      formElement.reset()
      setSuccess('Password changed.')
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Could not change the password.')
    } finally {
      setBusy(false)
    }
  }

  return <div className="user-admin">
    <div className="document-config-intro">
      <p>Your own account. Changing the password requires the current one, and the new password must differ from it.</p>
      <p className="document-config-note">Every change is written to the account audit trail without storing any password.</p>
    </div>
    {error && <p className="config-message" role="alert">{error}</p>}
    {success && <p className="config-success" role="status">{success}</p>}

    <div className="config-grid">
      <section className="panel config-panel">
        <div className="panel-heading"><div><h2>Account details</h2><p>{user.is_default_admin ? 'Permanent default administrator account.' : 'Name, username and email.'}</p></div></div>
        <form className="config-form" onSubmit={saveProfile}>
          <label className="auth-label">Display name<input className="auth-input" name="name" required maxLength={255} defaultValue={user.name} autoComplete="off" /></label>
          <label className="auth-label">Username<input className="auth-input" name="username" required minLength={3} maxLength={100} defaultValue={user.username ?? ''} autoComplete="off" spellCheck={false} aria-describedby="account-username-help" /></label>
          <p className="form-hint" id="account-username-help">3 to 100 characters: letters, digits, dot, underscore or hyphen. Used to sign in.</p>
          <label className="auth-label">Email<input className="auth-input" name="email" type="email" required maxLength={255} defaultValue={user.email} autoComplete="off" spellCheck={false} /></label>
          <button className="button button-primary" disabled={busy}>{busy ? 'Saving…' : 'Save details'}</button>
        </form>
      </section>

      <section className="panel config-panel">
        <div className="panel-heading"><div><h2>Password</h2><p>At least 12 characters.</p></div></div>
        <form className="config-form" onSubmit={changePassword}>
          <label className="auth-label">Current password<input className="auth-input" name="current_password" type="password" required autoComplete="current-password" /></label>
          <label className="auth-label">New password<input className="auth-input" name="password" type="password" minLength={12} required autoComplete="new-password" /></label>
          <label className="auth-label">Confirm new password<input className="auth-input" name="password_confirmation" type="password" minLength={12} required autoComplete="new-password" /></label>
          <button className="button button-secondary" disabled={busy}>{busy ? 'Changing…' : 'Change password'}</button>
        </form>
      </section>
    </div>
  </div>
}
