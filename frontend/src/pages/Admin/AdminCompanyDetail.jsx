import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import StatusBadge from '../../components/admin/StatusBadge'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'
import { formatDate } from '../../lib/format'

function AdminCompanyDetail() {
  const { id } = useParams()
  const { hasPermission } = useAuth()
  const [company, setCompany] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true
    setLoading(true)
    setError('')

    api.get(`/admin/companies/${id}`)
      .then((response) => {
        if (active) setCompany(response.data.data)
      })
      .catch((requestError) => {
        if (active) setError(getErrorMessage(requestError))
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => {
      active = false
    }
  }, [id])

  if (loading) {
    return (
      <div className="d-flex justify-content-center py-5">
        <div className="spinner-border text-primary" role="status"><span className="visually-hidden">Loading...</span></div>
      </div>
    )
  }

  if (error || !company) {
    return (
      <div>
        <Link className="small text-decoration-none" to="/admin/companies">Back to companies</Link>
        <Alert variant="danger" onClose={() => setError('')}>{error || 'Company not found.'}</Alert>
      </div>
    )
  }

  return (
    <div>
      <div className="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
        <div>
          <Link className="small text-decoration-none" to="/admin/companies">Back to companies</Link>
          <div className="d-flex align-items-center gap-3 mt-2">
            {company.logo_url ? (
              <img alt="" className="rounded border object-fit-contain bg-white p-1" height="64" src={company.logo_url} width="64" />
            ) : (
              <span className="admin-avatar fs-5">{company.name.slice(0, 2).toUpperCase()}</span>
            )}
            <div>
              <h1 className="h3 fw-bold mb-1">{company.name}</h1>
              <div className="small text-secondary">{company.company_id}</div>
            </div>
          </div>
        </div>
        {hasPermission('companies.edit') && (
          <Link className="btn btn-primary" to={`/admin/companies/${company.id}/edit`}>Edit company</Link>
        )}
      </div>

      <div className="row g-4">
        <div className="col-lg-8">
          <div className="admin-page-card p-4 mb-4">
            <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Short introduction</h2>
            {company.short_introduction ? (
              <p className="mb-0" style={{ whiteSpace: 'pre-wrap' }}>{company.short_introduction}</p>
            ) : (
              <p className="text-secondary mb-0">No short introduction provided.</p>
            )}
          </div>

          <div className="admin-page-card p-4">
            <div className="d-flex justify-content-between align-items-center mb-3">
              <h2 className="h6 text-uppercase text-secondary fw-semibold mb-0">Jobs</h2>
              <span className="badge text-bg-light border">{company.jobs_count ?? company.jobs?.length ?? 0} total</span>
            </div>
            {(company.jobs ?? []).length === 0 ? (
              <p className="text-secondary mb-0">No jobs are assigned to this company.</p>
            ) : (
              <div className="table-responsive">
                <table className="table align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Job</th>
                      <th>Category</th>
                      <th>Type</th>
                      <th>Status</th>
                      <th>Created</th>
                    </tr>
                  </thead>
                  <tbody>
                    {company.jobs.map((job) => (
                      <tr key={job.id}>
                        <td>
                          <div className="fw-semibold">{job.title}</div>
                          <div className="small text-secondary">{job.job_id} {job.location ? `· ${job.location}` : ''}</div>
                        </td>
                        <td>{job.job_category?.name ?? <span className="text-secondary">—</span>}</td>
                        <td>{job.employment_type?.name ?? <span className="text-secondary">—</span>}</td>
                        <td><StatusBadge status={job.status} /></td>
                        <td className="small text-secondary">{formatDate(job.created_at)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>
        </div>

        <div className="col-lg-4">
          <div className="admin-page-card p-4">
            <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Company details</h2>
            <dl className="row small mb-0">
              <dt className="col-5 text-secondary fw-medium">Status</dt>
              <dd className="col-7"><StatusBadge status={company.status} /></dd>
              <dt className="col-5 text-secondary fw-medium">Industries</dt>
              <dd className="col-7">
                {(company.industries ?? []).length === 0 ? <span className="text-secondary">Not set</span> : (
                  <div className="d-flex flex-wrap gap-1">
                    {company.industries.map((industry) => <span className="badge text-bg-light border" key={industry.id}>{industry.name}</span>)}
                  </div>
                )}
              </dd>
              <dt className="col-5 text-secondary fw-medium">Email</dt>
              <dd className="col-7">{company.email || <span className="text-secondary">Not set</span>}</dd>
              <dt className="col-5 text-secondary fw-medium">Phone</dt>
              <dd className="col-7">{company.contact_number || <span className="text-secondary">Not set</span>}</dd>
              <dt className="col-5 text-secondary fw-medium">Website</dt>
              <dd className="col-7">
                {company.website ? (
                  <a href={company.website} rel="noreferrer" target="_blank">{company.website}</a>
                ) : <span className="text-secondary">Not set</span>}
              </dd>
              <dt className="col-5 text-secondary fw-medium">Address</dt>
              <dd className="col-7">{company.address || <span className="text-secondary">Not set</span>}</dd>
              <dt className="col-5 text-secondary fw-medium">Created</dt>
              <dd className="col-7">{formatDate(company.created_at)}</dd>
            </dl>
          </div>
        </div>
      </div>
    </div>
  )
}

export default AdminCompanyDetail
