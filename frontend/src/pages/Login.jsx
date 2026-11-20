import { useState } from 'react'
import { Link, Navigate, useLocation, useNavigate, useSearchParams } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { getErrorMessage } from '../lib/api'

function Login() {
  const { login, user, isAuthenticated, loading } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [searchParams] = useSearchParams()

  const [form, setForm] = useState({ email: '', password: '', remember: false })
  const [error, setError] = useState('')
  const [submitting, setSubmitting] = useState(false)

  const redirectTo = location.state?.from ?? (user?.user_type === 'admin' ? '/admin/dashboard' : '/dashboard')
  const verified = searchParams.get('verified') === '1'
  const reset = searchParams.get('reset') === '1'

  if (!loading && isAuthenticated) {
    return <Navigate to={redirectTo} replace />
  }

  const handleChange = (event) => {
    const { name, value, type, checked } = event.target
    setForm((current) => ({ ...current, [name]: type === 'checkbox' ? checked : value }))
  }

  const handleSubmit = async (event) => {
    event.preventDefault()
    setError('')
    setSubmitting(true)

    try {
      const response = await login(form)
      const target = location.state?.from ?? (response.data?.user_type === 'admin' ? '/admin/dashboard' : '/dashboard')
      navigate(target, { replace: true })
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
          <h1 className="h3 fw-bold mb-1">Welcome back</h1>
          <p className="text-secondary mb-4">Sign in to manage your profile and applications.</p>

          {verified && (
            <div className="alert alert-success" role="alert">
              Your email address has been verified. You can sign in now.
            </div>
          )}

          {reset && (
            <div className="alert alert-success" role="alert">
              Your password has been reset. Sign in with your new password.
            </div>
          )}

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
                placeholder="you@example.com"
                required
                type="email"
                value={form.email}
              />
            </div>

            <div className="mb-3">
              <div className="d-flex justify-content-between">
                <label className="form-label fw-medium" htmlFor="password">
                  Password
                </label>
                <Link className="small" to="/forgot-password">
                  Forgot password?
                </Link>
              </div>
              <input
                autoComplete="current-password"
                className="form-control"
                id="password"
                name="password"
                onChange={handleChange}
                required
                type="password"
                value={form.password}
              />
            </div>

            <div className="form-check mb-4">
              <input
                checked={form.remember}
                className="form-check-input"
                id="remember"
                name="remember"
                onChange={handleChange}
                type="checkbox"
              />
              <label className="form-check-label" htmlFor="remember">
                Keep me signed in
              </label>
            </div>

            <button className="btn btn-primary w-100 py-2" disabled={submitting} type="submit">
              {submitting ? 'Signing in...' : 'Sign in'}
            </button>
          </form>

          <p className="text-center text-secondary mt-4 mb-0">
            New to Maximus? <Link to="/register">Create an account</Link>
          </p>
        </div>
      </div>
    </div>
  )
}

export default Login
