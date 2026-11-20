import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import {
  Area,
  AreaChart,
  Bar,
  BarChart,
  CartesianGrid,
  Cell,
  Pie,
  PieChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts'
import Alert from '../../components/admin/Alert'
import LoadingBlock from '../../components/admin/LoadingBlock'
import PageHeader from '../../components/admin/PageHeader'
import StatCard from '../../components/admin/StatCard'
import StatusBadge from '../../components/admin/StatusBadge'
import api, { getErrorMessage } from '../../lib/api'
import { formatDate, formatNumber, timeAgo } from '../../lib/format'

const STATUS_COLORS = ['#0ea5e9', '#f59e0b', '#2563eb', '#7c3aed', '#16a34a', '#dc2626', '#64748b']

function ChartTooltip({ active, payload, label }) {
  if (!active || !payload?.length) return null

  return (
    <div className="bg-white border rounded-3 shadow-sm px-3 py-2 small">
      <div className="fw-semibold mb-1">{label}</div>
      {payload.map((entry) => (
        <div className="d-flex justify-content-between gap-3" key={entry.dataKey}>
          <span className="text-secondary">{entry.name}</span>
          <span className="fw-semibold">{formatNumber(entry.value)}</span>
        </div>
      ))}
    </div>
  )
}

function Dashboard() {
  const [overview, setOverview] = useState(null)
  const [charts, setCharts] = useState(null)
  const [days, setDays] = useState(30)
  const [loading, setLoading] = useState(true)
  const [chartLoading, setChartLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true
    setLoading(true)

    api
      .get('/admin/dashboard')
      .then((response) => {
        if (active) setOverview(response.data.data)
      })
      .catch((requestError) => {
        if (active) setError(getErrorMessage(requestError))
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => {
      active = false
    }
  }, [])

  useEffect(() => {
    let active = true
    setChartLoading(true)

    api
      .get(`/admin/dashboard/charts?days=${days}`)
      .then((response) => {
        if (active) setCharts(response.data.data)
      })
      .catch((requestError) => {
        if (active) setError(getErrorMessage(requestError))
      })
      .finally(() => {
        if (active) setChartLoading(false)
      })

    return () => {
      active = false
    }
  }, [days])

  if (loading) {
    return <LoadingBlock label="Loading dashboard..." />
  }

  if (!overview) {
    return <Alert variant="danger">{error || 'Unable to load the dashboard.'}</Alert>
  }

  const { kpis } = overview
  const statusData = charts?.status_distribution?.filter((item) => item.total > 0) ?? []

  return (
    <div>
      <PageHeader
        actions={
          <div className="btn-group" role="group" aria-label="Chart range">
            {[7, 30, 90].map((value) => (
              <button
                className={`btn btn-sm ${days === value ? 'btn-primary' : 'btn-outline-secondary'}`}
                key={value}
                onClick={() => setDays(value)}
                type="button"
              >
                {value} days
              </button>
            ))}
          </div>
        }
        eyebrow="Overview"
        subtitle="Live recruitment activity across jobs, candidates and interviews."
        title="Dashboard"
      />

      <Alert variant="danger" onClose={() => setError('')}>
        {error}
      </Alert>

      <div className="admin-kpi-grid mb-4">
        <StatCard hint={`${kpis.active_companies} active`} label="Companies" tone="primary" value={formatNumber(kpis.total_companies)} />
        <StatCard label="Total candidates" tone="primary" trend={kpis.trends.total_candidates} value={formatNumber(kpis.total_candidates)} />
        <StatCard hint={`${kpis.new_candidates} joined in the last 30 days`} label="New candidates (30d)" tone="info" trend={kpis.trends.new_candidates} value={formatNumber(kpis.new_candidates)} />
        <StatCard hint={`${kpis.draft_jobs} drafts / ${kpis.closed_jobs} closed`} label="Active jobs" tone="success" value={formatNumber(kpis.active_jobs)} />
        <StatCard hint={`${kpis.pending_applications} awaiting review`} label="Applications" tone="dark" trend={kpis.trends.applications} value={formatNumber(kpis.total_applications)} />
        <StatCard hint="Shortlisted applications" label="Shortlisted" tone="primary" trend={kpis.trends.shortlisted} value={formatNumber(kpis.shortlisted_candidates)} />
        <StatCard hint="Upcoming scheduled interviews" label="Interviews" tone="warning" value={formatNumber(kpis.scheduled_interviews)} />
        <StatCard hint="Offers accepted / selected" label="Selected" tone="success" value={formatNumber(kpis.selected_candidates)} />
        <StatCard hint="Applications rejected" label="Rejected" tone="danger" value={formatNumber(kpis.rejected_applications)} />
        <StatCard hint="Candidate reminder emails" label="Reminders sent" tone="info" value={formatNumber(kpis.reminders_sent)} />
        <StatCard hint="Bulk scheduling runs" label="Interview batches" tone="warning" value={formatNumber(kpis.bulk_interview_batches)} />
      </div>

      <div className="row g-3 mb-4">
        <div className="col-xl-8">
          <div className="admin-chart-card">
            <div className="d-flex justify-content-between align-items-center mb-3">
              <h2 className="mb-0">Application activity</h2>
              <span className="small text-secondary">Last {days} days</span>
            </div>
            {chartLoading ? (
              <LoadingBlock label="Loading chart..." />
            ) : (
              <div style={{ height: 300 }}>
                <ResponsiveContainer height="100%" width="100%">
                  <AreaChart data={charts?.application_trend ?? []} margin={{ left: -18, right: 8, top: 8 }}>
                    <defs>
                      <linearGradient id="applicationFill" x1="0" x2="0" y1="0" y2="1">
                        <stop offset="0%" stopColor="#1d4ed8" stopOpacity={0.28} />
                        <stop offset="100%" stopColor="#1d4ed8" stopOpacity={0} />
                      </linearGradient>
                    </defs>
                    <CartesianGrid stroke="#e2e8f0" strokeDasharray="3 3" vertical={false} />
                    <XAxis axisLine={false} dataKey="label" minTickGap={24} tick={{ fontSize: 12, fill: '#64748b' }} tickLine={false} />
                    <YAxis allowDecimals={false} axisLine={false} tick={{ fontSize: 12, fill: '#64748b' }} tickLine={false} />
                    <Tooltip content={<ChartTooltip />} />
                    <Area dataKey="total" fill="url(#applicationFill)" name="Applications" stroke="#1d4ed8" strokeWidth={2.5} type="monotone" />
                  </AreaChart>
                </ResponsiveContainer>
              </div>
            )}
          </div>
        </div>

        <div className="col-xl-4">
          <div className="admin-chart-card">
            <h2 className="mb-3">Application status mix</h2>
            {chartLoading ? (
              <LoadingBlock />
            ) : statusData.length === 0 ? (
              <p className="text-secondary small mb-0">No applications recorded yet.</p>
            ) : (
              <div style={{ height: 300 }}>
                <ResponsiveContainer height="100%" width="100%">
                  <PieChart>
                    <Pie data={statusData} dataKey="total" innerRadius={58} nameKey="label" outerRadius={92} paddingAngle={2}>
                      {statusData.map((entry, index) => (
                        <Cell fill={STATUS_COLORS[index % STATUS_COLORS.length]} key={entry.status} />
                      ))}
                    </Pie>
                    <Tooltip content={<ChartTooltip />} />
                  </PieChart>
                </ResponsiveContainer>
              </div>
            )}

            <div className="d-flex flex-wrap gap-2 mt-2">
              {statusData.map((item, index) => (
                <span className="small text-secondary d-inline-flex align-items-center gap-1" key={item.status}>
                  <span className="rounded-circle d-inline-block" style={{ backgroundColor: STATUS_COLORS[index % STATUS_COLORS.length], height: 8, width: 8 }} />
                  {item.label} ({item.total})
                </span>
              ))}
            </div>
          </div>
        </div>
      </div>

      <div className="row g-3 mb-4">
        <div className="col-xl-6">
          <div className="admin-chart-card">
            <h2 className="mb-3">Applications by job</h2>
            {chartLoading ? (
              <LoadingBlock />
            ) : (charts?.job_applications?.length ?? 0) === 0 ? (
              <p className="text-secondary small mb-0">No job applications yet.</p>
            ) : (
              <div style={{ height: 280 }}>
                <ResponsiveContainer height="100%" width="100%">
                  <BarChart data={charts.job_applications} layout="vertical" margin={{ left: 8, right: 16 }}>
                    <CartesianGrid horizontal={false} stroke="#e2e8f0" strokeDasharray="3 3" />
                    <XAxis allowDecimals={false} axisLine={false} tick={{ fontSize: 12, fill: '#64748b' }} tickLine={false} type="number" />
                    <YAxis axisLine={false} dataKey="title" tick={{ fontSize: 11, fill: '#475569' }} tickLine={false} type="category" width={130} />
                    <Tooltip content={<ChartTooltip />} />
                    <Bar dataKey="total" fill="#2563eb" name="Applications" radius={[0, 6, 6, 0]} />
                  </BarChart>
                </ResponsiveContainer>
              </div>
            )}
          </div>
        </div>

        <div className="col-xl-6">
          <div className="admin-chart-card">
            <h2 className="mb-3">Candidate growth</h2>
            {chartLoading ? (
              <LoadingBlock />
            ) : (
              <div style={{ height: 280 }}>
                <ResponsiveContainer height="100%" width="100%">
                  <BarChart data={charts?.candidate_trend ?? []} margin={{ left: -18, right: 8 }}>
                    <CartesianGrid stroke="#e2e8f0" strokeDasharray="3 3" vertical={false} />
                    <XAxis axisLine={false} dataKey="label" minTickGap={20} tick={{ fontSize: 12, fill: '#64748b' }} tickLine={false} />
                    <YAxis allowDecimals={false} axisLine={false} tick={{ fontSize: 12, fill: '#64748b' }} tickLine={false} />
                    <Tooltip content={<ChartTooltip />} />
                    <Bar dataKey="total" fill="#84cc16" name="New candidates" radius={[5, 5, 0, 0]} />
                  </BarChart>
                </ResponsiveContainer>
              </div>
            )}
          </div>
        </div>
      </div>

      <div className="row g-3">
        <div className="col-xl-7">
          <div className="admin-page-card h-100">
            <div className="d-flex justify-content-between align-items-center p-3 border-bottom">
              <h2 className="h6 fw-bold mb-0">Recent applications</h2>
              <Link className="small text-decoration-none" to="/admin/applications">
                View all
              </Link>
            </div>
            <div className="table-responsive">
              <table className="table admin-table align-middle mb-0">
                <thead>
                  <tr>
                    <th>Candidate</th>
                    <th>Job</th>
                    <th>Status</th>
                    <th>Applied</th>
                  </tr>
                </thead>
                <tbody>
                  {overview.recent_applications.length === 0 && (
                    <tr>
                      <td className="text-secondary" colSpan={4}>
                        No applications yet.
                      </td>
                    </tr>
                  )}
                  {overview.recent_applications.map((application) => (
                    <tr key={application.id}>
                      <td>
                        <Link className="fw-semibold text-decoration-none" to={`/admin/applications/${application.id}`}>
                          {application.candidate_name}
                        </Link>
                         <div className="small text-secondary">{application.application_id} · {application.candidate_email}</div>
                      </td>
                      <td className="small">{application.job_title}</td>
                      <td>
                        <StatusBadge label={application.status_label} status={application.status} />
                      </td>
                      <td className="small text-secondary">{timeAgo(application.created_at)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div className="col-xl-5">
          <div className="admin-page-card h-100">
            <div className="d-flex justify-content-between align-items-center p-3 border-bottom">
              <h2 className="h6 fw-bold mb-0">Upcoming interviews</h2>
              <Link className="small text-decoration-none" to="/admin/interviews">
                Schedule
              </Link>
            </div>
            <div className="p-3">
              {overview.upcoming_interviews.length === 0 ? (
                <p className="text-secondary small mb-0">No interviews scheduled.</p>
              ) : (
                <ul className="admin-timeline mb-0">
                  {overview.upcoming_interviews.map((interview) => (
                    <li className="admin-timeline-item" key={interview.id}>
                      <div className="fw-semibold">{interview.candidate_name}</div>
                      <div className="small text-secondary">{interview.job_title}</div>
                      <div className="small mt-1">
                        {formatDate(interview.interview_date)} at {interview.interview_time} - {interview.type_label}
                      </div>
                    </li>
                  ))}
                </ul>
              )}
            </div>
          </div>
        </div>

        <div className="col-xl-6">
          <div className="admin-page-card h-100">
            <div className="d-flex justify-content-between align-items-center p-3 border-bottom">
              <h2 className="h6 fw-bold mb-0">Newest candidates</h2>
              <Link className="small text-decoration-none" to="/admin/candidates">
                View all
              </Link>
            </div>
            <div className="p-3">
              {overview.recent_candidates.length === 0 ? (
                <p className="text-secondary small mb-0">No candidates registered yet.</p>
              ) : (
                <div className="d-grid gap-2">
                  {overview.recent_candidates.map((candidate) => (
                    <Link className="d-flex justify-content-between align-items-center text-decoration-none text-reset border rounded-3 p-2" key={candidate.id} to={`/admin/candidates/${candidate.id}`}>
                      <div>
                        <div className="fw-semibold">{candidate.name}</div>
                        <div className="small text-secondary">{candidate.category ?? candidate.email ?? 'Candidate'}</div>
                      </div>
                      <span className="badge text-bg-light border">{Number(candidate.profile_completion).toFixed(0)}%</span>
                    </Link>
                  ))}
                </div>
              )}
            </div>
          </div>
        </div>

        <div className="col-xl-6">
          <div className="admin-page-card h-100">
            <div className="d-flex justify-content-between align-items-center p-3 border-bottom">
              <h2 className="h6 fw-bold mb-0">Active jobs</h2>
              <Link className="small text-decoration-none" to="/admin/jobs">
                Manage jobs
              </Link>
            </div>
            <div className="p-3">
              {overview.active_jobs.length === 0 ? (
                <p className="text-secondary small mb-0">No published jobs.</p>
              ) : (
                <div className="d-grid gap-2">
                  {overview.active_jobs.map((job) => (
                    <Link className="d-flex justify-content-between align-items-center text-decoration-none text-reset border rounded-3 p-2" key={job.id} to={`/admin/jobs/${job.id}/edit`}>
                      <div>
                        <div className="fw-semibold">{job.title}</div>
                         <div className="small text-secondary">{job.job_id} · {job.company || 'Unassigned'} · {job.location || 'Location not set'}</div>
                      </div>
                      <span className="badge text-bg-primary">{job.applications_count} applications</span>
                    </Link>
                  ))}
                </div>
              )}
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}

export default Dashboard
