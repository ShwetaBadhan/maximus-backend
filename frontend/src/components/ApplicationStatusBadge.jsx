import { statusMeta } from '../lib/applicationStatus'

function ApplicationStatusBadge({ className = '', label, status }) {
  const meta = statusMeta(status)

  return (
    <span className={`badge rounded-pill ${meta.badge} ${className}`.trim()}>
      {label ?? meta.label}
    </span>
  )
}

export default ApplicationStatusBadge
