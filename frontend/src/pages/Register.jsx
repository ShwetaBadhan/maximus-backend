import { useEffect, useState } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import api, { getErrorMessage } from '../lib/api'

const initialForm = {
  name: '',
  email: '',
  phone: '',
  location: '',
  professional_category_id: '',
  password: '',
  password_confirmation: '',
}

function Register() {
  const { register, isAuthenticated, loading } = useAuth()
  const navigate = useNavigate()

  const [form, setForm] = useState(initialForm)
  const [categories, setCategories] = useState([])
  const [error, setError] = useState('')
  const [submitting, setSubmitting] = useState(false)

  useEffect(() => {
    let active = true

    api
      .get('/job-categories')
      .then((response) => {
        if (active) {
          setCategories(response.data.data)
        }
      })
      .catch(() => {
        if (active) {
          setCategories([])
        }
      })

    return () => {
      active = false
    }
  }, [])

  if (!loading && isAuthenticated) {
    return <Navigate to="/dashboard" replace />
  }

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
      const payload = {
        ...form,
        professional_category_id: Number(form.professional_category_id),
      }

      await register(payload)
      navigate('/verify-email', { replace: true, state: { email: form.email } })
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="auth-shell">
      <div className="card auth-card border-0 shadow-sm" style={{ maxWidth: '560px' }}>
        <div className="card-body p-4 p-md-5">
          <h1 className="h3 fw-bold mb-1">Create your account</h1>
          <p className="text-secondary mb-4">
            Join Maximus to save jobs, apply faster and track your applications.
          </p>

          {error && (
            <div className="alert alert-danger" role="alert">
              {error}
            </div>
          )}

          <form noValidate onSubmit={handleSubmit}>
            <div className="mb-3">
              <label className="form-label fw-medium" htmlFor="name">
                Full name
              </label>
              <input
                autoComplete="name"
                className="form-control"
                id="name"
                name="name"
                onChange={handleChange}
                required
                type="text"
                value={form.name}
              />
            </div>

            <div className="row g-3 mb-3">
              <div className="col-md-7">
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
              <div className="col-md-5">
                <label className="form-label fw-medium" htmlFor="phone">
                  Mobile number
                </label>
                <input
                  autoComplete="tel"
                  className="form-control"
                  id="phone"
                  name="phone"
                  onChange={handleChange}
                  placeholder="+971 50 000 0000"
                  required
                  type="tel"
                  value={form.phone}
                />
              </div>
            </div>

            <div className="row g-3 mb-3">
              <div className="col-md-6">
                <label className="form-label fw-medium" htmlFor="location">
                  Location
                </label>
                <input
                  autoComplete="address-level2"
                  className="form-control"
                  id="location"
                  name="location"
                  onChange={handleChange}
                  placeholder="Dubai, UAE"
                  required
                  type="text"
                  value={form.location}
                />
              </div>
              <div className="col-md-6">
                <label className="form-label fw-medium" htmlFor="professional_category_id">
                  Professional category
                </label>
                <select
                  className="form-select"
                  id="professional_category_id"
                  name="professional_category_id"
                  onChange={handleChange}
                  required
                  value={form.professional_category_id}
                >
                  <option value="">Select a category</option>
                  {categories.map((category) => (
                    <option key={category.id} value={category.id}>
                      {category.name}
                    </option>
                  ))}
                </select>
              </div>
            </div>

            <div className="row g-3 mb-4">
              <div className="col-md-6">
                <label className="form-label fw-medium" htmlFor="password">
                  Password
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
              <div className="col-md-6">
                <label className="form-label fw-medium" htmlFor="password_confirmation">
                  Confirm password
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
            </div>

            <button className="btn btn-primary w-100 py-2" disabled={submitting} type="submit">
              {submitting ? 'Creating account...' : 'Create account'}
            </button>
          </form>

          <p className="text-center text-secondary mt-4 mb-0">
            Already have an account? <Link to="/login">Sign in</Link>
          </p>
        </div>
      </div>
    </div>
  )
}

export default Register
