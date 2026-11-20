import { useCallback, useEffect, useMemo, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import ApplicationProgress from '../components/ApplicationProgress'
import ApplicationStatusBadge from '../components/ApplicationStatusBadge'
import Pagination from '../components/Pagination'
import api, { getErrorMessage } from '../lib/api'
import { STATUS_TABS, statusMeta } from '../lib/applicationStatus'
import { formatDate, timeAgo } from '../lib/format'

const SORT_OPTIONS = [
  { value: 'latest', label: 'Newest first' },
  { value: 'oldest', label: 'Oldest first' },
  { value: 'status', label: 'By status' },
]

function StatCard({ hint, label, tone, value }) {
  return (
    <div className={`app-stat-card tone-${tone}`}>
      <div className="app-stat-label">{label}</div>
      <div className="app-stat-value">{value}</div>
      <div className="app-stat-hint">{hint}</div>
    </div>
  )
}

function MyApplications() {
  const location = useLocation()
  const [applications, setApplications] = useState([])
  const [meta, setMeta] = useState(null)
  const [summary, setSummary] = useState(null)
  const [status, setStatus] = useState('')
  const [search, setSearch] = useState('')
  const [debouncedSearch, setDebouncedSearch] = useState('')
  const [sort, setSort] = useState('latest')
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState(location.state?.message ?? '')
  const [busyId, setBusyId] = useState(null)
  const [reloadToken, setReloadToken] = useState(0)

  useEffect(() => {
    const timer = setTimeout(() => setDebouncedSearch(search.trim()), 350)
    return () => clearTimeout(timer)
  }, [search])

  const loadSummary = useCallback(async () => {
    try {
      const response = await api.get('/candidate/applications/summary')
      setSummary(response.data.data)
    } catch {
      setSummary(null)
    }
  }, [])

  useEffect(() => {
    loadSummary()
  }, [loadSummary])

  useEffect(() => {
    let active = true
    setLoading(true)
    setError('')

    api
      .get('/candidate/applications', {
        params: {
          status: status || undefined,
          search: debouncedSearch || undefined,
          sort,
          page,
          per_page: 10,
        },
      })
      .then((response) => {
        if (!active) {
          return
        }

        setApplications(response.data.data)
        setMeta(response.data.meta ?? null)
      })
      .catch((requestError) => {
        if (active) {
          setError(getErrorMessage(requestError))
          setApplications([])
          setMeta(null)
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
  }, [status, debouncedSearch, sort, page, reloadToken])

  useEffect(() => {
    setPage(1)
  }, [status, debouncedSearch, sort])

  const counts = useMemo(() => summary?.by_status ?? {}, [summary])

  const withdraw = async (application) => {
    if (!window.confirm(`Withdraw your application for "${application.job?.title ?? 'this job'}"?`)) {
      return
    }

    setBusyId(application.id)
    setNotice('')
    setError('')

    try {
      const response = await api.post(`/candidate/applications/${application.id}/withdraw`)
      setNotice(response.data.message ?? 'Application withdrawn.')
      loadSummary()
      setReloadToken((token) => token + 1)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusyId(null)
    }
  }

  return (
    <div className="bg-brand-soft py-5 min-vh-100">
      <div className="container py-3">
        <div className="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
          <div>
            <p className="text-primary-brand fw-semibold small text-uppercase mb-1">Job tracker</p>
            <h1 className="h3 fw-bold mb-1">My applications</h1>
            <p className="text-secondary mb-0">
              Track every job you have applied for and follow each step of the hiring process.
            </p>
          </div>
          <Link className="btn btn-primary" to="/jobs">
            Find more jobs
          </Link>
        </div>

        <div className="row g-3 mb-4">
          <div className="col-6 col-xl-3">
            <StatCard hint="All time" label="Total applications" tone="primary" value={summary?.total ?? 0} />
          </div>
          <div className="col-6 col-xl-3">
            <StatCard hint="Awaiting decision" label="In progress" tone="info" value={summary?.active ?? 0} />
          </div>
          <div className="col-6 col-xl-3">
            <StatCard hint="Upcoming" label="Interviews" tone="warning" value={summary?.upcoming_interviews ?? 0} />
          </div>
          <div className="col-6 col-xl-3">
            <StatCard hint="Selected" label="Offers" tone="success" value={summary?.offers ?? 0} />
          </div>
        </div>

        <div className="card border-0 shadow-sm mb-4">
          <div className="card-body p-3 p-md-4">
            <div className="d-flex flex-column flex-lg-row gap-3 justify-content-between">
              <div className="application-tabs" role="tablist">
                {STATUS_TABS.map((tab) => {
                  const count = tab.value === '' ? summary?.total ?? 0 : counts[tab.value] ?? 0

                  return (
                    <button
                      aria-selected={status === tab.value}
                      className={`application-tab ${status === tab.value ? 'is-active' : ''}`}
                      key={tab.label}
                      onClick={() => setStatus(tab.value)}
                      role="tab"
                      type="button"
                    >
                      {tab.label}
                      <span className="application-tab-count">{count}</span>
                    </button>
                  )
                })}
              </div>
            </div>

            <div className="row g-2 mt-1">
              <div className="col-12 col-md-6 col-lg-5">
                <label className="visually-hidden" htmlFor="application-search">
                  Search applications
                </label>
                <input
                  className="form-control"
                  id="application-search"
                  onChange={(event) => setSearch(event.target.value)}
                  placeholder="Search by job title or location"
                  type="search"
                  value={search}
                />
              </div>
              <div className="col-12 col-md-6 col-lg-3">
                <label className="visually-hidden" htmlFor="application-sort">
                  Sort applications
                </label>
                <select
                  className="form-select"
                  id="application-sort"
                  onChange={(event) => setSort(event.target.value)}
                  value={sort}
                >
                  {SORT_OPTIONS.map((option) => (
                    <option key={option.value} value={option.value}>
                      {option.label}
                    </option>
                  ))}
                </select>
              </div>
            </div>
          </div>
        </div>

        {notice && (
          <div className="alert alert-success alert-dismissible" role="alert">
            {notice}
            <button aria-label="Close" className="btn-close" onClick={() => setNotice('')} type="button" />
          </div>
        )}

        {error && (
          <div className="alert alert-danger alert-dismissible" role="alert">
            {error}
            <button aria-label="Close" className="btn-close" onClick={() => setError('')} type="button" />
          </div>
        )}

        {loading ? (
          <div className="card border-0 shadow-sm">
            <div className="card-body p-5 text-center">
              <div className="spinner-border text-primary" role="status">
                <span className="visually-hidden">Loading applications...</span>
              </div>
              <p className="text-secondary mt-3 mb-0">Loading your applications...</p>
            </div>
          </div>
        ) : applications.length === 0 ? (
          <div className="card border-0 shadow-sm">
            <div className="card-body p-5 text-center">
              <div className="app-empty-mark mx-auto mb-3">M</div>
              <h2 className="h5 fw-bold mb-2">
                {debouncedSearch || status ? 'No applications match these filters' : 'You have not applied to any jobs yet'}
              </h2>
              <p className="text-secondary mb-4">
                {debouncedSearch || status
                  ? 'Try a different status or clear your search to see more applications.'
                  : 'When you apply for a job, you can track its progress here, just like a delivery tracker.'}
              </p>
              {debouncedSearch || status ? (
                <button
                  className="btn btn-outline-secondary"
                  onClick={() => {
                    setStatus('')
                    setSearch('')
                  }}
                  type="button"
                >
                  Clear filters
                </button>
              ) : (
                <Link className="btn btn-primary" to="/jobs">
                  Browse jobs
                </Link>
              )}
            </div>
          </div>
        ) : (
          <div className="d-grid gap-3">
            {applications.map((application) => {
              const job = application.job
              const statusInfo = statusMeta(application.status)
              const interview = application.latest_interview

              return (
                <article className="card border-0 shadow-sm application-card" key={application.id}>
                  <div className="card-body p-4">
                    <div className="d-flex flex-column flex-sm-row justify-content-between gap-2">
                      <div>
                        <h2 className="h5 fw-semibold mb-1">
                          {job ? (
                            <Link className="text-decoration-none text-reset" to={`/jobs/${job.slug}`}>
                              {job.title}
                            </Link>
                          ) : (
                            'Job no longer available'
                          )}
                        </h2>
                        <div className="small text-secondary d-flex flex-wrap align-items-center gap-2">
                          <span>{job?.location || 'Location not specified'}</span>
                          {job?.employment_type && (
                            <>
                              <span aria-hidden="true">•</span>
                              <span>{job.employment_type}</span>
                            </>
                          )}
                          {job?.job_category && (
                            <>
                              <span aria-hidden="true">•</span>
                              <span>{job.job_category}</span>
                            </>
                          )}
                        </div>
                      </div>
                      <div className="text-sm-end">
                        <ApplicationStatusBadge status={application.status} />
                        <div className="small text-secondary mt-1">
                          Applied {formatDate(application.created_at)}
                        </div>
                      </div>
                    </div>

                    <p className="small text-secondary mt-3 mb-2">{statusInfo.description}</p>
                    <ApplicationProgress compact status={application.status} />

                    {interview?.status === 'scheduled' && (
                      <div className="alert alert-warning d-flex flex-wrap align-items-center gap-2 py-2 px-3 mt-3 mb-0">
                        <strong className="small">Interview scheduled</strong>
                        <span className="small">
                          {formatDate(interview.interview_date)}
                          {interview.interview_time ? ` at ${interview.interview_time}` : ''}
                          {interview.type_label ? ` · ${interview.type_label}` : ''}
                        </span>
                      </div>
                    )}

                    <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                      <span className="small text-secondary">{timeAgo(application.created_at)}</span>
                      <div className="d-flex flex-wrap gap-2">
                        {job && (
                          <Link className="btn btn-sm btn-outline-secondary" to={`/jobs/${job.slug}`}>
                            View job
                          </Link>
                        )}
                        <Link className="btn btn-sm btn-primary" to={`/applications/${application.id}`}>
                          View details
                        </Link>
                        {application.can_withdraw && (
                          <button
                            className="btn btn-sm btn-outline-danger"
                            disabled={busyId === application.id}
                            onClick={() => withdraw(application)}
                            type="button"
                          >
                            {busyId === application.id ? 'Withdrawing...' : 'Withdraw'}
                          </button>
                        )}
                      </div>
                    </div>
                  </div>
                </article>
              )
            })}
          </div>
        )}

        <Pagination meta={meta} onPageChange={setPage} />
      </div>
    </div>
  )
}

export default MyApplications
