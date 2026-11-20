import { useEffect, useMemo, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import ConfirmDialog from '../../components/admin/ConfirmDialog'
import DataTable from '../../components/admin/DataTable'
import LoadingBlock from '../../components/admin/LoadingBlock'
import PageHeader from '../../components/admin/PageHeader'
import StatusBadge from '../../components/admin/StatusBadge'
import Pagination from '../../components/Pagination'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'
import { formatDate, formatDateTime } from '../../lib/format'

const statuses = ['scheduled', 'completed', 'cancelled', 'rescheduled', 'no_show']
const types = [
  { value: 'phone', label: 'Phone' },
  { value: 'video', label: 'Video' },
  { value: 'in_person', label: 'In person' },
  { value: 'technical', label: 'Technical' },
]

const emptyBulkForm = {
  applications: '',
  interview_date: '',
  interview_time: '10:00',
  duration_minutes: '30',
  type: 'video',
  interviewer_name: '',
  interviewer_email: '',
  meeting_link: '',
  location: '',
  notes: '',
  instructions: '',
  notify: true,
}

const initialFilters = {
  search: '',
  batch_id: '',
  status: '',
  type: '',
  upcoming: '',
  date_from: '',
  date_to: '',
}

function localDateString(date) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}

function AdminInterviews() {
  const { hasPermission } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [view, setView] = useState('list')
  const [filters, setFilters] = useState(initialFilters)
  const [appliedFilters, setAppliedFilters] = useState(initialFilters)
  const [interviews, setInterviews] = useState([])
  const [meta, setMeta] = useState(null)
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState(location.state?.message ?? '')
  const [deleteTarget, setDeleteTarget] = useState(null)
  const [busy, setBusy] = useState(false)
  const [refreshToken, setRefreshToken] = useState(0)
  const [calendarMonth, setCalendarMonth] = useState(() => {
    const now = new Date()
    return new Date(now.getFullYear(), now.getMonth(), 1)
  })
  const [calendarItems, setCalendarItems] = useState([])
  const [calendarLoading, setCalendarLoading] = useState(false)
  const [showBulk, setShowBulk] = useState(false)
  const [bulkForm, setBulkForm] = useState(emptyBulkForm)

  const canCreate = hasPermission('interviews.create')
  const canEdit = hasPermission('interviews.edit')
  const canDelete = hasPermission('interviews.delete')
  const canBulk = hasPermission('interviews.bulk') || hasPermission('interviews.create')
  const canImport = hasPermission('interviews.import') || hasPermission('interviews.bulk') || hasPermission('interviews.create')

  useEffect(() => {
    if (view !== 'list') return
    let active = true
    const params = new URLSearchParams()

    Object.entries(appliedFilters).forEach(([key, value]) => {
      if (value !== '') params.set(key, value)
    })
    params.set('page', String(page))

    setLoading(true)
    setError('')
    api
      .get(`/admin/interviews?${params.toString()}`)
      .then((response) => {
        if (!active) return
        setInterviews(response.data.data)
        setMeta(response.data.meta)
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
  }, [appliedFilters, page, refreshToken, view])

  useEffect(() => {
    if (view !== 'calendar') return
    let active = true
    const start = new Date(calendarMonth.getFullYear(), calendarMonth.getMonth(), 1)
    const end = new Date(calendarMonth.getFullYear(), calendarMonth.getMonth() + 1, 0)

    setCalendarLoading(true)
    api
      .get(`/admin/interviews/calendar?start=${localDateString(start)}&end=${localDateString(end)}`)
      .then((response) => {
        if (active) setCalendarItems(response.data.data ?? [])
      })
      .catch((requestError) => {
        if (active) setError(getErrorMessage(requestError))
      })
      .finally(() => {
        if (active) setCalendarLoading(false)
      })

    return () => {
      active = false
    }
  }, [calendarMonth, refreshToken, view])

  const calendarDays = useMemo(() => {
    const year = calendarMonth.getFullYear()
    const month = calendarMonth.getMonth()
    const first = new Date(year, month, 1)
    const last = new Date(year, month + 1, 0)
    const leading = first.getDay()
    const days = []

    for (let index = 0; index < leading; index += 1) days.push(null)
    for (let day = 1; day <= last.getDate(); day += 1) days.push(new Date(year, month, day))
    while (days.length % 7 !== 0) days.push(null)

    return days
  }, [calendarMonth])

  const itemsByDate = useMemo(() => {
    return calendarItems.reduce((groups, item) => {
      groups[item.date] = [...(groups[item.date] ?? []), item]
      return groups
    }, {})
  }, [calendarItems])

  const handleFilter = (event) => {
    event.preventDefault()
    setPage(1)
    setAppliedFilters({ ...filters })
  }

  const resolveApplicationIds = async (input) => {
    const tokens = input.split(/[\s,]+/).filter(Boolean)
    const ids = []

    for (const token of tokens) {
      if (/^\d+$/.test(token)) {
        ids.push(Number(token))
        continue
      }

      const response = await api.get(`/admin/applications?application_id=${encodeURIComponent(token)}&per_page=1`)
      const application = response.data.data?.[0]

      if (!application) {
        throw new Error(`Application ${token} was not found.`)
      }

      ids.push(application.id)
    }

    return [...new Set(ids)]
  }

  const handleBulk = async () => {
    setBusy(true)
    setError('')

    try {
      const applicationIds = await resolveApplicationIds(bulkForm.applications)

      if (applicationIds.length === 0) {
        throw new Error('Enter at least one application ID.')
      }

      const response = await api.post('/admin/interviews/bulk', {
        application_ids: applicationIds,
        interview_date: bulkForm.interview_date,
        interview_time: bulkForm.interview_time,
        duration_minutes: Number(bulkForm.duration_minutes),
        type: bulkForm.type,
        interviewer_name: bulkForm.interviewer_name,
        interviewer_email: bulkForm.interviewer_email,
        meeting_link: bulkForm.meeting_link,
        location: bulkForm.location,
        notes: bulkForm.notes,
        instructions: bulkForm.instructions,
        notify: bulkForm.notify,
      })

      setNotice(`${response.data.data.created} interview(s) scheduled in batch ${response.data.data.batch_id}.`)
      setShowBulk(false)
      setBulkForm({ ...emptyBulkForm })
      setRefreshToken((value) => value + 1)
    } catch (requestError) {
      setError(requestError?.response ? getErrorMessage(requestError) : requestError.message)
    } finally {
      setBusy(false)
    }
  }

  const changeStatus = async (interview, status) => {
    setBusy(true)
    setError('')
    try {
      const response = await api.post(`/admin/interviews/${interview.id}/status`, { status })
      setNotice(response.data.message)
      setRefreshToken((value) => value + 1)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const resendInvitation = async (interview) => {
    setBusy(true)
    setError('')

    try {
      const response = await api.post(`/admin/interviews/${interview.id}/resend-invitation`)
      setNotice(response.data.message)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const handleDelete = async () => {    setBusy(true)
    try {
      await api.delete(`/admin/interviews/${deleteTarget.id}`)
      setNotice('Interview deleted.')
      setDeleteTarget(null)
      setRefreshToken((value) => value + 1)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const columns = [
    {
      key: 'candidate',
      label: 'Candidate',
      render: (interview) => (
        <div>
          <div className="fw-semibold">{interview.application?.candidate_name || 'Unknown candidate'}</div>
          <div className="small text-secondary">{interview.application?.candidate_business_id}</div>
          <div className="small text-secondary">{interview.application?.application_id}</div>
          <div className="small text-secondary">{interview.application?.job_title}</div>
        </div>
      ),
    },
    {
      key: 'batch',
      label: 'Batch',
      render: (interview) => interview.batch_id
        ? <span className="badge text-bg-light border">{interview.batch_id}</span>
        : <span className="text-secondary">—</span>,
    },
    {
      key: 'schedule',
      label: 'Schedule',
      render: (interview) => (
        <div>
          <div className="fw-medium">{formatDate(interview.interview_date)}</div>
          <div className="small text-secondary">{interview.interview_time} · {interview.duration_minutes} min</div>
          {interview.starts_at && <div className="small text-secondary">{formatDateTime(interview.starts_at)}</div>}
        </div>
      ),
    },
    { key: 'type', label: 'Type', render: (interview) => interview.type_label || interview.type?.replaceAll('_', ' ') },
    {
      key: 'interviewer',
      label: 'Interviewer',
      render: (interview) => (
        <div>
          <div>{interview.interviewers?.length ? interview.interviewers.map((user) => user.name).join(', ') : interview.interviewer || interview.interviewer_name || <span className="text-secondary">Not set</span>}</div>
          {interview.instructions && <div className="small text-secondary text-truncate" style={{ maxWidth: 200 }} title={interview.instructions}>{interview.instructions}</div>}
        </div>
      ),
    },
    {
      key: 'status',
      label: 'Status',
      render: (interview) => (
        canEdit ? (
          <select className="form-select form-select-sm" disabled={busy} onChange={(event) => changeStatus(interview, event.target.value)} style={{ minWidth: 130 }} value={interview.status}>
            {statuses.map((status) => <option className="text-capitalize" key={status} value={status}>{status.replaceAll('_', ' ')}</option>)}
          </select>
        ) : <StatusBadge status={interview.status} />
      ),
    },
    {
      key: 'actions',
      label: '',
      className: 'text-end',
      render: (interview) => (
        <div className="d-flex justify-content-end gap-1">
          <Link className="btn btn-sm btn-outline-secondary" to={`/admin/interviews/${interview.id}/edit`}>{canEdit ? 'Edit' : 'View'}</Link>
          {canEdit && (
            <button className="btn btn-sm btn-outline-primary" disabled={busy} onClick={() => resendInvitation(interview)} type="button">
              Resend
            </button>
          )}
          {canDelete && <button className="btn btn-sm btn-outline-danger" onClick={() => setDeleteTarget(interview)} type="button">Delete</button>}
        </div>
      ),
    },
  ]

  return (
    <div>
      <PageHeader
        actions={
          <>
            {canImport && (
              <button className="btn btn-outline-secondary" onClick={() => navigate('/admin/interviews/import')} type="button">
                Import CSV
              </button>
            )}
            {canBulk && (
              <button className="btn btn-outline-info" onClick={() => setShowBulk(true)} type="button">
                Bulk schedule
              </button>
            )}
            {canCreate && (
              <button className="btn btn-primary" onClick={() => navigate('/admin/interviews/create')} type="button">
                Schedule interview
              </button>
            )}
          </>
        }
        eyebrow="Recruitment"
        subtitle="Schedule interviews, track outcomes and keep candidates informed."
        title="Interviews"
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <ul className="nav nav-tabs mb-3">
        <li className="nav-item"><button className={`nav-link ${view === 'list' ? 'active' : ''}`} onClick={() => setView('list')} type="button">List view</button></li>
        <li className="nav-item"><button className={`nav-link ${view === 'calendar' ? 'active' : ''}`} onClick={() => setView('calendar')} type="button">Calendar</button></li>
      </ul>

      {view === 'list' ? (
        <>
          <form className="admin-filter-bar mb-3" onSubmit={handleFilter}>
            <div className="row g-2 align-items-end">
              <div className="col-lg-3"><label className="form-label small fw-medium">Search</label><input className="form-control" onChange={(event) => setFilters({ ...filters, search: event.target.value })} placeholder="Candidate or job" value={filters.search} /></div>
              <div className="col-lg-2"><label className="form-label small fw-medium">Batch</label><input className="form-control" onChange={(event) => setFilters({ ...filters, batch_id: event.target.value })} placeholder="INT-..." value={filters.batch_id} /></div>
              <div className="col-lg-2"><label className="form-label small fw-medium">Status</label><select className="form-select" onChange={(event) => setFilters({ ...filters, status: event.target.value })} value={filters.status}><option value="">Any status</option>{statuses.map((status) => <option key={status} value={status}>{status.replaceAll('_', ' ')}</option>)}</select></div>
              <div className="col-lg-2"><label className="form-label small fw-medium">Type</label><select className="form-select" onChange={(event) => setFilters({ ...filters, type: event.target.value })} value={filters.type}><option value="">Any type</option>{types.map((type) => <option key={type.value} value={type.value}>{type.label}</option>)}</select></div>
              <div className="col-lg-2"><label className="form-label small fw-medium">From</label><input className="form-control" onChange={(event) => setFilters({ ...filters, date_from: event.target.value })} type="date" value={filters.date_from} /></div>
              <div className="col-lg-2"><label className="form-label small fw-medium">To</label><input className="form-control" onChange={(event) => setFilters({ ...filters, date_to: event.target.value })} type="date" value={filters.date_to} /></div>
              <div className="col-lg-1 d-grid"><button className="btn btn-primary" type="submit">Filter</button></div>
            </div>
          </form>

          <div className="admin-page-card">
            <DataTable columns={columns} emptyDescription="Scheduled interviews will appear here." emptyTitle="No interviews found" loading={loading} rows={interviews} />
            {meta && (
              <div className="p-3 border-top">
                <div className="small text-secondary text-center mb-2">Showing {interviews.length} of {meta.total} interviews</div>
                <Pagination meta={meta} onPageChange={setPage} />
              </div>
            )}
          </div>
        </>
      ) : (
        <div className="admin-page-card p-3 p-md-4">
          <div className="d-flex justify-content-between align-items-center mb-3">
            <button className="btn btn-outline-secondary btn-sm" onClick={() => setCalendarMonth(new Date(calendarMonth.getFullYear(), calendarMonth.getMonth() - 1, 1))} type="button">Previous</button>
            <h2 className="h5 fw-bold mb-0">{calendarMonth.toLocaleDateString(undefined, { month: 'long', year: 'numeric' })}</h2>
            <button className="btn btn-outline-secondary btn-sm" onClick={() => setCalendarMonth(new Date(calendarMonth.getFullYear(), calendarMonth.getMonth() + 1, 1))} type="button">Next</button>
          </div>
          {calendarLoading ? <LoadingBlock label="Loading calendar..." /> : (
            <div className="admin-calendar">
              {['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map((day) => <div className="admin-calendar-head" key={day}>{day}</div>)}
              {calendarDays.map((day, index) => {
                const key = day ? localDateString(day) : `blank-${index}`
                const items = day ? itemsByDate[key] ?? [] : []
                const isToday = day && localDateString(new Date()) === key
                return (
                  <div className={`admin-calendar-day ${!day ? 'is-empty' : ''} ${isToday ? 'is-today' : ''}`} key={key}>
                    {day && <div className="admin-calendar-date">{day.getDate()}</div>}
                    {items.map((item) => (
                      <Link className="admin-calendar-event" key={item.id} title={item.title} to={`/admin/interviews/${item.id}/edit`}>
                        <span>{item.time?.slice(0, 5)}</span> {item.title}
                      </Link>
                    ))}
                  </div>
                )
              })}
            </div>
          )}
        </div>
      )}

      {showBulk && (
        <>
          <div className="modal d-block" role="dialog" aria-modal="true">
            <div className="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
              <div className="modal-content border-0 shadow">
                <div className="modal-header">
                  <h2 className="modal-title h5">Bulk schedule interviews</h2>
                  <button className="btn-close" disabled={busy} onClick={() => setShowBulk(false)} type="button" />
                </div>
                <div className="modal-body">
                  <div className="mb-3">
                    <label className="form-label fw-medium" htmlFor="bulk-applications">Application IDs</label>
                    <textarea
                      className="form-control"
                      id="bulk-applications"
                      onChange={(event) => setBulkForm({ ...bulkForm, applications: event.target.value })}
                      placeholder="APP-000001, APP-000002"
                      rows="2"
                      value={bulkForm.applications}
                    />
                    <div className="form-text">Enter application or numeric IDs separated by commas or spaces.</div>
                  </div>
                  <div className="row g-3">
                    <div className="col-md-4">
                      <label className="form-label fw-medium" htmlFor="bulk-date">Date</label>
                      <input
                        className="form-control"
                        id="bulk-date"
                        onChange={(event) => setBulkForm({ ...bulkForm, interview_date: event.target.value })}
                        required
                        type="date"
                        value={bulkForm.interview_date}
                      />
                    </div>
                    <div className="col-md-4">
                      <label className="form-label fw-medium" htmlFor="bulk-time">Time</label>
                      <input
                        className="form-control"
                        id="bulk-time"
                        onChange={(event) => setBulkForm({ ...bulkForm, interview_time: event.target.value })}
                        required
                        type="time"
                        value={bulkForm.interview_time}
                      />
                    </div>
                    <div className="col-md-4">
                      <label className="form-label fw-medium" htmlFor="bulk-duration">Duration (minutes)</label>
                      <input
                        className="form-control"
                        id="bulk-duration"
                        min="5"
                        onChange={(event) => setBulkForm({ ...bulkForm, duration_minutes: event.target.value })}
                        type="number"
                        value={bulkForm.duration_minutes}
                      />
                    </div>
                    <div className="col-md-4">
                      <label className="form-label fw-medium" htmlFor="bulk-type">Type</label>
                      <select
                        className="form-select"
                        id="bulk-type"
                        onChange={(event) => setBulkForm({ ...bulkForm, type: event.target.value })}
                        value={bulkForm.type}
                      >
                        {types.map((type) => <option key={type.value} value={type.value}>{type.label}</option>)}
                      </select>
                    </div>
                    <div className="col-md-6">
                      <label className="form-label fw-medium" htmlFor="bulk-interviewer">Interviewer name</label>
                      <input
                        className="form-control"
                        id="bulk-interviewer"
                        onChange={(event) => setBulkForm({ ...bulkForm, interviewer_name: event.target.value })}
                        value={bulkForm.interviewer_name}
                      />
                    </div>
                    <div className="col-md-6">
                      <label className="form-label fw-medium" htmlFor="bulk-interviewer-email">Interviewer email</label>
                      <input
                        className="form-control"
                        id="bulk-interviewer-email"
                        onChange={(event) => setBulkForm({ ...bulkForm, interviewer_email: event.target.value })}
                        type="email"
                        value={bulkForm.interviewer_email}
                      />
                    </div>
                    <div className="col-md-6">
                      <label className="form-label fw-medium" htmlFor="bulk-link">Meeting link</label>
                      <input
                        className="form-control"
                        id="bulk-link"
                        onChange={(event) => setBulkForm({ ...bulkForm, meeting_link: event.target.value })}
                        placeholder="https://..."
                        value={bulkForm.meeting_link}
                      />
                    </div>
                    <div className="col-md-6">
                      <label className="form-label fw-medium" htmlFor="bulk-location">Location</label>
                      <input
                        className="form-control"
                        id="bulk-location"
                        onChange={(event) => setBulkForm({ ...bulkForm, location: event.target.value })}
                        value={bulkForm.location}
                      />
                    </div>
                    <div className="col-12">
                      <label className="form-label fw-medium" htmlFor="bulk-instructions">Instructions</label>
                      <textarea
                        className="form-control"
                        id="bulk-instructions"
                        onChange={(event) => setBulkForm({ ...bulkForm, instructions: event.target.value })}
                        rows="3"
                        value={bulkForm.instructions}
                      />
                    </div>
                    <div className="col-12">
                      <label className="form-label fw-medium" htmlFor="bulk-notes">Notes</label>
                      <textarea
                        className="form-control"
                        id="bulk-notes"
                        onChange={(event) => setBulkForm({ ...bulkForm, notes: event.target.value })}
                        rows="3"
                        value={bulkForm.notes}
                      />
                    </div>
                    <div className="col-12">
                      <div className="form-check">
                        <input
                          checked={bulkForm.notify}
                          className="form-check-input"
                          id="bulk-notify"
                          onChange={(event) => setBulkForm({ ...bulkForm, notify: event.target.checked })}
                          type="checkbox"
                        />
                        <label className="form-check-label" htmlFor="bulk-notify">Send invitation emails</label>
                      </div>
                    </div>
                  </div>
                </div>
                <div className="modal-footer">
                  <button className="btn btn-outline-secondary" disabled={busy} onClick={() => setShowBulk(false)} type="button">Cancel</button>
                  <button
                    className="btn btn-info"
                    disabled={busy || !bulkForm.applications.trim() || !bulkForm.interview_date || !bulkForm.interview_time}
                    onClick={handleBulk}
                    type="button"
                  >
                    {busy ? 'Scheduling...' : 'Schedule interviews'}
                  </button>
                </div>
              </div>
            </div>
          </div>
          <div className="modal-backdrop show" />
        </>
      )}

      <ConfirmDialog
        busy={busy}
        confirmLabel="Delete interview"
        message="This removes the scheduled interview. The candidate will no longer see it on their dashboard."
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        show={Boolean(deleteTarget)}
        title="Delete interview?"
      />
    </div>
  )
}

export default AdminInterviews
