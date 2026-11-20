function Trend({ value }) {
  if (value === undefined || value === null) {
    return <span className="admin-trend admin-trend-neutral">No prior data</span>
  }

  const positive = value >= 0

  return (
    <span className={`admin-trend ${positive ? 'admin-trend-up' : 'admin-trend-down'}`}>
      {positive ? '+' : ''}
      {value}%
      <span className="text-secondary fw-normal ms-1">vs previous 30 days</span>
    </span>
  )
}

export default function StatCard({ label, value, hint, trend, tone = 'primary', icon }) {
  return (
    <div className={`admin-stat-card tone-${tone}`}>
      <div className="d-flex justify-content-between align-items-start gap-3">
        <div>
          <div className="admin-stat-label">{label}</div>
          <div className="admin-stat-value">{value}</div>
        </div>
        {icon && <div className="admin-stat-icon">{icon}</div>}
      </div>
      {trend !== undefined && <Trend value={trend} />}
      {hint && <div className="small text-secondary mt-2">{hint}</div>}
    </div>
  )
}
