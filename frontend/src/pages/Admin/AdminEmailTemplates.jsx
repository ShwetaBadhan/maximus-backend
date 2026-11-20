import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import ConfirmDialog from '../../components/admin/ConfirmDialog'
import DataTable from '../../components/admin/DataTable'
import PageHeader from '../../components/admin/PageHeader'
import StatusBadge from '../../components/admin/StatusBadge'
import Pagination from '../../components/Pagination'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'
import { formatDate } from '../../lib/format'

const initialFilters = { search: '', status: '' }

function AdminEmailTemplates() {
  const { hasPermission } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [filters, setFilters] = useState(initialFilters)
  const [appliedFilters, setAppliedFilters] = useState(initialFilters)
  const [templates, setTemplates] = useState([])
  const [meta, setMeta] = useState(null)
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState(location.state?.message ?? '')
  const [deleteTarget, setDeleteTarget] = useState(null)
  const [busy, setBusy] = useState(false)
  const [refreshToken, setRefreshToken] = useState(0)

  const canCreate = hasPermission('email_templates.create') || hasPermission('email_templates.manage')
  const canEdit = hasPermission('email_templates.edit') || hasPermission('email_templates.manage')
  const canDelete = hasPermission('email_templates.delete') || hasPermission('email_templates.manage')

  useEffect(() => {
    let active = true
    const params = new URLSearchParams()

    Object.entries(appliedFilters).forEach(([key, value]) => {
      if (value !== '') params.set(key, value)
    })
    params.set('page', String(page))

    setLoading(true)
    setError('')

    api
      .get(`/admin/email-templates?${params.toString()}`)
      .then((response) => {
        if (active) {
          setTemplates(response.data.data)
          setMeta(response.data.meta)
        }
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

  const refresh = () => setRefreshToken((value) => value + 1)

  const handleSubmit = (event) => {
    event.preventDefault()
    setPage(1)
    setAppliedFilters({ ...filters })
  }

  const handleDuplicate = async (template) => {
    setBusy(true)
    setError('')
    try {
      const response = await api.post(`/admin/email-templates/${template.id}/duplicate`)
      setNotice(response.data.message ?? 'Email template duplicated.')
      refresh()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const handleDelete = async () => {
    setBusy(true)
    setError('')
    try {
      const response = await api.delete(`/admin/email-templates/${deleteTarget.id}`)
      setNotice(response.data.message ?? 'Email template deleted.')
      setDeleteTarget(null)
      refresh()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const columns = [
    {
      key: 'template',
      label: 'Template',
      render: (template) => (
        <div>
          <div className="fw-semibold">{template.label}</div>
          <div className="small text-secondary">{template.key}</div>
        </div>
      ),
    },
    { key: 'subject', label: 'Subject', render: (template) => <span className="small">{template.subject}</span> },
    {
      key: 'variables',
      label: 'Variables',
      render: (template) => (
        <div className="d-flex flex-wrap gap-1">
          {(template.variables ?? []).length === 0 ? (
            <span className="text-secondary small">None</span>
          ) : (
            template.variables.map((variable) => <span className="badge text-bg-light border" key={variable}>{`{${variable}}`}</span>)
          )}
        </div>
      ),
    },
    {
      key: 'status',
      label: 'Status',
      render: (template) => <StatusBadge label={template.is_active ? 'Active' : 'Inactive'} status={template.is_active ? 'active' : 'inactive'} />,
    },
    { key: 'updated', label: 'Updated', render: (template) => <span className="small text-secondary">{formatDate(template.updated_at)}</span> },
    {
      key: 'actions',
      label: '',
      className: 'text-end',
      render: (template) => (
        <div className="btn-group btn-group-sm">
          {canEdit && <Link className="btn btn-outline-secondary" to={`/admin/email-templates/${template.id}/edit`}>Edit</Link>}
          {canCreate && <button className="btn btn-outline-primary" disabled={busy} onClick={() => handleDuplicate(template)} type="button">Duplicate</button>}
          {canDelete && <button className="btn btn-outline-danger" onClick={() => setDeleteTarget(template)} type="button">Delete</button>}
        </div>
      ),
    },
  ]

  return (
    <div>
      <PageHeader
        actions={canCreate && <button className="btn btn-primary" onClick={() => navigate('/admin/email-templates/create')} type="button">New template</button>}
        eyebrow="Communications"
        subtitle="Manage reusable email templates and pick them when sending communications."
        title="Email templates"
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <form className="admin-filter-bar mb-3" onSubmit={handleSubmit}>
        <div className="row g-2 align-items-end">
          <div className="col-md-6">
            <label className="form-label small fw-medium">Search</label>
            <input className="form-control" onChange={(event) => setFilters({ ...filters, search: event.target.value })} placeholder="Label, key or subject" value={filters.search} />
          </div>
          <div className="col-md-3">
            <label className="form-label small fw-medium">Status</label>
            <select className="form-select" onChange={(event) => setFilters({ ...filters, status: event.target.value })} value={filters.status}>
              <option value="">All statuses</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
          <div className="col-md-3 d-grid">
            <button className="btn btn-primary" type="submit">Filter</button>
          </div>
        </div>
      </form>

      <div className="admin-page-card">
        <DataTable
          columns={columns}
          emptyDescription="Create a template to reuse subject lines and message bodies."
          emptyTitle="No email templates found"
          rows={templates}
          loading={loading}
        />
        <Pagination meta={meta} onPageChange={setPage} />
      </div>

      <ConfirmDialog
        busy={busy}
        confirmLabel="Delete template"
        message="Deleting a template removes it from the send dropdown. Emails already sent keep their logged template key."
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        show={Boolean(deleteTarget)}
        title={`Delete ${deleteTarget?.label ?? 'template'}?`}
      />
    </div>
  )
}

export default AdminEmailTemplates
