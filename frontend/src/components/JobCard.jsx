import { Link } from 'react-router-dom'
import { formatDate, formatSalary, timeAgo } from '../lib/format'

function JobCard({ job }) {
  return (
    <article className="card border-0 shadow-sm h-100">
      <div className="card-body p-4 d-flex flex-column">
        {job.company && (
          <div className="d-flex align-items-center gap-2 mb-3">
            {job.company.logo_url ? (
              <img alt="" className="rounded border object-fit-contain bg-white" height="32" src={job.company.logo_url} width="32" />
            ) : (
              <span className="admin-avatar" style={{ width: 32, height: 32, fontSize: 12 }}>{job.company.name.slice(0, 2).toUpperCase()}</span>
            )}
            <div className="small">
              <div className="fw-semibold text-dark">{job.company.name}</div>
              <div className="text-secondary">{job.company.company_id}</div>
            </div>
          </div>
        )}
        <div className="d-flex justify-content-between align-items-start gap-2 mb-2">
          <h3 className="h5 fw-semibold mb-0">
            <Link className="text-decoration-none text-reset stretched-link" to={`/jobs/${job.slug}`}>
              {job.title}
            </Link>
          </h3>
          {job.is_featured && <span className="badge text-bg-warning flex-shrink-0">Featured</span>}
        </div>

        <div className="d-flex flex-wrap gap-2 mb-3">
          {(job.company?.industries ?? []).map((industry) => (
            <span className="badge rounded-pill bg-brand-soft text-primary-brand" key={industry.id}>{industry.name}</span>
          ))}
          {job.job_category && (
            <span className="badge rounded-pill bg-brand-soft text-primary-brand">{job.job_category.name}</span>
          )}
          {job.employment_type && (
            <span className="badge rounded-pill text-bg-light text-secondary border">
              {job.employment_type.name}
            </span>
          )}
          {job.experience_level && (
            <span className="badge rounded-pill text-bg-light text-secondary border">
              {job.experience_level.name}
            </span>
          )}
        </div>

        <ul className="list-unstyled small text-secondary d-grid gap-2 mb-4">
          <li>
            <span className="fw-medium text-dark">Location:</span> {job.location}
          </li>
          <li>
            <span className="fw-medium text-dark">Salary:</span> {formatSalary(job)}
          </li>
          <li>
            <span className="fw-medium text-dark">Deadline:</span>{' '}
            {job.application_deadline ? formatDate(job.application_deadline) : 'Open until filled'}
          </li>
        </ul>

        <div className="mt-auto d-flex justify-content-between align-items-center small text-secondary">
          <span>{timeAgo(job.published_at)}</span>
          {job.is_open ? (
            <span className="text-success fw-medium">Open</span>
          ) : (
            <span className="text-danger fw-medium">Closed</span>
          )}
        </div>
      </div>
    </article>
  )
}

export default JobCard
