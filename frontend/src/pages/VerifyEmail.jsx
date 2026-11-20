import { useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { getErrorMessage } from '../lib/api'

function VerifyEmail() {
  const { user, isAuthenticated, resendVerification } = useAuth()
  const location = useLocation()
  const [status, setStatus] = useState('')
  const [error, setError] = useState('')
  const [sending, setSending] = useState(false)

  const email = location.state?.email ?? user?.email

  const handleResend = async () => {
    setStatus('')
    setError('')
    setSending(true)

    try {
      const response = await resendVerification()
      setStatus(response.message ?? 'A new verification link has been sent.')
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSending(false)
    }
  }

  return (
    <div className="auth-shell">
      <div className="card auth-card border-0 shadow-sm">
        <div className="card-body p-4 p-md-5 text-center">
          <span className="step-badge mb-3">@</span>
          <h1 className="h3 fw-bold mb-2">Verify your email</h1>
          <p className="text-secondary mb-4">
            We sent a verification link{email ? ` to ${email}` : ''}. Open it to activate your account
            before applying for jobs.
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

          {isAuthenticated ? (
            <button className="btn btn-primary w-100 py-2" disabled={sending} onClick={handleResend} type="button">
              {sending ? 'Sending...' : 'Resend verification email'}
            </button>
          ) : (
            <div className="alert alert-info text-start" role="alert">
              Sign in to resend the verification email if you did not receive it.
            </div>
          )}

          <p className="text-secondary mt-4 mb-0">
            <Link to={isAuthenticated ? '/dashboard' : '/login'}>
              {isAuthenticated ? 'Continue to dashboard' : 'Back to sign in'}
            </Link>
          </p>
        </div>
      </div>
    </div>
  )
}

export default VerifyEmail
