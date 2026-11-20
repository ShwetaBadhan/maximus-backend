import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { getErrorMessage } from '../lib/api'

function Dashboard() {
  const { user, resendVerification, refreshUser } = useAuth()
  const [status, setStatus] = useState('')
  const [error, setError] = useState('')
  const [sending, setSending] = useState(false)

  const roles = user?.roles ?? []

  const handleResend = async () => {
    setStatus('')
    setError('')
    setSending(true)

    try {
      const response = await resendVerification()
      setStatus(response.message ?? 'Verification email sent.')
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSending(false)
    }
  }

  return (
    <div className="bg-brand-soft py-5 min-vh-100">
      <div className="container py-4">
        <div className="row g-4">
          <div className="col-lg-8">
            <div className="card border-0 shadow-sm">
              <div className="card-body p-4 p-md-5">
                <p className="text-secondary mb-1">Welcome back</p>
                <h1 className="h3 fw-bold mb-4">{user?.name}</h1>

                {!user?.email_verified && (
                  <div className="alert alert-warning" role="alert">
                    <p className="mb-2">
                      Please verify your email address. You can browse and save jobs, but you must verify
                      before applying.
                    </p>
                    <button
                      className="btn btn-warning btn-sm"
                      disabled={sending}
                      onClick={handleResend}
                      type="button"
                    >
                      {sending ? 'Sending...' : 'Resend verification email'}
                    </button>
                  </div>
                )}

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

                <dl className="row mb-0">
                  <dt className="col-sm-3 text-secondary fw-normal">Email</dt>
                  <dd className="col-sm-9">{user?.email}</dd>

                  <dt className="col-sm-3 text-secondary fw-normal">Mobile</dt>
                  <dd className="col-sm-9">{user?.phone ?? 'Not provided'}</dd>

                  <dt className="col-sm-3 text-secondary fw-normal">Account type</dt>
                  <dd className="col-sm-9 text-capitalize">{user?.user_type?.replace('_', ' ')}</dd>

                  <dt className="col-sm-3 text-secondary fw-normal">Email status</dt>
                  <dd className="col-sm-9">
                    {user?.email_verified ? (
                      <span className="badge text-bg-success">Verified</span>
                    ) : (
                      <span className="badge text-bg-warning">Unverified</span>
                    )}
                  </dd>

                  {roles.length > 0 && (
                    <>
                      <dt className="col-sm-3 text-secondary fw-normal">Roles</dt>
                      <dd className="col-sm-9">
                        <div className="d-flex flex-wrap gap-1">
                          {roles.map((role) => (
                            <span className="badge text-bg-primary text-capitalize" key={role}>
                              {role.replace(/_/g, ' ')}
                            </span>
                          ))}
                        </div>
                      </dd>
                    </>
                  )}
                </dl>
              </div>
            </div>
          </div>

          <div className="col-lg-4">
            <div className="card border-0 shadow-sm">
              <div className="card-body p-4">
                <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Next steps</h2>
                <ul className="list-unstyled d-grid gap-3 mb-0">
                  <li>
                    <Link className="fw-medium" to="/dashboard">
                      Complete your candidate profile
                    </Link>
                    <div className="small text-secondary">Add experience, skills and your CV.</div>
                  </li>
                  <li>
                    <Link className="fw-medium" to="/applications">
                      My applications
                    </Link>
                    <div className="small text-secondary">Track the status of every job you applied for.</div>
                  </li>
                  <li>
                    <Link className="fw-medium" to="/jobs">
                      Browse jobs
                    </Link>
                    <div className="small text-secondary">Find your next opportunity and apply in minutes.</div>
                  </li>
                </ul>
                <button
                  className="btn btn-outline-secondary btn-sm mt-4"
                  onClick={() => refreshUser()}
                  type="button"
                >
                  Refresh account
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}

export default Dashboard
