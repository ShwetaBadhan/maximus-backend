import { useEffect, useState } from 'react'
import {
  Bar,
  BarChart,
  CartesianGrid,
  Cell,
  Legend,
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
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'
import { formatNumber } from '../../lib/format'

const COLORS = ['#2563eb', '#0ea5e9', '#f59e0b', '#10b981', '#ef4444', '#8b5cf6', '#64748b']

function dateString(date) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}

function defaultRange() {
  const to = new Date()
  const from = new Date()
  from.setDate(from.getDate() - 29)
  return { from: dateString(from), to: dateString(to) }
}

function ChartCard({ title, subtitle, children }) {
  return (
    <div className="admin-page-card p-4 h-100">
      <h2 className="h6 fw-bold mb-1">{title}</h2>
      {subtitle && <p className="small text-secondary mb-3">{subtitle}</p>}
      <div style={{ height: 290 }}>{children}</div>
    </div>
  )
}

function AdminReports() {
  const { hasPermission } = useAuth()
  const [range, setRange] = useState(defaultRange)
  const [appliedRange, setAppliedRange] = useState(defaultRange)
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [exporting, setExporting] = useState('')

  const canExport = hasPermission('reports.export')

  useEffect(() => {
    let active = true
    setLoading(true)
    setError('')
    api
      .get(`/admin/reports?date_from=${appliedRange.from}&date_to=${appliedRange.to}`)
      .then((response) => {
        if (active) setData(response.data.data)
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
  }, [appliedRange])

  const exportReport = async (type) => {
    setExporting(type)
    setError('')
    try {
      const response = await api.get(`/admin/reports/${type}/export?date_from=${appliedRange.from}&date_to=${appliedRange.to}`, { responseType: 'blob' })
      const url = URL.createObjectURL(response.data)
      const link = document.createElement('a')
      link.href = url
      link.download = `${type}-${appliedRange.from}-to-${appliedRange.to}.csv`
      document.body.appendChild(link)
      link.click()
      link.remove()
      URL.revokeObjectURL(url)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setExporting('')
    }
  }

  return (
    <div>
      <PageHeader
        eyebrow="Analytics"
        subtitle="Recruitment performance, conversion and sourcing insights for the selected period."
        title="Reports & analytics"
      />

      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <form
        className="admin-filter-bar mb-4"
        onSubmit={(event) => {
          event.preventDefault()
          setAppliedRange({ ...range })
        }}
      >
        <div className="row g-2 align-items-end">
          <div className="col-md-3"><label className="form-label small fw-medium">From</label><input className="form-control" onChange={(event) => setRange({ ...range, from: event.target.value })} type="date" value={range.from} /></div>
          <div className="col-md-3"><label className="form-label small fw-medium">To</label><input className="form-control" onChange={(event) => setRange({ ...range, to: event.target.value })} type="date" value={range.to} /></div>
          <div className="col-md-2 d-grid"><button className="btn btn-primary" type="submit">Apply range</button></div>
          {canExport && (
            <div className="col-md-4">
              <div className="d-flex flex-wrap gap-2 justify-content-md-end">
                {['applications', 'candidates', 'jobs', 'interviews', 'email_logs'].map((type) => (
                  <button className="btn btn-sm btn-outline-secondary" disabled={exporting === type} key={type} onClick={() => exportReport(type)} type="button">
                    {exporting === type ? 'Exporting...' : `Export ${type.replaceAll('_', ' ')}`}
                  </button>
                ))}
              </div>
            </div>
          )}
        </div>
      </form>

      {loading ? <LoadingBlock label="Building reports..." /> : data && (
        <>
          <div className="admin-kpi-grid mb-4">
            <StatCard label="New candidates" tone="primary" trend={data.summary.trends.candidates} value={formatNumber(data.summary.new_candidates)} />
            <StatCard label="Applications" tone="info" trend={data.summary.trends.applications} value={formatNumber(data.summary.applications)} />
            <StatCard label="Interviews" tone="warning" trend={data.summary.trends.interviews} value={formatNumber(data.summary.interviews)} />
            <StatCard label="Selected" tone="success" trend={data.summary.trends.selected} value={formatNumber(data.summary.selected)} />
            <StatCard hint={`${data.summary.conversion_rate}% of applications selected`} label="Conversion rate" tone="primary" value={`${data.summary.conversion_rate}%`} />
            <StatCard label="Jobs posted" tone="secondary" trend={data.summary.trends.jobs} value={formatNumber(data.summary.jobs_posted)} />
          </div>

          <div className="row g-4 mb-4">
            <div className="col-xl-8">
              <ChartCard subtitle="Applications received per day or week." title="Application trend">
                <ResponsiveContainer>
                  <BarChart data={data.applications_trend}>
                    <CartesianGrid strokeDasharray="3 3" vertical={false} />
                    <XAxis dataKey="label" tick={{ fontSize: 11 }} />
                    <YAxis allowDecimals={false} tick={{ fontSize: 11 }} width={30} />
                    <Tooltip />
                    <Bar dataKey="total" fill="#2563eb" name="Applications" radius={[4, 4, 0, 0]} />
                  </BarChart>
                </ResponsiveContainer>
              </ChartCard>
            </div>
            <div className="col-xl-4">
              <ChartCard subtitle="Current application pipeline." title="Applications by status">
                <ResponsiveContainer>
                  <PieChart>
                    <Pie data={data.applications_by_status.filter((item) => item.total > 0)} dataKey="total" innerRadius={55} nameKey="label" outerRadius={90} paddingAngle={2}>
                      {data.applications_by_status.filter((item) => item.total > 0).map((entry, index) => <Cell fill={COLORS[index % COLORS.length]} key={entry.status} />)}
                    </Pie>
                    <Tooltip />
                    <Legend wrapperStyle={{ fontSize: 11 }} />
                  </PieChart>
                </ResponsiveContainer>
              </ChartCard>
            </div>
          </div>

          <div className="row g-4 mb-4">
            <div className="col-lg-6">
              <ChartCard subtitle="Candidate movement through the selection process." title="Recruitment funnel">
                <ResponsiveContainer>
                  <BarChart data={data.funnel} layout="vertical" margin={{ left: 20 }}>
                    <CartesianGrid strokeDasharray="3 3" horizontal={false} />
                    <XAxis allowDecimals={false} type="number" />
                    <YAxis dataKey="label" tick={{ fontSize: 11 }} type="category" width={90} />
                    <Tooltip />
                    <Bar dataKey="total" fill="#0ea5e9" name="Applications" radius={[0, 4, 4, 0]} />
                  </BarChart>
                </ResponsiveContainer>
              </ChartCard>
            </div>
            <div className="col-lg-6">
              <ChartCard subtitle="Candidates registering month by month." title="Candidate growth">
                <ResponsiveContainer>
                  <BarChart data={data.candidate_growth}>
                    <CartesianGrid strokeDasharray="3 3" vertical={false} />
                    <XAxis dataKey="label" tick={{ fontSize: 11 }} />
                    <YAxis allowDecimals={false} tick={{ fontSize: 11 }} width={30} />
                    <Tooltip />
                    <Bar dataKey="total" fill="#8b5cf6" name="Candidates" radius={[4, 4, 0, 0]} />
                  </BarChart>
                </ResponsiveContainer>
              </ChartCard>
            </div>
          </div>

          <div className="row g-4">
            <div className="col-lg-4">
              <div className="admin-page-card p-4 h-100">
                <h2 className="h6 fw-bold mb-3">Top jobs</h2>
                {data.top_jobs.length === 0 && <p className="small text-secondary mb-0">No application activity in this period.</p>}
                {data.top_jobs.map((job) => (
                  <div className="d-flex justify-content-between border-bottom py-2 gap-2" key={job.id}>
                    <span className="small">{job.title}</span>
                    <span className="badge text-bg-light border flex-shrink-0">{job.applications_count}</span>
                  </div>
                ))}
              </div>
            </div>
            <div className="col-lg-4">
              <div className="admin-page-card p-4 h-100">
                <h2 className="h6 fw-bold mb-3">Top candidate categories</h2>
                {data.categories.length === 0 && <p className="small text-secondary mb-0">No candidates in this period.</p>}
                {data.categories.map((category) => (
                  <div className="d-flex justify-content-between border-bottom py-2 gap-2" key={category.label}>
                    <span className="small">{category.label}</span>
                    <span className="badge text-bg-light border flex-shrink-0">{category.total}</span>
                  </div>
                ))}
              </div>
            </div>
            <div className="col-lg-4">
              <div className="admin-page-card p-4 h-100">
                <h2 className="h6 fw-bold mb-3">Most common skills</h2>
                {data.top_skills.length === 0 && <p className="small text-secondary mb-0">No skills recorded yet.</p>}
                {data.top_skills.map((skill) => (
                  <div className="d-flex justify-content-between border-bottom py-2 gap-2" key={skill.label}>
                    <span className="small">{skill.label}</span>
                    <span className="badge text-bg-light border flex-shrink-0">{skill.total}</span>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </>
      )}
    </div>
  )
}

export default AdminReports
