export const APPLICATION_STEPS = [
  { value: 'applied', label: 'Applied' },
  { value: 'under_review', label: 'Under review' },
  { value: 'shortlisted', label: 'Shortlisted' },
  { value: 'interview', label: 'Interview' },
  { value: 'selected', label: 'Selected' },
]

export const STATUS_META = {
  applied: {
    label: 'Applied',
    description: 'Your application has been submitted.',
    badge: 'text-bg-primary',
    dot: 'bg-primary',
  },
  under_review: {
    label: 'Under review',
    description: 'The recruiter is reviewing your application.',
    badge: 'text-bg-info',
    dot: 'bg-info',
  },
  shortlisted: {
    label: 'Shortlisted',
    description: 'You have been shortlisted for this role.',
    badge: 'text-bg-warning',
    dot: 'bg-warning',
  },
  interview: {
    label: 'Interview',
    description: 'You have reached the interview stage.',
    badge: 'text-bg-warning',
    dot: 'bg-warning',
  },
  selected: {
    label: 'Selected',
    description: 'Congratulations! You have been selected.',
    badge: 'text-bg-success',
    dot: 'bg-success',
  },
  rejected: {
    label: 'Not selected',
    description: 'The recruiter has closed this application.',
    badge: 'text-bg-danger',
    dot: 'bg-danger',
  },
  withdrawn: {
    label: 'Withdrawn',
    description: 'You withdrew this application.',
    badge: 'text-bg-secondary',
    dot: 'bg-secondary',
  },
}

export const STATUS_TABS = [
  { value: '', label: 'All' },
  { value: 'applied', label: 'Applied' },
  { value: 'under_review', label: 'Under review' },
  { value: 'shortlisted', label: 'Shortlisted' },
  { value: 'interview', label: 'Interview' },
  { value: 'selected', label: 'Selected' },
  { value: 'rejected', label: 'Not selected' },
  { value: 'withdrawn', label: 'Withdrawn' },
]

export function statusMeta(status) {
  return STATUS_META[status] ?? {
    label: status ? status.replaceAll('_', ' ') : 'Unknown',
    description: '',
    badge: 'text-bg-secondary',
    dot: 'bg-secondary',
  }
}

export function stepIndex(status) {
  return APPLICATION_STEPS.findIndex((step) => step.value === status)
}

export function isOffTrack(status) {
  return status === 'rejected' || status === 'withdrawn'
}
