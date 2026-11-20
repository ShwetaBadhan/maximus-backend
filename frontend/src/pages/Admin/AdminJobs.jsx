import { useEffect, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import Pagination from '../../components/Pagination'
import SearchableSelect from '../../components/admin/SearchableSelect'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'
import { formatDate } from '../../lib/format'

const statusClasses = {
  draft: 'text-bg-secondary',
  scheduled: 'text-bg-info',
  published: 'text-bg-success',
  closed: 'text-bg-dark',
  archived: 'text-bg-light text-secondary border',
}

const initialFilters = {
  status: 'all',
  keyword: '',
  company_id: '',
  location: '',
  work_mode: '',
  is_featured: '',
  sort: 'latest',
}

function AdminJobs() {
  const { hasPermission } = useAuth()
  const location = useLocation()

  const canCreate = hasPermission('jobs.create')
  const canEdit = hasPermission('jobs.edit')
  const canPublish = hasPermission('jobs.publish')
  const canClose = hasPermission('jobs.close')
  const canDelete = hasPermission('jobs.delete')

  const [filters, setFilters] = useState(initialFilters)
  const [appliedFilters, setAppliedFilters] = useState(initialFilters)
  const [page, setPage] = useState(1)
  const [jobs, setJobs] = useState([])
  const [companies, setCompanies] = useState([])
  const [meta, setMeta] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState(location.state?.message ?? '')
  const [refreshToken, setRefreshToken] = useState(0)
  const [busyId, setBusyId] = useState(null)

  useEffect(() => {
    api.get('/admin/companies/options?active_only=1')
      .then((response) => setCompanies(response.data.data ?? []))
      .catch(() => setCompanies([]))
  }, [])

  useEffect(() => {
    let active = true
    const params = new URLSearchParams()

    Object.entries(appliedFilters).forEach(([key, value]) => {
      if (value !== '' && !(key === 'status' && value === 'all') && !(key === 'sort' && value === 'latest')) {
        params.set(key, value)
      }
    })

    params.set('page', String(page))

    setLoading(true)
    setError('')

    api
      .get(`/admin/jobs?${params.toString()}`)
      .then((response) => {
        if (active) {
          setJobs(response.data.data)
          setMeta(response.data.meta)
        }
      })
      .catch((requestError) => {
        if (active) {
          setError(getErrorMessage(requestError))
        }
      })
      .finally(() => {
        if (active) {
          setLoading(false)
        }
      })

    return () => {
      active = false
    }
  }, [appliedFilters, page, refreshToken])

  const refresh = () => setRefreshToken((value) => value + 1)

  const handleChange = (event) => {
    const { name, value } = event.target
    setFilters((current) => ({ ...current, [name]: value }))
  }

  const handleSubmit = (event) => {
    event.preventDefault()
    setPage(1)
    setAppliedFilters({ ...filters })
  }

  const clearFilters = () => {
    setFilters(initialFilters)
    setAppliedFilters(initialFilters)
    setPage(1)
  }

  const runAction = async (job, action, payload) => {
    setBusyId(job.id)
    setError('')
    setNotice('')

    try {
      const response = await api.post(`/admin/jobs/${job.id}/${action}`, payload)
      setNotice(response.data.message ?? 'Job updated.')
      refresh()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusyId(null)
    }
  }

  const handleDelete = async (job) => {
    if (!window.confirm(`Delete "${job.title}"? This can be restored from the database but removes it from the portal.`)) {
      return
    }

    setBusyId(job.id)
    setError('')
    setNotice('')

    try {
      await api.delete(`/admin/jobs/${job.id}`)
      setNotice('Job deleted.')
      refresh()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusyId(null)
    }
  }

  const handleSchedule = (job) => {
    const input = window.prompt('Schedule publish date/time (YYYY-MM-DD HH:mm)', '')

    if (!input) {
      return
    }

    const date = new Date(input.replace(' ', 'T'))

    if (Number.isNaN(date.getTime())) {
      setError('Invalid schedule date/time.')
      return
    }

    runAction(job, 'schedule', { scheduled_at: date.toISOString() })
  }

  return (
    <div>
      <div className="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
          <h1 className="h3 fw-bold mb-1">Jobs</h1>
          <p className="text-secondary mb-0">Create, publish and manage job vacancies.</p>
        </div>
        {canCreate && (
          <Link className="btn btn-primary" to="/admin/jobs/create">
            New job
          </Link>
        )}
      </div>

      {notice && (
        <div className="alert alert-success alert-dismissible" role="alert">
          {notice}
          <button className="btn-close" onClick={() => setNotice('')} type="button" />
        </div>
      )}

      {error && (
        <div className="alert alert-danger alert-dismissible" role="alert">
          {error}
          <button className="btn-close" onClick={() => setError('')} type="button" />
        </div>
      )}

      <form className="card border-0 shadow-sm mb-4" onSubmit={handleSubmit}>
        <div className="card-body p-3">
          <div className="row g-2 align-items-end">
            <div className="col-md-3">
              <label className="form-label small fw-medium" htmlFor="admin-keyword">
                Keyword
              </label>
              <input
                className="form-control"
                id="admin-keyword"
                name="keyword"
                onChange={handleChange}
                placeholder="Title or location"
                value={filters.keyword}
              />
            </div>
            <div className="col-md-2">
              <label className="form-label small fw-medium" htmlFor="admin-company">Company</label>
              <SearchableSelect
                id="admin-company"
                name="company_id"
                onChange={handleChange}
                options={companies.map((company) => ({ value: company.id, label: `${company.company_id} | ${company.name}` }))}
                placeholder="All companies"
                value={filters.company_id}
              />
            </div>
            <div className="col-md-2">
              <label className="form-label small fw-medium" htmlFor="admin-location">Location</label>
              <input className="form-control" id="admin-location" name="location" onChange={handleChange} placeholder="City or location" value={filters.location} />
            </div>
            <div className="col-md-2">
              <label className="form-label small fw-medium" htmlFor="admin-work-mode">Work mode</label>
              <select className="form-select" id="admin-work-mode" name="work_mode" onChange={handleChange} value={filters.work_mode}>
                <option value="">Any</option>
                <option value="onsite">On-site</option>
                <option value="remote">Remote</option>
                <option value="hybrid">Hybrid</option>
              </select>
            </div>
            <div className="col-md-2">
              <label className="form-label small fw-medium" htmlFor="admin-status">
                Status
              </label>
              <select className="form-select" id="admin-status" name="status" onChange={handleChange} value={filters.status}>
                <option value="all">All</option>
                <option value="draft">Draft</option>
                <option value="scheduled">Scheduled</option>
                <option value="published">Published</option>
                <option value="closed">Closed</option>
              </select>
            </div>
            <div className="col-md-2">
              <label className="form-label small fw-medium" htmlFor="admin-featured">
                Featured
              </label>
              <select className="form-select" id="admin-featured" name="is_featured" onChange={handleChange} value={filters.is_featured}>
                <option value="">Any</option>
                <option value="1">Featured</option>
                <option value="0">Not featured</option>
              </select>
            </div>
            <div className="col-md-2">
              <label className="form-label small fw-medium" htmlFor="admin-sort">
                Sort
              </label>
              <select className="form-select" id="admin-sort" name="sort" onChange={handleChange} value={filters.sort}>
                <option value="latest">Newest</option>
                <option value="title">Title</option>
                <option value="published_at">Published</option>
                <option value="deadline">Deadline</option>
                <option value="status">Status</option>
              </select>
            </div>
            <div className="col-md-3 d-flex gap-2">
              <button className="btn btn-primary flex-grow-1" type="submit">
                Filter
              </button>
              <button className="btn btn-outline-secondary" onClick={clearFilters} type="button">
                Reset
              </button>
            </div>
          </div>
        </div>
      </form>

      <div className="card border-0 shadow-sm">
        <div className="table-responsive">
          <table className="table table-hover align-middle mb-0">
            <thead className="table-light">
              <tr>
                <th>Job</th>
                <th>Company</th>
                <th>Work mode</th>
                <th>Status</th>
                <th>Deadline</th>
                <th className="text-end">Views</th>
                <th className="text-end">Applications</th>
                <th className="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              {loading ? (
                <tr>
                  <td className="text-center py-5" colSpan="8">
                    <div className="spinner-border spinner-border-sm text-primary me-2" role="status" />
                    Loading jobs...
                  </td>
                </tr>
              ) : jobs.length === 0 ? (
                <tr>
                  <td className="text-center text-secondary py-5" colSpan="8">
                    No jobs found.
                  </td>
                </tr>
              ) : (
                jobs.map((job) => (
                  <tr key={job.id}>
                    <td>
                      <div className="fw-semibold">
                        {canEdit ? (
                          <Link className="text-decoration-none" to={`/admin/jobs/${job.id}/edit`}>
                            {job.title}
                          </Link>
                        ) : (
                          job.title
                        )}
                      </div>
                      <div className="small text-secondary">
                        <span className="text-secondary">{job.job_id}</span> · {job.job_category?.name ?? 'No category'} · {job.location}
                        {job.is_featured && <span className="badge text-bg-warning ms-2">Featured</span>}
                      </div>
                    </td>
                    <td>
                      {job.company ? (
                        <div>
                          <div className="small fw-semibold">{job.company.name}</div>
                          <div className="small text-secondary">{job.company.company_id}</div>
                        </div>
                      ) : (
                        <span className="text-secondary">Unassigned</span>
                      )}
                    </td>
                    <td><span className="badge text-bg-light border">{job.work_mode_label ?? job.work_mode ?? 'On-site'}</span></td>
                    <td>
                      <span className={`badge ${statusClasses[job.status] ?? 'text-bg-secondary'}`}>
                        {job.status_label}
                      </span>
                    </td>
                    <td className="small">{job.application_deadline ? formatDate(job.application_deadline) : '—'}</td>
                    <td className="text-end small">{job.views_count}</td>
                    <td className="text-end small">{job.applications_count}</td>
                    <td className="text-end">
                      {canEdit || canPublish || canClose || canDelete ? (
                        <div className="d-flex flex-wrap justify-content-end gap-1">
                          {canPublish && job.status !== 'published' && job.status !== 'closed' && (
                            <button
                              className="btn btn-sm btn-outline-success"
                              disabled={busyId === job.id}
                              onClick={() => runAction(job, 'publish')}
                              type="button"
                            >
                              Publish
                            </button>
                          )}

                          {canPublish && job.status === 'published' && (
                            <button
                              className="btn btn-sm btn-outline-secondary"
                              disabled={busyId === job.id}
                              onClick={() => runAction(job, 'unpublish')}
                              type="button"
                            >
                              Unpublish
                            </button>
                          )}

                          {canClose && job.status !== 'closed' && (
                            <button
                              className="btn btn-sm btn-outline-dark"
                              disabled={busyId === job.id}
                              onClick={() => runAction(job, 'close')}
                              type="button"
                            >
                              Close
                            </button>
                          )}

                          {canEdit && (
                            <button
                              className="btn btn-sm btn-outline-warning"
                              disabled={busyId === job.id}
                              onClick={() => runAction(job, 'feature', { is_featured: !job.is_featured })}
                              type="button"
                            >
                              {job.is_featured ? 'Unfeature' : 'Feature'}
                            </button>
                          )}

                          {canPublish && job.status === 'draft' && (
                            <button
                              className="btn btn-sm btn-outline-info"
                              disabled={busyId === job.id}
                              onClick={() => handleSchedule(job)}
                              type="button"
                            >
                              Schedule
                            </button>
                          )}

                          {canDelete && (
                            <button
                              className="btn btn-sm btn-outline-danger"
                              disabled={busyId === job.id}
                              onClick={() => handleDelete(job)}
                              type="button"
                            >
                              Delete
                            </button>
                          )}
                        </div>
                      ) : (
                        <span className="small text-secondary">View only</span>
                      )}
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>

        {meta && (
          <div className="card-body border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 py-3">
            <span className="small text-secondary">
              {meta.total} job{meta.total === 1 ? '' : 's'}
            </span>
            <Pagination meta={meta} onPageChange={setPage} />
          </div>
        )}
      </div>
    </div>
  )
}

export default AdminJobs
