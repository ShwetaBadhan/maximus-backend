import { useEffect, useState } from 'react'
import { Link, useLocation, useParams } from 'react-router-dom'
import JobCard from '../components/JobCard'
import { useAuth } from '../context/AuthContext'
import api, { getErrorMessage } from '../lib/api'
import { formatDate, formatSalary } from '../lib/format'

function Section({ html, title }) {
  if (!html) {
    return null
  }

  return (
    <section className="mb-4">
      <h2 className="h5 fw-semibold mb-3">{title}</h2>
      <div className="text-secondary lh-lg" dangerouslySetInnerHTML={{ __html: html }} />
    </section>
  )
}

function ApplyAction({ job, onApplied }) {
  const { isAuthenticated } = useAuth()
  const location = useLocation()
  const [applying, setApplying] = useState(false)
  const [error, setError] = useState('')

  if (!job.is_open) {
    return <button className="btn btn-secondary w-100" disabled type="button">Applications closed</button>
  }

  if (!isAuthenticated) {
    return (
      <Link className="btn btn-primary w-100" state={{ from: location.pathname }} to="/login">
        Sign in to apply
      </Link>
    )
  }

  const applyState = job.apply_state

  if (applyState?.reason === 'already_applied') {
    return (
      <>
        <button className="btn btn-success w-100" disabled type="button">Already applied</button>
        <Link className="btn btn-outline-secondary btn-sm w-100 mt-2" to="/applications">
          Track application status
        </Link>
      </>
    )
  }

  // Email verification temporarily disabled for applying.
  // if (applyState?.reason === 'email_unverified' || !user?.email_verified) {
  //   return (
  //     <Link className="btn btn-warning w-100" to="/verify-email">
  //       Verify your email to apply
  //     </Link>
  //   )
  // }

  if (applyState?.reason === 'cv_required') {
    return (
      <Link className="btn btn-primary w-100" to="/dashboard">
        Add a CV to apply
      </Link>
    )
  }

  const handleApply = async () => {
    setApplying(true)
    setError('')
    try {
      await api.post(`/jobs/${job.slug}/apply`)
      onApplied()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setApplying(false)
    }
  }

  return (
    <>
      <button className="btn btn-primary w-100" disabled={applying} onClick={handleApply} type="button">
        {applying ? 'Applying...' : 'Apply now'}
      </button>
      {error && <p className="small text-danger text-center mt-2 mb-0">{error}</p>}
    </>
  )
}

function JobDetail() {
  const { slug } = useParams()
  const [job, setJob] = useState(null)
  const [similar, setSimilar] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  const loadJob = (activeRef = { current: true }) => {
    setLoading(true)
    setError('')
    setJob(null)
    setSimilar([])

    api
      .get(`/jobs/${slug}`)
      .then((response) => {
        if (!activeRef.current) {
          return
        }

        const data = response.data.data
        setJob(data)
        document.title = `${data.meta_title ?? data.title} | Maximus`

        return api.get(`/jobs/${slug}/similar`)
      })
      .then((response) => {
        if (activeRef.current && response) {
          setSimilar(response.data.data)
        }
      })
      .catch((requestError) => {
        if (activeRef.current) {
          setError(getErrorMessage(requestError))
        }
      })
      .finally(() => {
        if (activeRef.current) {
          setLoading(false)
        }
      })
  }

  useEffect(() => {
    const activeRef = { current: true }
    loadJob(activeRef)

    return () => {
      activeRef.current = false
      document.title = 'Maximus | Careers & Recruitment'
    }
  }, [slug])

  if (loading) {
    return (
      <div className="d-flex justify-content-center py-5">
        <div className="spinner-border text-primary" role="status">
          <span className="visually-hidden">Loading job...</span>
        </div>
      </div>
    )
  }

  if (error || !job) {
    return (
      <div className="auth-shell">
        <div className="text-center">
          <h1 className="h3 fw-bold mb-2">{error.includes('not found') ? 'Job not found' : 'Unable to load job'}</h1>
          <p className="text-secondary mb-4">{error}</p>
          <Link className="btn btn-primary" to="/jobs">
            Browse all jobs
          </Link>
        </div>
      </div>
    )
  }

  return (
    <>
      <div className="bg-brand-soft py-4 border-bottom">
        <div className="container">
          <Link className="small text-decoration-none" to="/jobs">
            Back to jobs
          </Link>
          <div className="d-flex flex-column flex-lg-row justify-content-between gap-3 mt-3">
            <div>
              <div className="d-flex flex-wrap align-items-center gap-2 mb-2">
                {job.is_featured && <span className="badge text-bg-warning">Featured</span>}
                <span className={`badge ${job.is_open ? 'text-bg-success' : 'text-bg-secondary'}`}>
                  {job.is_open ? 'Open' : 'Closed'}
                </span>
                {job.job_category && (
                  <span className="badge rounded-pill bg-white text-primary-brand border">
                    {job.job_category.name}
                  </span>
                )}
                {(job.company?.industries ?? []).map((industry) => (
                  <span className="badge rounded-pill bg-white text-primary-brand border" key={industry.id}>
                    {industry.name}
                  </span>
                ))}
              </div>
              <h1 className="h2 fw-bold mb-2">{job.title}</h1>
              {job.company && (
                <div className="d-flex align-items-center gap-2 mb-2">
                  {job.company.logo_url ? (
                    <img alt="" className="rounded border object-fit-contain bg-white" height="36" src={job.company.logo_url} width="36" />
                  ) : (
                    <span className="admin-avatar" style={{ width: 36, height: 36, fontSize: 13 }}>{job.company.name.slice(0, 2).toUpperCase()}</span>
                  )}
                  <div className="small">
                    <div className="fw-semibold text-dark">{job.company.name}</div>
                    <div className="text-secondary">{job.company.company_id}</div>
                  </div>
                </div>
              )}
              <div className="text-secondary">
                {job.location}
                {job.employment_type ? ` · ${job.employment_type.name}` : ''}
                {job.experience_level ? ` · ${job.experience_level.name}` : ''}
              </div>
            </div>
            <div className="text-lg-end">
              <div className="h5 fw-semibold mb-1">{formatSalary(job)}</div>
              <div className="small text-secondary">
                {job.application_deadline ? `Apply by ${formatDate(job.application_deadline)}` : 'Open until filled'}
              </div>
            </div>
          </div>
        </div>
      </div>

      <div className="container py-5">
        <div className="row g-4">
          <div className="col-lg-8">
            <div className="card border-0 shadow-sm">
              <div className="card-body p-4 p-md-5">
                <Section html={job.description_html} title="About the role" />
                <Section html={job.responsibilities_html} title="Responsibilities" />
                <Section html={job.requirements_html} title="Requirements" />
                <Section html={job.benefits_html} title="Benefits" />
              </div>
            </div>
          </div>

          <div className="col-lg-4">
            <div className="card border-0 shadow-sm mb-4">
              <div className="card-body p-4">
                <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Job overview</h2>
                <dl className="row small mb-4">
                  <dt className="col-5 text-secondary fw-normal">Location</dt>
                  <dd className="col-7 text-end">{job.location}</dd>

                  <dt className="col-5 text-secondary fw-normal">Category</dt>
                  <dd className="col-7 text-end">{job.job_category?.name ?? '—'}</dd>

                  <dt className="col-5 text-secondary fw-normal">Industries</dt>
                  <dd className="col-7 text-end">
                    {(job.company?.industries ?? []).length > 0
                      ? job.company.industries.map((industry) => industry.name).join(', ')
                      : '—'}
                  </dd>

                  <dt className="col-5 text-secondary fw-normal">Company</dt>
                  <dd className="col-7 text-end">{job.company?.name ?? '—'}</dd>

                  <dt className="col-5 text-secondary fw-normal">Employment</dt>
                  <dd className="col-7 text-end">{job.employment_type?.name ?? '—'}</dd>

                  <dt className="col-5 text-secondary fw-normal">Experience</dt>
                  <dd className="col-7 text-end">{job.experience_level?.name ?? '—'}</dd>

                  <dt className="col-5 text-secondary fw-normal">Vacancies</dt>
                  <dd className="col-7 text-end">{job.vacancies_count}</dd>

                  <dt className="col-5 text-secondary fw-normal">Posted</dt>
                  <dd className="col-7 text-end">{formatDate(job.published_at)}</dd>
                </dl>

                {job.company?.short_introduction && (
                  <div className="border-top pt-3 mb-4">
                    <h3 className="h6 text-uppercase text-secondary fw-semibold mb-2">About {job.company.name}</h3>
                    <p className="small text-secondary mb-0" style={{ whiteSpace: 'pre-wrap' }}>{job.company.short_introduction}</p>
                  </div>
                )}

                <ApplyAction job={job} onApplied={() => loadJob()} />
              </div>
            </div>
          </div>
        </div>

        {similar.length > 0 && (
          <section className="mt-5">
            <h2 className="h4 fw-bold mb-4">Similar jobs</h2>
            <div className="row g-4">
              {similar.map((item) => (
                <div className="col-md-6 col-xl-3" key={item.id}>
                  <JobCard job={item} />
                </div>
              ))}
            </div>
          </section>
        )}
      </div>
    </>
  )
}

export default JobDetail
