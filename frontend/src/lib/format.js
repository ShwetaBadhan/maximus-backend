const currencySymbols = {
  USD: '$',
  EUR: '€',
  GBP: '£',
  AED: 'AED ',
  SAR: 'SAR ',
}

const periodLabels = {
  year: 'yr',
  month: 'mo',
  hour: 'hr',
}

const numberFormat = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 })
const dateFormat = new Intl.DateTimeFormat('en-US', { dateStyle: 'medium' })
const dateTimeFormat = new Intl.DateTimeFormat('en-US', { dateStyle: 'medium', timeStyle: 'short' })

export function formatNumber(value) {
  return numberFormat.format(value)
}

export function formatSalary(job) {
  if (job.salary_negotiable) {
    return 'Negotiable'
  }

  const symbol = currencySymbols[job.salary_currency] ?? `${job.salary_currency} `
  const period = periodLabels[job.salary_period] ?? job.salary_period

  if (job.salary_min != null && job.salary_max != null) {
    return `${symbol}${formatNumber(job.salary_min)} - ${symbol}${formatNumber(job.salary_max)} / ${period}`
  }

  if (job.salary_min != null) {
    return `From ${symbol}${formatNumber(job.salary_min)} / ${period}`
  }

  if (job.salary_max != null) {
    return `Up to ${symbol}${formatNumber(job.salary_max)} / ${period}`
  }

  return 'Salary not disclosed'
}

export function formatDate(value) {
  if (!value) {
    return null
  }

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {
    return value
  }

  return dateFormat.format(date)
}

export function formatDateTime(value) {
  if (!value) {
    return null
  }

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {
    return value
  }

  return dateTimeFormat.format(date)
}

export function timeAgo(value) {
  if (!value) {
    return null
  }

  const date = new Date(value)
  const seconds = Math.floor((Date.now() - date.getTime()) / 1000)

  if (Number.isNaN(seconds) || seconds < 0) {
    return formatDate(value)
  }

  const units = [
    ['year', 31536000],
    ['month', 2592000],
    ['week', 604800],
    ['day', 86400],
    ['hour', 3600],
    ['minute', 60],
  ]

  for (const [unit, secondsInUnit] of units) {
    const value = Math.floor(seconds / secondsInUnit)

    if (value >= 1) {
      return `${value} ${unit}${value > 1 ? 's' : ''} ago`
    }
  }

  return 'Just now'
}
