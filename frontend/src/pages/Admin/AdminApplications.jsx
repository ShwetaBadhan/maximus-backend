import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import ConfirmDialog from '../../components/admin/ConfirmDialog'
import DataTable from '../../components/admin/DataTable'
import PageHeader from '../../components/admin/PageHeader'
import SearchableSelect from '../../components/admin/SearchableSelect'
import StatusBadge from '../../components/admin/StatusBadge'
import Pagination from '../../components/Pagination'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'
import { downloadCsv } from '../../lib/download'
import { formatDate } from '../../lib/format'

const initialFilters = {
  search: '',
  application_id: '',
  status: '',
  job_id: '',
  company_id: '',
  job_category_id: '',
  location: '',
  date_from: '',
  date_to: '',
  sort: 'latest',
}

const statuses = ['applied', 'under_review', 'shortlisted', 'interview', 'selected', 'rejected', 'withdrawn']

const emptyBulkInterview = {
  interview_date: '',
  interview_time: '10:00',
  duration_minutes: '30',
  type: 'video',
  interviewer_name: '',
  meeting_link: '',
  location: '',
  notes: '',
  instructions: '',
  notify: true,
}

function AdminApplications() {
  const { hasPermission } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [filters, setFilters] = useState(initialFilters)
  const [appliedFilters, setAppliedFilters] = useState(initialFilters)
  const [applications, setApplications] = useState([])
  const [jobs, setJobs] = useState([])
  const [companies, setCompanies] = useState([])
  const [categories, setCategories] = useState([])
  const [meta, setMeta] = useState(null)
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState(location.state?.message ?? '')
  const [deleteTarget, setDeleteTarget] = useState(null)
  const [busy, setBusy] = useState(false)
  const [refreshToken, setRefreshToken] = useState(0)
  const [selectedIds, setSelectedIds] = useState([])
  const [showReminder, setShowReminder] = useState(false)
  const [reminder, setReminder] = useState({ subject: 'Application update', message: '' })
  const [showBulkInterview, setShowBulkInterview] = useState(false)
  const [bulkInterview, setBulkInterview] = useState(emptyBulkInterview)

  const canCreate = hasPermission('applications.create')
  const canDelete = hasPermission('applications.delete')
  const canExport = hasPermission('applications.export') || hasPermission('applications.view')
  const canRemind = hasPermission('email_logs.send') || hasPermission('communications.send')
  const canBulkInterview = hasPermission('interviews.bulk') || hasPermission('interviews.create')

  useEffect(() => {
    if (!hasPermission('jobs.view')) return
    api
      .get('/admin/jobs?per_page=100&sort=latest')
      .then((response) => setJobs(response.data.data ?? []))
      .catch(() => setJobs([]))
  }, [hasPermission])

  useEffect(() => {
    api.get('/admin/companies/options?active_only=1')
      .then((response) => setCompanies(response.data.data ?? []))
      .catch(() => setCompanies([]))
    api.get('/job-categories')
      .then((response) => setCategories(response.data.data ?? []))
      .catch(() => setCategories([]))
  }, [])

  useEffect(() => {
    let active = true
    const params = new URLSearchParams()

    Object.entries(appliedFilters).forEach(([key, value]) => {
      if (value !== '' && !(key === 'sort' && value === 'latest')) params.set(key, value)
    })
    params.set('page', String(page))

    setLoading(true)
    setError('')
    api
      .get(`/admin/applications?${params.toString()}`)
      .then((response) => {
        if (!active) return
        setApplications(response.data.data)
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
  }, [appliedFilters, page, refreshToken])

  const handleSubmit = (event) => {
    event.preventDefault()
    setPage(1)
    setAppliedFilters({ ...filters })
  }

  const toggleApplication = (id) => {
    setSelectedIds((current) => current.includes(id)
      ? current.filter((value) => value !== id)
      : [...current, id])
  }

  const toggleAllApplications = () => {
    const pageIds = applications.map((application) => application.id)
    const allSelected = pageIds.length > 0 && pageIds.every((id) => selectedIds.includes(id))
    setSelectedIds((current) => allSelected
      ? current.filter((id) => !pageIds.includes(id))
      : [...new Set([...current, ...pageIds])])
  }

  const handleExport = async () => {
    const params = new URLSearchParams()
    Object.entries(appliedFilters).forEach(([key, value]) => {
      if (value !== '' && !(key === 'sort' && value === 'latest')) params.set(key, value)
    })

    try {
      await downloadCsv(`/admin/applications/export?${params.toString()}`, 'applications-export.csv')
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    }
  }

  const handleReminder = async () => {
    setBusy(true)
    setError('')
    try {
      const response = await api.post('/admin/communications/reminders', {
        application_ids: selectedIds,
        subject: reminder.subject,
        message: reminder.message,
      })
      setNotice(`${response.data.data.sent} reminder(s) sent.`)
      setShowReminder(false)
      setSelectedIds([])
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const handleBulkInterview = async () => {
    setBusy(true)
    setError('')
    try {
      const response = await api.post('/admin/interviews/bulk', {
        ...bulkInterview,
        application_ids: selectedIds,
        duration_minutes: Number(bulkInterview.duration_minutes),
      })
      setNotice(`${response.data.data.created} interview(s) scheduled in batch ${response.data.data.batch_id}.`)
      setShowBulkInterview(false)
      setSelectedIds([])
      setBulkInterview({ ...emptyBulkInterview })
      setRefreshToken((value) => value + 1)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const handleDelete = async () => {
    setBusy(true)
    try {
      await api.delete(`/admin/applications/${deleteTarget.id}`)
      setNotice('Application deleted.')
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
      key: 'select',
      label: (
        <input
          checked={applications.length > 0 && applications.every((application) => selectedIds.includes(application.id))}
          onChange={toggleAllApplications}
          type="checkbox"
        />
      ),
      render: (application) => (
        <input
          checked={selectedIds.includes(application.id)}
          onChange={() => toggleApplication(application.id)}
          type="checkbox"
        />
      ),
    },
    {
      key: 'candidate',
      label: 'Candidate',
      render: (application) => (
        <div>
          <Link className="fw-semibold text-decoration-none" to={`/admin/applications/${application.id}`}>
            {application.candidate?.name || 'Unknown candidate'}
          </Link>
          <div className="small text-secondary">
            <span className="me-2">{application.application_id}</span>{application.candidate?.candidate_id ?? ''}
          </div>
          <div className="small text-secondary">{application.candidate?.email}</div>
        </div>
      ),
    },
    {
      key: 'job',
      label: 'Job / company',
      render: (application) => (
        <div>
          <div className="fw-medium">{application.job?.title || 'Deleted job'}</div>
          <div className="small text-secondary">{application.job?.job_id ?? ''} · {application.job?.company?.name ?? 'Unassigned'}</div>
          <div className="small text-secondary">{application.job?.location || ''}</div>
        </div>
      ),
    },
    { key: 'status', label: 'Status', render: (application) => <StatusBadge status={application.status} /> },
    {
      key: 'interview',
      label: 'Interview',
      render: (application) =>
        application.latest_interview ? (
          <div>
            <div className="small">{formatDate(application.latest_interview.interview_date)}</div>
            <div className="small text-secondary text-capitalize">{application.latest_interview.status?.replaceAll('_', ' ')}</div>
          </div>
        ) : (
          <span className="small text-secondary">Not scheduled</span>
        ),
    },
    {
      key: 'notes',
      label: 'Notes',
      render: (application) => <span className="badge text-bg-light border">{application.notes_count ?? 0}</span>,
    },
    { key: 'date', label: 'Applied', render: (application) => <span className="small text-secondary">{formatDate(application.created_at)}</span> },
    {
      key: 'actions',
      label: '',
      className: 'text-end',
      render: (application) => (
        <div className="d-flex justify-content-end gap-1">
          <Link className="btn btn-sm btn-outline-secondary" to={`/admin/applications/${application.id}`}>View</Link>
          {canDelete && <button className="btn btn-sm btn-outline-danger" onClick={() => setDeleteTarget(application)} type="button">Delete</button>}
        </div>
      ),
    },
  ]

  return (
    <div>
      <PageHeader
        actions={
          <>
            {canExport && (
              <button className="btn btn-outline-secondary" onClick={handleExport} type="button">
                Export CSV
              </button>
            )}
            {canRemind && (
              <button className="btn btn-outline-primary" disabled={selectedIds.length === 0} onClick={() => setShowReminder(true)} type="button">
                Send reminder{selectedIds.length ? ` (${selectedIds.length})` : ''}
              </button>
            )}
            {canBulkInterview && (
              <button className="btn btn-outline-info" disabled={selectedIds.length === 0} onClick={() => setShowBulkInterview(true)} type="button">
                Schedule interviews{selectedIds.length ? ` (${selectedIds.length})` : ''}
              </button>
            )}
            {canCreate && (
              <button className="btn btn-primary" onClick={() => navigate('/admin/applications/create')} type="button">
                Add application
              </button>
            )}
          </>
        }
        eyebrow="Recruitment"
        subtitle="Track every application from initial review through to selection."
        title="Applications"
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <form className="admin-filter-bar mb-3" onSubmit={handleSubmit}>
        <div className="row g-2 align-items-end">
          <div className="col-lg-3">
            <label className="form-label small fw-medium">Search</label>
            <input className="form-control" onChange={(event) => setFilters({ ...filters, search: event.target.value })} placeholder="Candidate name or email" value={filters.search} />
          </div>
          <div className="col-lg-2">
            <label className="form-label small fw-medium">Application ID</label>
            <input className="form-control" onChange={(event) => setFilters({ ...filters, application_id: event.target.value })} placeholder="APP-000001" value={filters.application_id} />
          </div>
          <div className="col-lg-2">
            <label className="form-label small fw-medium">Status</label>
            <select className="form-select" onChange={(event) => setFilters({ ...filters, status: event.target.value })} value={filters.status}>
              <option value="">All statuses</option>
              {statuses.map((status) => <option className="text-capitalize" key={status} value={status}>{status.replaceAll('_', ' ')}</option>)}
            </select>
          </div>
          <div className="col-lg-3">
            <label className="form-label small fw-medium">Job</label>
            <SearchableSelect
              onChange={(event) => setFilters({ ...filters, job_id: event.target.value })}
              options={jobs.map((job) => ({ value: job.id, label: job.title }))}
              placeholder="All jobs"
              value={filters.job_id}
            />
          </div>
          <div className="col-lg-2">
            <label className="form-label small fw-medium">Company</label>
            <SearchableSelect
              onChange={(event) => setFilters({ ...filters, company_id: event.target.value })}
              options={companies.map((company) => ({ value: company.id, label: `${company.company_id} | ${company.name}` }))}
              placeholder="All companies"
              value={filters.company_id}
            />
          </div>
          <div className="col-lg-2">
            <label className="form-label small fw-medium">Category</label>
            <SearchableSelect
              onChange={(event) => setFilters({ ...filters, job_category_id: event.target.value })}
              options={categories.map((category) => ({ value: category.id, label: category.name }))}
              placeholder="All categories"
              value={filters.job_category_id}
            />
          </div>
          <div className="col-lg-2">
            <label className="form-label small fw-medium">Location</label>
            <input className="form-control" onChange={(event) => setFilters({ ...filters, location: event.target.value })} placeholder="City or location" value={filters.location} />
          </div>
          <div className="col-lg-2">
            <label className="form-label small fw-medium">From</label>
            <input className="form-control" onChange={(event) => setFilters({ ...filters, date_from: event.target.value })} type="date" value={filters.date_from} />
          </div>
          <div className="col-lg-2">
            <label className="form-label small fw-medium">To</label>
            <input className="form-control" onChange={(event) => setFilters({ ...filters, date_to: event.target.value })} type="date" value={filters.date_to} />
          </div>
          <div className="col-lg-2">
            <label className="form-label small fw-medium">Sort</label>
            <select className="form-select" onChange={(event) => setFilters({ ...filters, sort: event.target.value })} value={filters.sort}>
              <option value="latest">Newest first</option>
              <option value="status">Status</option>
              <option value="candidate">Candidate</option>
              <option value="application">Application ID</option>
            </select>
          </div>
          <div className="col-lg-1 d-grid">
            <button className="btn btn-primary" type="submit">Filter</button>
          </div>
        </div>
      </form>

      <div className="admin-page-card">
        <DataTable
          columns={columns}
          emptyDescription="Applications submitted by candidates will appear here."
          emptyTitle="No applications found"
          loading={loading}
          rows={applications}
        />
        {meta && (
          <div className="p-3 border-top">
            <div className="small text-secondary text-center mb-2">Showing {applications.length} of {meta.total} applications</div>
            <Pagination meta={meta} onPageChange={setPage} />
          </div>
        )}
      </div>

      {showReminder && (
        <>
          <div className="modal d-block" role="dialog" aria-modal="true">
            <div className="modal-dialog modal-dialog-centered">
              <div className="modal-content border-0 shadow">
                <div className="modal-header">
                  <h2 className="modal-title h5">Send reminder</h2>
                  <button className="btn-close" disabled={busy} onClick={() => setShowReminder(false)} type="button" />
                </div>
                <div className="modal-body">
                  <p className="small text-secondary">This will email {selectedIds.length} selected applicant(s).</p>
                  <div className="mb-3">
                    <label className="form-label fw-medium" htmlFor="reminder-subject">Subject</label>
                    <input
                      className="form-control"
                      id="reminder-subject"
                      onChange={(event) => setReminder({ ...reminder, subject: event.target.value })}
                      value={reminder.subject}
                    />
                  </div>
                  <div>
                    <label className="form-label fw-medium" htmlFor="reminder-message">Message</label>
                    <textarea
                      className="form-control"
                      id="reminder-message"
                      onChange={(event) => setReminder({ ...reminder, message: event.target.value })}
                      required
                      rows="6"
                      value={reminder.message}
                    />
                  </div>
                </div>
                <div className="modal-footer">
                  <button className="btn btn-outline-secondary" disabled={busy} onClick={() => setShowReminder(false)} type="button">Cancel</button>
                  <button className="btn btn-primary" disabled={busy || !reminder.message.trim()} onClick={handleReminder} type="button">
                    {busy ? 'Sending...' : 'Send reminders'}
                  </button>
                </div>
              </div>
            </div>
          </div>
          <div className="modal-backdrop show" />
        </>
      )}

      {showBulkInterview && (
        <>
          <div className="modal d-block" role="dialog" aria-modal="true">
            <div className="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
              <div className="modal-content border-0 shadow">
                <div className="modal-header">
                  <h2 className="modal-title h5">Schedule interviews</h2>
                  <button className="btn-close" disabled={busy} onClick={() => setShowBulkInterview(false)} type="button" />
                </div>
                <div className="modal-body">
                  <p className="small text-secondary">One interview will be created for each of the {selectedIds.length} selected application(s).</p>
                  <div className="row g-3">
                    <div className="col-md-4">
                      <label className="form-label fw-medium" htmlFor="interview-date">Date</label>
                      <input
                        className="form-control"
                        id="interview-date"
                        onChange={(event) => setBulkInterview({ ...bulkInterview, interview_date: event.target.value })}
                        required
                        type="date"
                        value={bulkInterview.interview_date}
                      />
                    </div>
                    <div className="col-md-4">
                      <label className="form-label fw-medium" htmlFor="interview-time">Time</label>
                      <input
                        className="form-control"
                        id="interview-time"
                        onChange={(event) => setBulkInterview({ ...bulkInterview, interview_time: event.target.value })}
                        required
                        type="time"
                        value={bulkInterview.interview_time}
                      />
                    </div>
                    <div className="col-md-4">
                      <label className="form-label fw-medium" htmlFor="interview-duration">Duration (minutes)</label>
                      <input
                        className="form-control"
                        id="interview-duration"
                        min="5"
                        onChange={(event) => setBulkInterview({ ...bulkInterview, duration_minutes: event.target.value })}
                        type="number"
                        value={bulkInterview.duration_minutes}
                      />
                    </div>
                    <div className="col-md-4">
                      <label className="form-label fw-medium" htmlFor="interview-type">Type</label>
                      <select
                        className="form-select"
                        id="interview-type"
                        onChange={(event) => setBulkInterview({ ...bulkInterview, type: event.target.value })}
                        value={bulkInterview.type}
                      >
                        <option value="video">Video</option>
                        <option value="phone">Phone</option>
                        <option value="in_person">In person</option>
                        <option value="technical">Technical</option>
                      </select>
                    </div>
                    <div className="col-md-8">
                      <label className="form-label fw-medium" htmlFor="interview-interviewer">Interviewer name</label>
                      <input
                        className="form-control"
                        id="interview-interviewer"
                        onChange={(event) => setBulkInterview({ ...bulkInterview, interviewer_name: event.target.value })}
                        value={bulkInterview.interviewer_name}
                      />
                    </div>
                    <div className="col-md-6">
                      <label className="form-label fw-medium" htmlFor="interview-link">Meeting link</label>
                      <input
                        className="form-control"
                        id="interview-link"
                        onChange={(event) => setBulkInterview({ ...bulkInterview, meeting_link: event.target.value })}
                        placeholder="https://..."
                        value={bulkInterview.meeting_link}
                      />
                    </div>
                    <div className="col-md-6">
                      <label className="form-label fw-medium" htmlFor="interview-location">Location</label>
                      <input
                        className="form-control"
                        id="interview-location"
                        onChange={(event) => setBulkInterview({ ...bulkInterview, location: event.target.value })}
                        value={bulkInterview.location}
                      />
                    </div>
                    <div className="col-12">
                      <label className="form-label fw-medium" htmlFor="interview-instructions">Instructions</label>
                      <textarea
                        className="form-control"
                        id="interview-instructions"
                        onChange={(event) => setBulkInterview({ ...bulkInterview, instructions: event.target.value })}
                        rows="3"
                        value={bulkInterview.instructions}
                      />
                    </div>
                    <div className="col-12">
                      <label className="form-label fw-medium" htmlFor="interview-notes">Notes</label>
                      <textarea
                        className="form-control"
                        id="interview-notes"
                        onChange={(event) => setBulkInterview({ ...bulkInterview, notes: event.target.value })}
                        rows="3"
                        value={bulkInterview.notes}
                      />
                    </div>
                    <div className="col-12">
                      <div className="form-check">
                        <input
                          checked={bulkInterview.notify}
                          className="form-check-input"
                          id="interview-notify"
                          onChange={(event) => setBulkInterview({ ...bulkInterview, notify: event.target.checked })}
                          type="checkbox"
                        />
                        <label className="form-check-label" htmlFor="interview-notify">Send invitation emails</label>
                      </div>
                    </div>
                  </div>
                </div>
                <div className="modal-footer">
                  <button className="btn btn-outline-secondary" disabled={busy} onClick={() => setShowBulkInterview(false)} type="button">Cancel</button>
                  <button
                    className="btn btn-info"
                    disabled={busy || !bulkInterview.interview_date || !bulkInterview.interview_time}
                    onClick={handleBulkInterview}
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
        confirmLabel="Delete application"
        message="This removes the application and its associated notes from active records. This cannot be undone."
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        show={Boolean(deleteTarget)}
        title="Delete application?"
      />
    </div>
  )
}

export default AdminApplications
