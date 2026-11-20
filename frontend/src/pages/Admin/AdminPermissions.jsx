import { useEffect, useMemo, useState } from 'react'
import Alert from '../../components/admin/Alert'
import ConfirmDialog from '../../components/admin/ConfirmDialog'
import DataTable from '../../components/admin/DataTable'
import PageHeader from '../../components/admin/PageHeader'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'

function AdminPermissions() {
  const { hasPermission } = useAuth()
  const [permissions, setPermissions] = useState([])
  const [catalog, setCatalog] = useState({ groups: [], legacy: [] })
  const [search, setSearch] = useState('')
  const [type, setType] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [modal, setModal] = useState(null)
  const [name, setName] = useState('')
  const [saving, setSaving] = useState(false)
  const [deleteTarget, setDeleteTarget] = useState(null)
  const [busy, setBusy] = useState(false)

  const canCreate = hasPermission('permissions.create')
  const canEdit = hasPermission('permissions.edit')
  const canDelete = hasPermission('permissions.delete')

  const load = () => {
    setLoading(true)
    setError('')
    Promise.all([
      api.get('/admin/permissions').then((response) => response.data.data ?? []),
      api.get('/admin/permissions/catalog').then((response) => response.data.data ?? { groups: [], legacy: [] }),
    ])
      .then(([permissionData, catalogData]) => {
        setPermissions(permissionData)
        setCatalog(catalogData)
      })
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }

  useEffect(() => {
    load()
  }, [])

  const filtered = useMemo(() => {
    const term = search.trim().toLowerCase()
    return permissions.filter((permission) => {
      if (type === 'legacy' && !permission.is_legacy) return false
      if (type === 'granular' && permission.is_legacy) return false
      if (!term) return true
      return permission.name.toLowerCase().includes(term) || (permission.label ?? '').toLowerCase().includes(term)
    })
  }, [permissions, search, type])

  const granularCount = permissions.filter((permission) => !permission.is_legacy).length
  const legacyCount = permissions.filter((permission) => permission.is_legacy).length

  const openCreate = () => {
    setName('')
    setModal({ mode: 'create' })
  }

  const openRename = (permission) => {
    setName(permission.name)
    setModal({ mode: 'edit', permission })
  }

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setError('')
    try {
      const response = modal.mode === 'edit'
        ? await api.put(`/admin/permissions/${modal.permission.id}`, { name })
        : await api.post('/admin/permissions', { name })
      setNotice(response.data.message)
      setModal(null)
      load()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  const handleDelete = async () => {
    setBusy(true)
    try {
      await api.delete(`/admin/permissions/${deleteTarget.id}`)
      setNotice('Permission deleted.')
      setDeleteTarget(null)
      load()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const columns = [
    {
      key: 'name',
      label: 'Permission',
      render: (permission) => (
        <div>
          <div className="fw-semibold">{permission.label}</div>
          <code className="small">{permission.name}</code>
        </div>
      ),
    },
    {
      key: 'type',
      label: 'Type',
      render: (permission) => <span className={`badge ${permission.is_legacy ? 'text-bg-warning' : 'text-bg-light border'}`}>{permission.is_legacy ? 'Legacy' : 'Granular'}</span>,
    },
    { key: 'roles', label: 'Assigned roles', render: (permission) => <span className="badge text-bg-light border">{permission.roles_count}</span> },
    {
      key: 'actions',
      label: '',
      className: 'text-end',
      render: (permission) => (
        <div className="d-flex justify-content-end gap-1">
          {canEdit && <button className="btn btn-sm btn-outline-secondary" onClick={() => openRename(permission)} type="button">Rename</button>}
          {canDelete && <button className="btn btn-sm btn-outline-danger" disabled={permission.roles_count > 0} onClick={() => setDeleteTarget(permission)} title={permission.roles_count > 0 ? 'Remove from all roles first' : ''} type="button">Delete</button>}
        </div>
      ),
    },
  ]

  return (
    <div>
      <PageHeader
        actions={canCreate && <button className="btn btn-primary" onClick={openCreate} type="button">Add permission</button>}
        eyebrow="Access control"
        subtitle="The permission catalogue used by roles and protected admin routes."
        title="Permissions"
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <div className="row g-3 mb-4">
        <div className="col-md-4"><div className="admin-page-card p-3"><div className="small text-secondary">Total permissions</div><div className="h3 fw-bold mb-0">{permissions.length}</div></div></div>
        <div className="col-md-4"><div className="admin-page-card p-3"><div className="small text-secondary">Granular permissions</div><div className="h3 fw-bold mb-0">{granularCount}</div></div></div>
        <div className="col-md-4"><div className="admin-page-card p-3"><div className="small text-secondary">Legacy aliases</div><div className="h3 fw-bold mb-0">{legacyCount}</div></div></div>
      </div>

      <div className="admin-filter-bar mb-3">
        <div className="row g-2 align-items-end">
          <div className="col-md-6"><label className="form-label small fw-medium">Search</label><input className="form-control" onChange={(event) => setSearch(event.target.value)} placeholder="Filter permissions" value={search} /></div>
          <div className="col-md-3"><label className="form-label small fw-medium">Type</label><select className="form-select" onChange={(event) => setType(event.target.value)} value={type}><option value="">All</option><option value="granular">Granular</option><option value="legacy">Legacy</option></select></div>
          <div className="col-md-3"><label className="form-label small fw-medium">Catalogue modules</label><div className="form-control-plaintext fw-semibold">{catalog.groups?.length ?? 0} modules</div></div>
        </div>
      </div>

      <div className="admin-page-card">
        <DataTable columns={columns} emptyDescription="No permissions match the current filters." emptyTitle="No permissions found" loading={loading} rows={filtered} />
      </div>

      {modal && (
        <div className="modal fade show d-block" role="dialog" style={{ backgroundColor: 'rgba(15, 23, 42, 0.55)' }}>
          <div className="modal-dialog modal-dialog-centered">
            <div className="modal-content">
              <form onSubmit={submit}>
                <div className="modal-header">
                  <h2 className="modal-title h5">{modal.mode === 'edit' ? 'Rename permission' : 'Add permission'}</h2>
                  <button className="btn-close" onClick={() => setModal(null)} type="button" />
                </div>
                <div className="modal-body">
                  <label className="form-label">Permission name *</label>
                  <input className="form-control" onChange={(event) => setName(event.target.value)} pattern="^[a-z0-9_]+(\.[a-z0-9_]+)+$" placeholder="module.action" required value={name} />
                  <div className="form-text">Use lowercase letters, numbers and underscores in the format <code>module.action</code>, e.g. <code>candidates.view</code>.</div>
                </div>
                <div className="modal-footer">
                  <button className="btn btn-outline-secondary" onClick={() => setModal(null)} type="button">Cancel</button>
                  <button className="btn btn-primary" disabled={saving} type="submit">{saving ? 'Saving...' : 'Save permission'}</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      )}

      <ConfirmDialog
        busy={busy}
        confirmLabel="Delete permission"
        message="This permission will be permanently deleted. Permissions still assigned to a role cannot be deleted."
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        show={Boolean(deleteTarget)}
        title="Delete permission?"
      />
    </div>
  )
}

export default AdminPermissions
