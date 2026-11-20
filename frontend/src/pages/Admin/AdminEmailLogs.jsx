import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import DataTable from '../../components/admin/DataTable'
import PageHeader from '../../components/admin/PageHeader'
import SearchableSelect from '../../components/admin/SearchableSelect'
import Pagination from '../../components/Pagination'
import StatusBadge from '../../components/admin/StatusBadge'
import api, { getErrorMessage } from '../../lib/api'
import { formatDateTime } from '../../lib/format'

const initialFilters = { search: '', template_key: '', email_type: '', status: '', date_from: '', date_to: '' }

function AdminEmailLogs() {
  const [logs, setLogs] = useState([])
  const [templates, setTemplates] = useState([])
  const [meta, setMeta] = useState(null)
  const [filters, setFilters] = useState(initialFilters)
  const [appliedFilters, setAppliedFilters] = useState(initialFilters)
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [active, setActive] = useState(null)

  useEffect(() => {
    api.get('/admin/communications/templates').then((response) => setTemplates(response.data.data ?? [])).catch(() => setTemplates([]))
  }, [])

  useEffect(() => {
    let isActive = true
    const params = new URLSearchParams({ page: String(page) })
    Object.entries(appliedFilters).forEach(([key, value]) => {
      if (value !== '') params.set(key, value)
    })

    setLoading(true)
    setError('')
    api
      .get(`/admin/communications/logs?${params.toString()}`)
      .then((response) => {
        if (!isActive) return
        setLogs(response.data.data)
        setMeta(response.data.meta)
      })
      .catch((requestError) => {
        if (isActive) setError(getErrorMessage(requestError))
      })
      .finally(() => {
        if (isActive) setLoading(false)
      })

    return () => {
      isActive = false
    }
  }, [appliedFilters, page])

  const columns = [
    { key: 'recipient', label: 'Recipient', render: (log) => <div><div className="fw-semibold">{log.candidate?.name || log.user || log.to_email}</div><div className="small text-secondary">{log.to_email}</div>{log.candidate?.candidate_id && <div className="small text-secondary">{log.candidate.candidate_id}</div>}</div> },
    { key: 'subject', label: 'Subject', render: (log) => <div><div>{log.subject}</div><div className="small text-secondary">{log.template_key}</div></div> },
    {
      key: 'type',
      label: 'Type',
      render: (log) => log.email_type
        ? <span className="badge text-bg-light border text-capitalize">{log.email_type}</span>
        : <span className="text-secondary">—</span>,
    },
    {
      key: 'message',
      label: 'Message',
      render: (log) => <div className="small text-truncate" style={{ maxWidth: 260 }} title={log.message ?? ''}>{log.message || <span className="text-secondary">—</span>}</div>,
    },
    {
      key: 'related',
      label: 'Related',
      render: (log) => (
        <div className="small">
          {log.application?.application_id && <div>Application: {log.application.application_id}</div>}
          {log.sender && <div className="text-secondary">By {log.sender}</div>}
          {!log.application?.application_id && !log.sender && <span className="text-secondary">—</span>}
        </div>
      ),
    },
    { key: 'status', label: 'Status', render: (log) => <StatusBadge status={log.status} /> },
    { key: 'attempts', label: 'Attempts', render: (log) => <span className="badge text-bg-light border">{log.attempts ?? 0}</span> },
    { key: 'sent', label: 'Sent', render: (log) => <span className="small text-secondary">{log.sent_at ? formatDateTime(log.sent_at) : '—'}</span> },
    { key: 'created', label: 'Queued', render: (log) => <span className="small text-secondary">{formatDateTime(log.created_at)}</span> },
    {
      key: 'actions',
      label: '',
      className: 'text-end',
      render: (log) => <button className="btn btn-sm btn-outline-secondary" onClick={() => setActive(log)} type="button">View</button>,
    },
  ]

  return (
    <div>
      <PageHeader
        actions={<Link className="btn btn-primary" to="/admin/communications">Send email</Link>}
        eyebrow="Communications"
        subtitle="Audit every email queued by the portal, including delivery status and failures."
        title="Email logs"
      />

      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <form
        className="admin-filter-bar mb-3"
        onSubmit={(event) => {
          event.preventDefault()
          setPage(1)
          setAppliedFilters({ ...filters })
        }}
      >
        <div className="row g-2 align-items-end">
          <div className="col-lg-3"><label className="form-label small fw-medium">Search</label><input className="form-control" onChange={(event) => setFilters({ ...filters, search: event.target.value })} placeholder="Email or subject" value={filters.search} /></div>
          <div className="col-lg-2"><label className="form-label small fw-medium">Type</label><input className="form-control" onChange={(event) => setFilters({ ...filters, email_type: event.target.value })} placeholder="reminder" value={filters.email_type} /></div>
          <div className="col-lg-3"><label className="form-label small fw-medium">Template</label><SearchableSelect onChange={(event) => setFilters({ ...filters, template_key: event.target.value })} options={templates.map((template) => ({ value: template.key, label: template.label }))} placeholder="All templates" value={filters.template_key} /></div>
          <div className="col-lg-2"><label className="form-label small fw-medium">Status</label><select className="form-select" onChange={(event) => setFilters({ ...filters, status: event.target.value })} value={filters.status}><option value="">Any</option><option value="queued">Queued</option><option value="sent">Sent</option><option value="failed">Failed</option></select></div>
          <div className="col-lg-2"><label className="form-label small fw-medium">From</label><input className="form-control" onChange={(event) => setFilters({ ...filters, date_from: event.target.value })} type="date" value={filters.date_from} /></div>
          <div className="col-lg-1"><label className="form-label small fw-medium">To</label><input className="form-control" onChange={(event) => setFilters({ ...filters, date_to: event.target.value })} type="date" value={filters.date_to} /></div>
          <div className="col-lg-1 d-grid"><button className="btn btn-primary" type="submit">Go</button></div>
        </div>
      </form>

      <div className="admin-page-card">
        <DataTable columns={columns} emptyDescription="Emails sent by the system will be logged here." emptyTitle="No email logs" loading={loading} rows={logs} />
        {meta && <div className="p-3 border-top"><div className="small text-secondary text-center mb-2">Showing {logs.length} of {meta.total} logs</div><Pagination meta={meta} onPageChange={setPage} /></div>}
      </div>

      {active && (
        <div className="modal fade show d-block" role="dialog" style={{ backgroundColor: 'rgba(15, 23, 42, 0.55)' }}>
          <div className="modal-dialog modal-dialog-centered">
            <div className="modal-content">
              <div className="modal-header">
                <h2 className="modal-title h5">Email log #{active.id}</h2>
                <button className="btn-close" onClick={() => setActive(null)} type="button" />
              </div>
              <div className="modal-body">
                <div className="row g-3">
                  <div className="col-sm-6"><div className="small text-secondary">Recipient</div><div className="fw-medium">{active.to_email}</div></div>
                  <div className="col-sm-6"><div className="small text-secondary">Status</div><StatusBadge status={active.status} /></div>
                  <div className="col-12"><div className="small text-secondary">Subject</div><div className="fw-medium">{active.subject}</div></div>
                  <div className="col-sm-6"><div className="small text-secondary">Template</div><code>{active.template_key}</code></div>
                  <div className="col-sm-6"><div className="small text-secondary">Email type</div><div className="text-capitalize">{active.email_type || '—'}</div></div>
                  <div className="col-sm-6"><div className="small text-secondary">Candidate</div><div>{active.candidate ? `${active.candidate.name} (${active.candidate.candidate_id})` : '—'}</div></div>
                  <div className="col-sm-6"><div className="small text-secondary">Application</div><div>{active.application?.application_id ?? '—'}</div></div>
                  <div className="col-sm-6"><div className="small text-secondary">Sent by</div><div>{active.sender || '—'}</div></div>
                  <div className="col-sm-6"><div className="small text-secondary">Attempts</div><div>{active.attempts ?? 0}</div></div>
                  {active.message && <div className="col-12"><div className="small text-secondary">Message</div><div className="border rounded p-2 bg-light">{active.message}</div></div>}
                  <div className="col-sm-6"><div className="small text-secondary">Queued</div><div>{formatDateTime(active.created_at)}</div></div>
                  <div className="col-sm-6"><div className="small text-secondary">Sent</div><div>{active.sent_at ? formatDateTime(active.sent_at) : '—'}</div></div>
                  {active.error_message && <div className="col-12"><div className="small text-secondary">Error</div><div className="alert alert-danger mb-0 mt-1">{active.error_message}</div></div>}
                </div>
              </div>
              <div className="modal-footer"><button className="btn btn-outline-secondary" onClick={() => setActive(null)} type="button">Close</button></div>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}

export default AdminEmailLogs
