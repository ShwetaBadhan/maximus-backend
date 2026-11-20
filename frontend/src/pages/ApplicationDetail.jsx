import { useEffect, useMemo, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import ApplicationProgress from '../components/ApplicationProgress'
import ApplicationStatusBadge from '../components/ApplicationStatusBadge'
import api, { getErrorMessage } from '../lib/api'
import { statusMeta } from '../lib/applicationStatus'
import { formatDate, formatDateTime, formatSalary } from '../lib/format'

const INTERVIEW_BADGE = {
  scheduled: 'text-bg-primary',
  completed: 'text-bg-success',
  cancelled: 'text-bg-danger',
  rescheduled: 'text-bg-warning',
  no_show: 'text-bg-secondary',
}

function InterviewBadge({ status, label }) {
  return (
    <span className={`badge rounded-pill ${INTERVIEW_BADGE[status] ?? 'text-bg-secondary'}`}>
      {label ?? status ?? 'Interview'}
    </span>
  )
}

function ApplicationDetail() {
  const { id } = useParams()
  const navigate = useNavigate()
  const [application, setApplication] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [busy, setBusy] = useState(false)
  const [confirmWithdraw, setConfirmWithdraw] = useState(false)

  useEffect(() => {
    let active = true
    setLoading(true)
    setError('')

    api
      .get(`/candidate/applications/${id}`)
      .then((response) => {
        if (active) {
          setApplication(response.data.data)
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
  }, [id])

  const timeline = useMemo(() => {
    if (!application) {
      return []
    }

    const histories = [...(application.histories ?? [])].sort(
      (a, b) => new Date(a.created_at ?? 0) - new Date(b.created_at ?? 0),
    )

    if (histories.length === 0) {
      return [
        {
          id: 'submitted',
          to_status: application.status,
          created_at: application.created_at,
          note: 'Application submitted.',
        },
      ]
    }

    return histories
  }, [application])

  const withdraw = async () => {
    setBusy(true)
    setError('')
    setNotice('')

    try {
      const response = await api.post(`/candidate/applications/${application.id}/withdraw`)
      setApplication((current) => ({ ...current, ...response.data.data }))
      setNotice(response.data.message ?? 'Application withdrawn.')
      setConfirmWithdraw(false)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
      setConfirmWithdraw(false)
    } finally {
      setBusy(false)
    }
  }

  if (loading) {
    return (
      <div className="d-flex justify-content-center py-5">
        <div className="spinner-border text-primary" role="status">
          <span className="visually-hidden">Loading application...</span>
        </div>
      </div>
    )
  }

  if (!application) {
    return (
      <div className="auth-shell">
        <div className="text-center">
          <h1 className="h4 fw-bold mb-2">Application not found</h1>
          <p className="text-secondary mb-4">{error || 'This application could not be loaded.'}</p>
          <Link className="btn btn-primary" to="/applications">
            Back to my applications
          </Link>
        </div>
      </div>
    )
  }

  const job = application.job
  const meta = statusMeta(application.status)
  const interviews = application.interviews ?? []

  return (
    <div className="bg-brand-soft py-5 min-vh-100">
      <div className="container py-3">
        <Link className="small text-decoration-none" to="/applications">
          ← Back to my applications
        </Link>

        <div className="card border-0 shadow-sm mt-3 mb-4">
          <div className="card-body p-4 p-md-5">
            <div className="d-flex flex-column flex-lg-row justify-content-between gap-3">
              <div>
                <div className="d-flex flex-wrap align-items-center gap-2 mb-2">
                  <ApplicationStatusBadge status={application.status} />
                  <span className="small text-secondary">
                    Applied {formatDate(application.created_at)}
                  </span>
                </div>
                <h1 className="h3 fw-bold mb-1">
                  {job ? (
                    <Link className="text-decoration-none text-reset" to={`/jobs/${job.slug}`}>
                      {job.title}
                    </Link>
                  ) : (
                    'Job no longer available'
                  )}
                </h1>
                <div className="text-secondary">
                  {job?.location || 'Location not specified'}
                  {job?.employment_type ? ` · ${job.employment_type}` : ''}
                  {job?.job_category ? ` · ${job.job_category}` : ''}
                </div>
              </div>

              <div className="d-flex flex-column align-items-lg-end gap-2">
                {job && (
                  <Link className="btn btn-outline-secondary btn-sm" to={`/jobs/${job.slug}`}>
                    View job posting
                  </Link>
                )}
                {application.can_withdraw && (
                  <button
                    className="btn btn-outline-danger btn-sm"
                    onClick={() => setConfirmWithdraw(true)}
                    type="button"
                  >
                    Withdraw application
                  </button>
                )}
              </div>
            </div>

            <p className="text-secondary mt-4 mb-2">{meta.description}</p>
            <ApplicationProgress status={application.status} />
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

        {confirmWithdraw && (
          <div className="card border-danger border-2 shadow-sm mb-4">
            <div className="card-body p-4">
              <h2 className="h6 fw-bold mb-2">Withdraw this application?</h2>
              <p className="text-secondary small mb-3">
                This will tell the recruiter you are no longer interested. You can apply again later while the job
                is still open.
              </p>
              <div className="d-flex gap-2">
                <button className="btn btn-danger btn-sm" disabled={busy} onClick={withdraw} type="button">
                  {busy ? 'Withdrawing...' : 'Yes, withdraw'}
                </button>
                <button
                  className="btn btn-outline-secondary btn-sm"
                  disabled={busy}
                  onClick={() => setConfirmWithdraw(false)}
                  type="button"
                >
                  Keep application
                </button>
              </div>
            </div>
          </div>
        )}

        <div className="row g-4">
          <div className="col-lg-8">
            <section className="card border-0 shadow-sm mb-4">
              <div className="card-body p-4 p-md-5">
                <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Application timeline</h2>
                <ul className="application-timeline mb-0">
                  {timeline.map((event) => {
                    const eventMeta = statusMeta(event.to_status)

                    return (
                      <li className="application-timeline-item" key={event.id}>
                        <span className={`application-timeline-dot ${eventMeta.dot}`} aria-hidden="true" />
                        <div className="fw-medium">{eventMeta.label}</div>
                        <div className="small text-secondary">
                          {formatDateTime(event.created_at)}
                          {event.from_status ? ` · moved from ${statusMeta(event.from_status).label}` : ''}
                        </div>
                        {event.note && <p className="small mb-0 mt-1">{event.note}</p>}
                      </li>
                    )
                  })}
                </ul>
              </div>
            </section>

            <section className="card border-0 shadow-sm mb-4">
              <div className="card-body p-4 p-md-5">
                <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Interviews</h2>
                {interviews.length === 0 ? (
                  <p className="text-secondary small mb-0">
                    No interviews scheduled yet. We will update this section when the recruiter schedules one.
                  </p>
                ) : (
                  <div className="d-grid gap-3">
                    {interviews.map((interview) => (
                      <div className="border rounded-3 p-3" key={interview.id}>
                        <div className="d-flex flex-wrap justify-content-between gap-2">
                          <div>
                            <div className="fw-semibold">
                              {formatDate(interview.interview_date)}
                              {interview.interview_time ? ` at ${interview.interview_time}` : ''}
                            </div>
                            <div className="small text-secondary">
                              {interview.type_label ?? 'Interview'}
                              {interview.duration_minutes ? ` · ${interview.duration_minutes} minutes` : ''}
                              {interview.interviewer_name ? ` · ${interview.interviewer_name}` : ''}
                            </div>
                          </div>
                          <InterviewBadge label={interview.status_label} status={interview.status} />
                        </div>

                        {(interview.meeting_link || interview.location) && (
                          <div className="d-flex flex-wrap gap-2 mt-3">
                            {interview.meeting_link && (
                              <a
                                className="btn btn-sm btn-primary"
                                href={interview.meeting_link}
                                rel="noreferrer"
                                target="_blank"
                              >
                                Join meeting
                              </a>
                            )}
                            {interview.location && (
                              <span className="small text-secondary align-self-center">
                                Location: {interview.location}
                              </span>
                            )}
                          </div>
                        )}
                      </div>
                    ))}
                  </div>
                )}
              </div>
            </section>

            <section className="card border-0 shadow-sm">
              <div className="card-body p-4 p-md-5">
                <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Your application</h2>
                <h3 className="h6 fw-semibold">Cover letter</h3>
                <p className="text-secondary mb-4" style={{ whiteSpace: 'pre-line' }}>
                  {application.cover_letter || 'No cover letter was submitted.'}
                </p>

                {application.additional_information && (
                  <>
                    <h3 className="h6 fw-semibold">Additional information</h3>
                    <p className="text-secondary mb-0" style={{ whiteSpace: 'pre-line' }}>
                      {application.additional_information}
                    </p>
                  </>
                )}
              </div>
            </section>
          </div>

          <div className="col-lg-4">
            <section className="card border-0 shadow-sm mb-4">
              <div className="card-body p-4">
                <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Job overview</h2>
                <dl className="row small mb-0">
                  <dt className="col-5 text-secondary fw-normal">Location</dt>
                  <dd className="col-7 text-end">{job?.location || '—'}</dd>

                  <dt className="col-5 text-secondary fw-normal">Category</dt>
                  <dd className="col-7 text-end">{job?.job_category || '—'}</dd>

                  <dt className="col-5 text-secondary fw-normal">Employment</dt>
                  <dd className="col-7 text-end">{job?.employment_type || '—'}</dd>

                  <dt className="col-5 text-secondary fw-normal">Experience</dt>
                  <dd className="col-7 text-end">{job?.experience_level || '—'}</dd>

                  <dt className="col-5 text-secondary fw-normal">Salary</dt>
                  <dd className="col-7 text-end">{job ? formatSalary(job) : '—'}</dd>

                  <dt className="col-5 text-secondary fw-normal">Deadline</dt>
                  <dd className="col-7 text-end">
                    {job?.application_deadline ? formatDate(job.application_deadline) : 'Open until filled'}
                  </dd>

                  <dt className="col-5 text-secondary fw-normal">Job status</dt>
                  <dd className="col-7 text-end">{job?.is_open ? 'Open' : 'Closed'}</dd>
                </dl>
              </div>
            </section>

            <section className="card border-0 shadow-sm">
              <div className="card-body p-4">
                <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">CV submitted</h2>
                <div className="small text-secondary mb-3">
                  {application.cv_original_name || 'No CV attached'}
                </div>
                <button className="btn btn-outline-secondary btn-sm w-100" onClick={() => navigate('/jobs')} type="button">
                  Browse similar jobs
                </button>
              </div>
            </section>
          </div>
        </div>
      </div>
    </div>
  )
}

export default ApplicationDetail
