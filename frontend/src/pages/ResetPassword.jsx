import { useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import api, { getErrorMessage } from '../lib/api'

function ResetPassword() {
  const [searchParams] = useSearchParams()
  const navigate = useNavigate()

  const token = searchParams.get('token') ?? ''
  const initialEmail = searchParams.get('email') ?? ''

  const [form, setForm] = useState({
    email: initialEmail,
    password: '',
    password_confirmation: '',
  })
  const [error, setError] = useState('')
  const [submitting, setSubmitting] = useState(false)

  const handleChange = (event) => {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  const handleSubmit = async (event) => {
    event.preventDefault()
    setError('')

    if (form.password !== form.password_confirmation) {
      setError('Passwords do not match.')
      return
    }

    setSubmitting(true)

    try {
      await api.post('/auth/reset-password', { ...form, token })
      navigate('/login?reset=1', { replace: true })
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="auth-shell">
      <div className="card auth-card border-0 shadow-sm">
        <div className="card-body p-4 p-md-5">
          <h1 className="h3 fw-bold mb-1">Choose a new password</h1>
          <p className="text-secondary mb-4">Make it strong and unique to your account.</p>

          {error && (
            <div className="alert alert-danger" role="alert">
              {error}
            </div>
          )}

          <form noValidate onSubmit={handleSubmit}>
            <div className="mb-3">
              <label className="form-label fw-medium" htmlFor="email">
                Email address
              </label>
              <input
                autoComplete="email"
                className="form-control"
                id="email"
                name="email"
                onChange={handleChange}
                required
                type="email"
                value={form.email}
              />
            </div>

            <div className="mb-3">
              <label className="form-label fw-medium" htmlFor="password">
                New password
              </label>
              <input
                autoComplete="new-password"
                className="form-control"
                id="password"
                name="password"
                onChange={handleChange}
                required
                type="password"
                value={form.password}
              />
            </div>

            <div className="mb-4">
              <label className="form-label fw-medium" htmlFor="password_confirmation">
                Confirm new password
              </label>
              <input
                autoComplete="new-password"
                className="form-control"
                id="password_confirmation"
                name="password_confirmation"
                onChange={handleChange}
                required
                type="password"
                value={form.password_confirmation}
              />
            </div>

            <button className="btn btn-primary w-100 py-2" disabled={submitting || !token} type="submit">
              {submitting ? 'Resetting...' : 'Reset password'}
            </button>
          </form>

          {!token && (
            <div className="alert alert-warning mt-4 mb-0" role="alert">
              This reset link is missing a token. Request a new link from the{' '}
              <Link to="/forgot-password">forgot password</Link> page.
            </div>
          )}
        </div>
      </div>
    </div>
  )
}

export default ResetPassword
