const STATUS_CLASSES = {
  active: 'text-bg-success',
  suspended: 'text-bg-danger',
  draft: 'text-bg-secondary',
  scheduled: 'text-bg-info',
  published: 'text-bg-success',
  closed: 'text-bg-dark',
  archived: 'text-bg-light text-secondary border',
  applied: 'text-bg-info',
  under_review: 'text-bg-warning',
  shortlisted: 'text-bg-primary',
  interview: 'text-bg-primary',
  selected: 'text-bg-success',
  rejected: 'text-bg-danger',
  withdrawn: 'text-bg-secondary',
  completed: 'text-bg-success',
  cancelled: 'text-bg-danger',
  rescheduled: 'text-bg-warning',
  no_show: 'text-bg-dark',
  queued: 'text-bg-warning',
  sent: 'text-bg-success',
  failed: 'text-bg-danger',
  new: 'text-bg-info',
  read: 'text-bg-secondary',
  responded: 'text-bg-success',
  admin: 'text-bg-primary',
  candidate: 'text-bg-light text-secondary border',
}

const STATUS_LABELS = {
  under_review: 'Under Review',
  no_show: 'No Show',
  pending: 'Pending',
  in_person: 'In Person',
}

export function humanizeStatus(status) {
  if (!status) return 'Unknown'
  return STATUS_LABELS[status] ?? status.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase())
}

export default function StatusBadge({ status, label, className = '' }) {
  if (!status) return null

  return (
    <span className={`badge ${STATUS_CLASSES[status] ?? 'text-bg-secondary'} ${className}`}>
      {label ?? humanizeStatus(status)}
    </span>
  )
}
