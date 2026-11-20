import { useEffect, useMemo, useState } from 'react'
import Alert from '../../components/admin/Alert'
import ConfirmDialog from '../../components/admin/ConfirmDialog'
import LoadingBlock from '../../components/admin/LoadingBlock'
import PageHeader from '../../components/admin/PageHeader'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'

function AdminRoles() {
  const { hasPermission } = useAuth()
  const [roles, setRoles] = useState([])
  const [catalog, setCatalog] = useState({ groups: [], legacy: [] })
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [modal, setModal] = useState(null)
  const [name, setName] = useState('')
  const [selected, setSelected] = useState([])
  const [search, setSearch] = useState('')
  const [saving, setSaving] = useState(false)
  const [deleteTarget, setDeleteTarget] = useState(null)
  const [busy, setBusy] = useState(false)

  const canCreate = hasPermission('roles.create')
  const canEdit = hasPermission('roles.edit')
  const canDelete = hasPermission('roles.delete')

  const load = () => {
    setLoading(true)
    setError('')
    Promise.all([
      api.get('/admin/roles').then((response) => response.data.data ?? []),
      api.get('/admin/permissions/catalog').then((response) => response.data.data ?? { groups: [], legacy: [] }),
    ])
      .then(([roleData, catalogData]) => {
        setRoles(roleData)
        setCatalog(catalogData)
      })
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }

  useEffect(() => {
    load()
  }, [])

  const allPermissions = useMemo(() => {
    const items = []
    ;(catalog.groups ?? []).forEach((group) => {
      (group.permissions ?? []).forEach((permission) => items.push(permission))
    })
    ;(catalog.legacy ?? []).forEach((permission) => items.push(permission))
    return items
  }, [catalog])

  const filteredGroups = useMemo(() => {
    const term = search.trim().toLowerCase()
    if (!term) return catalog.groups ?? []

    return (catalog.groups ?? [])
      .map((group) => ({
        ...group,
        permissions: (group.permissions ?? []).filter((permission) =>
          permission.name.toLowerCase().includes(term) || (permission.label ?? '').toLowerCase().includes(term),
        ),
      }))
      .filter((group) => group.permissions.length > 0 || group.label.toLowerCase().includes(term))
  }, [catalog.groups, search])

  const openCreate = () => {
    setName('')
    setSelected([])
    setSearch('')
    setModal({ mode: 'create' })
  }

  const openEdit = (role) => {
    setName(role.name)
    setSelected(role.permissions ?? [])
    setSearch('')
    setModal({ mode: 'edit', role })
  }

  const togglePermission = (permission) => {
    setSelected((current) =>
      current.includes(permission) ? current.filter((item) => item !== permission) : [...current, permission],
    )
  }

  const toggleGroup = (group) => {
    const names = (group.permissions ?? []).map((permission) => permission.name)
    const allSelected = names.length > 0 && names.every((permission) => selected.includes(permission))
    setSelected((current) =>
      allSelected ? current.filter((permission) => !names.includes(permission)) : [...new Set([...current, ...names])],
    )
  }

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setError('')

    const payload = { permissions: selected }
    if (modal.mode === 'create' || !modal.role.is_system) payload.name = name

    try {
      const response = modal.mode === 'edit'
        ? await api.put(`/admin/roles/${modal.role.id}`, payload)
        : await api.post('/admin/roles', payload)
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
      await api.delete(`/admin/roles/${deleteTarget.id}`)
      setNotice('Role deleted.')
      setDeleteTarget(null)
      load()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  if (loading) return <LoadingBlock label="Loading roles and permissions..." />

  const selectedCount = selected.length

  return (
    <div>
      <PageHeader
        actions={canCreate && <button className="btn btn-primary" onClick={openCreate} type="button">Create role</button>}
        eyebrow="Access control"
        subtitle="Choose exactly which parts of the admin portal each role can access."
        title="Roles & permissions"
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <div className="row g-4">
        {roles.map((role) => (
          <div className="col-md-6 col-xl-4" key={role.id}>
            <div className="admin-page-card p-4 h-100 d-flex flex-column">
              <div className="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div>
                  <h2 className="h5 fw-bold mb-1">{role.name}</h2>
                  <div className="small text-secondary">{role.is_system ? 'System role' : 'Custom role'}</div>
                </div>
                {role.is_system && <span className="badge text-bg-primary">System</span>}
              </div>
              <div className="d-flex gap-4 my-3">
                <div>
                  <div className="h4 fw-bold mb-0">{role.permissions_count}</div>
                  <div className="small text-secondary">Permissions</div>
                </div>
                <div>
                  <div className="h4 fw-bold mb-0">{role.users_count}</div>
                  <div className="small text-secondary">Administrators</div>
                </div>
              </div>
              <div className="small text-secondary mb-3" style={{ minHeight: 40 }}>
                {role.permissions?.slice(0, 6).join(', ')}
                {role.permissions_count > 6 ? ` +${role.permissions_count - 6} more` : ''}
              </div>
              <div className="mt-auto d-flex gap-2">
                {canEdit && <button className="btn btn-sm btn-outline-primary" onClick={() => openEdit(role)} type="button">Edit permissions</button>}
                {canDelete && !role.is_system && <button className="btn btn-sm btn-outline-danger" onClick={() => setDeleteTarget(role)} type="button">Delete</button>}
              </div>
            </div>
          </div>
        ))}
      </div>

      {modal && (
        <div className="modal fade show d-block" role="dialog" style={{ backgroundColor: 'rgba(15, 23, 42, 0.55)' }}>
          <div className="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div className="modal-content">
              <form onSubmit={submit}>
                <div className="modal-header">
                  <h2 className="modal-title h5">{modal.mode === 'create' ? 'Create role' : `Edit ${modal.role.name}`}</h2>
                  <button className="btn-close" onClick={() => setModal(null)} type="button" />
                </div>
                <div className="modal-body">
                  <div className="row g-3 mb-4">
                    <div className="col-md-6">
                      <label className="form-label">Role name *</label>
                      <input className="form-control" disabled={modal.mode === 'edit' && modal.role.is_system} onChange={(event) => setName(event.target.value)} required value={name} />
                      {modal.mode === 'edit' && modal.role.is_system && <div className="form-text">System role names cannot be changed.</div>}
                    </div>
                    <div className="col-md-6">
                      <label className="form-label">Find permission</label>
                      <input className="form-control" onChange={(event) => setSearch(event.target.value)} placeholder="Filter by module or action" value={search} />
                    </div>
                  </div>

                  <div className="d-flex justify-content-between align-items-center mb-3">
                    <strong>{selectedCount} permissions selected</strong>
                    <button className="btn btn-sm btn-outline-primary" onClick={() => setSelected(allPermissions.map((permission) => permission.name))} type="button">Select all</button>
                  </div>

                  <div className="row g-3">
                    {filteredGroups.map((group) => {
                      const names = (group.permissions ?? []).map((permission) => permission.name)
                      const allSelected = names.length > 0 && names.every((permission) => selected.includes(permission))
                      return (
                        <div className="col-lg-6" key={group.module ?? group.label}>
                          <div className="admin-permission-group">
                            <div className="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                              <div>
                                <div className="fw-semibold">{group.label}</div>
                                <div className="small text-secondary">{group.module}</div>
                              </div>
                              <button className="btn btn-sm btn-link text-decoration-none" onClick={() => toggleGroup(group)} type="button">
                                {allSelected ? 'Clear' : 'Select all'}
                              </button>
                            </div>
                            <div className="row g-2">
                              {(group.permissions ?? []).map((permission) => (
                                <div className="col-sm-6" key={permission.name}>
                                  <div className="form-check">
                                    <input checked={selected.includes(permission.name)} className="form-check-input" id={`permission-${permission.name}`} onChange={() => togglePermission(permission.name)} type="checkbox" />
                                    <label className="form-check-label small" htmlFor={`permission-${permission.name}`}>
                                      {permission.label}
                                      <span className="d-block text-secondary">{permission.name}</span>
                                    </label>
                                  </div>
                                </div>
                              ))}
                            </div>
                          </div>
                        </div>
                      )
                    })}
                  </div>

                  {(catalog.legacy ?? []).length > 0 && (
                    <details className="mt-4">
                      <summary className="fw-semibold">Legacy permissions</summary>
                      <p className="small text-secondary mt-2">These broad permissions remain available for backwards compatibility. Prefer granular permissions for new roles.</p>
                      <div className="row g-2">
                        {catalog.legacy.map((permission) => (
                          <div className="col-sm-6 col-lg-4" key={permission.name}>
                            <div className="form-check">
                              <input checked={selected.includes(permission.name)} className="form-check-input" id={`legacy-${permission.name}`} onChange={() => togglePermission(permission.name)} type="checkbox" />
                              <label className="form-check-label small" htmlFor={`legacy-${permission.name}`}>{permission.label}<span className="d-block text-secondary">{permission.name}</span></label>
                            </div>
                          </div>
                        ))}
                      </div>
                    </details>
                  )}
                </div>
                <div className="modal-footer">
                  <button className="btn btn-outline-secondary" onClick={() => setModal(null)} type="button">Cancel</button>
                  <button className="btn btn-primary" disabled={saving} type="submit">{saving ? 'Saving...' : 'Save role'}</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      )}

      <ConfirmDialog
        busy={busy}
        confirmLabel="Delete role"
        message="This role will be permanently deleted. Roles assigned to users cannot be deleted."
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        show={Boolean(deleteTarget)}
        title="Delete role?"
      />
    </div>
  )
}

export default AdminRoles

