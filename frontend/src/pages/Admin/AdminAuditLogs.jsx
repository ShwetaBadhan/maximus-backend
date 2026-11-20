import { useEffect, useState } from 'react'
import Alert from '../../components/admin/Alert'
import DataTable from '../../components/admin/DataTable'
import PageHeader from '../../components/admin/PageHeader'
import Pagination from '../../components/Pagination'
import api, { getErrorMessage } from '../../lib/api'
import { formatDateTime } from '../../lib/format'

const initialFilters = { search: '', action: '', date_from: '', date_to: '' }

function AdminAuditLogs() {
  const [logs, setLogs] = useState([])
  const [meta, setMeta] = useState(null)
  const [filters, setFilters] = useState(initialFilters)
  const [appliedFilters, setAppliedFilters] = useState(initialFilters)
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [active, setActive] = useState(null)

  useEffect(() => {
    let isActive = true
    const params = new URLSearchParams({ page: String(page) })
    Object.entries(appliedFilters).forEach(([key, value]) => {
      if (value !== '') params.set(key, value)
    })

    setLoading(true)
    setError('')
    api
      .get(`/admin/settings/audit-logs?${params.toString()}`)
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
    {
      key: 'action',
      label: 'Action',
      render: (log) => (
        <div>
          <code className="small">{log.action}</code>
          <div className="small text-secondary">{log.description}</div>
        </div>
      ),
    },
    { key: 'user', label: 'Administrator', render: (log) => log.user || <span className="text-secondary">System</span> },
    { key: 'model', label: 'Record', render: (log) => log.model_type ? <div><div className="small">{log.model_type.split('\\').pop()}</div><div className="small text-secondary">#{log.model_id}</div></div> : <span className="text-secondary">—</span> },
    { key: 'ip', label: 'IP address', render: (log) => <code className="small">{log.ip_address || '—'}</code> },
    { key: 'created', label: 'When', render: (log) => <span className="small text-secondary">{formatDateTime(log.created_at)}</span> },
    {
      key: 'actions',
      label: '',
      className: 'text-end',
      render: (log) => <button className="btn btn-sm btn-outline-secondary" onClick={() => setActive(log)} type="button">Details</button>,
    },
  ]

  return (
    <div>
      <PageHeader
        eyebrow="Security"
        subtitle="A chronological record of administrator actions across the portal."
        title="Audit logs"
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
          <div className="col-lg-3"><label className="form-label small fw-medium">Search</label><input className="form-control" onChange={(event) => setFilters({ ...filters, search: event.target.value })} placeholder="Action, description or IP" value={filters.search} /></div>
          <div className="col-lg-3"><label className="form-label small fw-medium">Action</label><input className="form-control" onChange={(event) => setFilters({ ...filters, action: event.target.value })} placeholder="e.g. candidate.updated" value={filters.action} /></div>
          <div className="col-lg-2"><label className="form-label small fw-medium">From</label><input className="form-control" onChange={(event) => setFilters({ ...filters, date_from: event.target.value })} type="date" value={filters.date_from} /></div>
          <div className="col-lg-2"><label className="form-label small fw-medium">To</label><input className="form-control" onChange={(event) => setFilters({ ...filters, date_to: event.target.value })} type="date" value={filters.date_to} /></div>
          <div className="col-lg-2 d-grid"><button className="btn btn-primary" type="submit">Filter</button></div>
        </div>
      </form>

      <div className="admin-page-card">
        <DataTable columns={columns} emptyDescription="Audit events will appear here as administrators use the portal." emptyTitle="No audit logs" loading={loading} rows={logs} />
        {meta && <div className="p-3 border-top"><div className="small text-secondary text-center mb-2">Showing {logs.length} of {meta.total} events</div><Pagination meta={meta} onPageChange={setPage} /></div>}
      </div>

      {active && (
        <div className="modal fade show d-block" role="dialog" style={{ backgroundColor: 'rgba(15, 23, 42, 0.55)' }}>
          <div className="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div className="modal-content">
              <div className="modal-header">
                <h2 className="modal-title h5">Audit event #{active.id}</h2>
                <button className="btn-close" onClick={() => setActive(null)} type="button" />
              </div>
              <div className="modal-body">
                <div className="row g-3">
                  <div className="col-md-6"><div className="small text-secondary">Action</div><code>{active.action}</code></div>
                  <div className="col-md-6"><div className="small text-secondary">Administrator</div><div>{active.user || 'System'}</div></div>
                  <div className="col-12"><div className="small text-secondary">Description</div><div>{active.description || '—'}</div></div>
                  <div className="col-md-6"><div className="small text-secondary">Record type</div><div>{active.model_type || '—'}</div></div>
                  <div className="col-md-6"><div className="small text-secondary">Record ID</div><div>{active.model_id || '—'}</div></div>
                  <div className="col-md-6"><div className="small text-secondary">IP address</div><div>{active.ip_address || '—'}</div></div>
                  <div className="col-md-6"><div className="small text-secondary">Time</div><div>{formatDateTime(active.created_at)}</div></div>
                  <div className="col-12"><div className="small text-secondary">User agent</div><div className="small text-break">{active.user_agent || '—'}</div></div>
                  {active.metadata && (
                    <div className="col-12">
                      <div className="small text-secondary mb-1">Metadata</div>
                      <pre className="bg-light border rounded p-3 small mb-0" style={{ whiteSpace: 'pre-wrap' }}>{JSON.stringify(active.metadata, null, 2)}</pre>
                    </div>
                  )}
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

export default AdminAuditLogs
