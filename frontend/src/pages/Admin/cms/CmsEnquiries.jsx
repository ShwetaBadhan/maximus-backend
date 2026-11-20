import { useEffect, useState } from 'react'
import Alert from '../../../components/admin/Alert'
import ConfirmDialog from '../../../components/admin/ConfirmDialog'
import DataTable from '../../../components/admin/DataTable'
import Pagination from '../../../components/Pagination'
import StatusBadge from '../../../components/admin/StatusBadge'
import { useAuth } from '../../../context/AuthContext'
import api, { getErrorMessage } from '../../../lib/api'
import { formatDateTime } from '../../../lib/format'
import { CmsModal } from './CmsShared'

const statuses = ['new', 'read', 'responded', 'archived']

function CmsEnquiries() {
  const { hasPermission } = useAuth()
  const [enquiries, setEnquiries] = useState([])
  const [meta, setMeta] = useState(null)
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [active, setActive] = useState(null)
  const [deleteTarget, setDeleteTarget] = useState(null)
  const [busy, setBusy] = useState(false)
  const [refreshToken, setRefreshToken] = useState(0)

  const canEdit = hasPermission('cms.edit')
  const canDelete = hasPermission('cms.delete')

  useEffect(() => {
    let isActive = true
    const params = new URLSearchParams({ page: String(page) })
    if (search) params.set('search', search)
    if (status) params.set('status', status)

    setLoading(true)
    setError('')
    api
      .get(`/admin/cms/enquiries?${params.toString()}`)
      .then((response) => {
        if (!isActive) return
        setEnquiries(response.data.data)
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
  }, [page, search, status, refreshToken])

  const updateStatus = async (enquiry, nextStatus) => {
    setBusy(true)
    setError('')
    try {
      const response = await api.put(`/admin/cms/enquiries/${enquiry.id}`, { status: nextStatus })
      setNotice(response.data.message)
      if (active?.id === enquiry.id) setActive(response.data.data)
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
      await api.delete(`/admin/cms/enquiries/${deleteTarget.id}`)
      setNotice('Enquiry deleted.')
      setDeleteTarget(null)
      if (active?.id === deleteTarget.id) setActive(null)
      setRefreshToken((value) => value + 1)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const columns = [
    {
      key: 'sender',
      label: 'From',
      render: (enquiry) => (
        <div>
          <button className="btn btn-link p-0 fw-semibold text-decoration-none" onClick={() => setActive(enquiry)} type="button">{enquiry.name}</button>
          <div className="small text-secondary">{enquiry.email}</div>
        </div>
      ),
    },
    { key: 'subject', label: 'Subject', render: (enquiry) => enquiry.subject || <span className="text-secondary">No subject</span> },
    {
      key: 'status',
      label: 'Status',
      render: (enquiry) => canEdit ? (
        <select className="form-select form-select-sm" disabled={busy} onChange={(event) => updateStatus(enquiry, event.target.value)} style={{ minWidth: 120 }} value={enquiry.status}>
          {statuses.map((item) => <option className="text-capitalize" key={item} value={item}>{item}</option>)}
        </select>
      ) : <StatusBadge status={enquiry.status} />,
    },
    { key: 'received', label: 'Received', render: (enquiry) => <span className="small text-secondary">{formatDateTime(enquiry.created_at)}</span> },
    {
      key: 'actions',
      label: '',
      className: 'text-end',
      render: (enquiry) => (
        <div className="d-flex justify-content-end gap-1">
          <button className="btn btn-sm btn-outline-secondary" onClick={() => setActive(enquiry)} type="button">View</button>
          {canDelete && <button className="btn btn-sm btn-outline-danger" onClick={() => setDeleteTarget(enquiry)} type="button">Delete</button>}
        </div>
      ),
    },
  ]

  return (
    <div>
      <div className="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
        <div className="d-flex flex-wrap gap-2">
          <input className="form-control" onChange={(event) => { setPage(1); setSearch(event.target.value) }} placeholder="Search enquiries" style={{ maxWidth: 260 }} value={search} />
          <select className="form-select" onChange={(event) => { setPage(1); setStatus(event.target.value) }} style={{ maxWidth: 170 }} value={status}>
            <option value="">All statuses</option>
            {statuses.map((item) => <option className="text-capitalize" key={item} value={item}>{item}</option>)}
          </select>
        </div>
      </div>

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <div className="admin-page-card">
        <DataTable columns={columns} emptyDescription="Messages sent through the public contact form will appear here." emptyTitle="No enquiries" loading={loading} rows={enquiries} />
        {meta && <div className="p-3 border-top"><div className="small text-secondary text-center mb-2">Showing {enquiries.length} of {meta.total} enquiries</div><Pagination meta={meta} onPageChange={setPage} /></div>}
      </div>

      {active && (
        <CmsModal footer={<button className="btn btn-outline-secondary" onClick={() => setActive(null)} type="button">Close</button>} onClose={() => setActive(null)} size="modal-lg" title={active.subject || 'Contact enquiry'}>
          <div className="row g-3 mb-3">
            <div className="col-md-6"><div className="small text-secondary">Name</div><div className="fw-medium">{active.name}</div></div>
            <div className="col-md-6"><div className="small text-secondary">Email</div><a href={`mailto:${active.email}`}>{active.email}</a></div>
            <div className="col-md-6"><div className="small text-secondary">Phone</div><div>{active.phone || '—'}</div></div>
            <div className="col-md-6"><div className="small text-secondary">Received</div><div>{formatDateTime(active.created_at)}</div></div>
            <div className="col-md-6"><div className="small text-secondary">Status</div><StatusBadge status={active.status} /></div>
            <div className="col-md-6"><div className="small text-secondary">Handled by</div><div>{active.handler || '—'}</div></div>
          </div>
          <div className="small text-secondary mb-1">Message</div>
          <div className="border rounded p-3 bg-light" style={{ whiteSpace: 'pre-line' }}>{active.message}</div>
          {canEdit && (
            <div className="mt-3">
              <label className="form-label">Update status</label>
              <select className="form-select" disabled={busy} onChange={(event) => updateStatus(active, event.target.value)} value={active.status}>
                {statuses.map((item) => <option className="text-capitalize" key={item} value={item}>{item}</option>)}
              </select>
            </div>
          )}
        </CmsModal>
      )}

      <ConfirmDialog busy={busy} confirmLabel="Delete enquiry" message="This enquiry will be permanently deleted." onCancel={() => setDeleteTarget(null)} onConfirm={handleDelete} show={Boolean(deleteTarget)} title="Delete enquiry?" />
    </div>
  )
}

export default CmsEnquiries
