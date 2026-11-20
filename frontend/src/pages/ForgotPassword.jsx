import { useState } from 'react'
import { Link } from 'react-router-dom'
import api, { getErrorMessage } from '../lib/api'

function ForgotPassword() {
  const [email, setEmail] = useState('')
  const [status, setStatus] = useState('')
  const [error, setError] = useState('')
  const [submitting, setSubmitting] = useState(false)

  const handleSubmit = async (event) => {
    event.preventDefault()
    setStatus('')
    setError('')
    setSubmitting(true)

    try {
      const response = await api.post('/auth/forgot-password', { email })
      setStatus(response.data.message ?? 'If the email exists, a reset link has been sent.')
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
          <h1 className="h3 fw-bold mb-1">Forgot your password?</h1>
          <p className="text-secondary mb-4">
            Enter your email address and we will send you a link to reset it.
          </p>

          {status && (
            <div className="alert alert-success" role="alert">
              {status}
            </div>
          )}

          {error && (
            <div className="alert alert-danger" role="alert">
              {error}
            </div>
          )}

          <form noValidate onSubmit={handleSubmit}>
            <div className="mb-4">
              <label className="form-label fw-medium" htmlFor="email">
                Email address
              </label>
              <input
                autoComplete="email"
                className="form-control"
                id="email"
                onChange={(event) => setEmail(event.target.value)}
                required
                type="email"
                value={email}
              />
            </div>

            <button className="btn btn-primary w-100 py-2" disabled={submitting} type="submit">
              {submitting ? 'Sending...' : 'Send reset link'}
            </button>
          </form>

          <p className="text-center text-secondary mt-4 mb-0">
            <Link to="/login">Back to sign in</Link>
          </p>
        </div>
      </div>
    </div>
  )
}

export default ForgotPassword
