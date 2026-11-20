import { useEffect, useState } from 'react'
import Alert from '../../components/admin/Alert'
import ConfirmDialog from '../../components/admin/ConfirmDialog'
import DataTable from '../../components/admin/DataTable'
import PageHeader from '../../components/admin/PageHeader'
import SearchableSelect from '../../components/admin/SearchableSelect'
import StatusBadge from '../../components/admin/StatusBadge'
import Pagination from '../../components/Pagination'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'
import { formatDateTime } from '../../lib/format'

const emptyForm = { name: '', email: '', phone: '', password: '', account_status: 'active', roles: [] }

function AdminUsers() {
  const { hasPermission, user: currentUser } = useAuth()
  const [users, setUsers] = useState([])
  const [roles, setRoles] = useState([])
  const [meta, setMeta] = useState(null)
  const [filters, setFilters] = useState({ search: '', role: '', status: '', trashed: '' })
  const [appliedFilters, setAppliedFilters] = useState({ search: '', role: '', status: '', trashed: '' })
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [modal, setModal] = useState(null)
  const [form, setForm] = useState(emptyForm)
  const [saving, setSaving] = useState(false)
  const [deleteTarget, setDeleteTarget] = useState(null)
  const [busy, setBusy] = useState(false)
  const [refreshToken, setRefreshToken] = useState(0)

  const canCreate = hasPermission('users.create')
  const canEdit = hasPermission('users.edit')
  const canDelete = hasPermission('users.delete')

  useEffect(() => {
    api
      .get('/admin/roles')
      .then((response) => setRoles(response.data.data ?? []))
      .catch(() => setRoles([]))
  }, [])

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
      .get(`/admin/users?${params.toString()}`)
      .then((response) => {
        if (!active) return
        setUsers(response.data.data)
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

  const openCreate = () => {
    setForm(emptyForm)
    setModal({ mode: 'create' })
  }

  const openEdit = (user) => {
    setForm({
      name: user.name ?? '',
      email: user.email ?? '',
      phone: user.phone ?? '',
      password: '',
      account_status: user.account_status ?? 'active',
      roles: user.roles ?? [],
    })
    setModal({ mode: 'edit', id: user.id })
  }

  const toggleRole = (roleName) => {
    setForm((current) => ({
      ...current,
      roles: current.roles.includes(roleName)
        ? current.roles.filter((role) => role !== roleName)
        : [...current.roles, roleName],
    }))
  }

  const submit = async (event) => {
    event.preventDefault()
    if (form.roles.length === 0) {
      setError('Select at least one role.')
      return
    }

    setSaving(true)
    setError('')
    const payload = { ...form }
    if (!payload.password) delete payload.password

    try {
      const response = modal.mode === 'edit'
        ? await api.put(`/admin/users/${modal.id}`, payload)
        : await api.post('/admin/users', payload)
      setNotice(response.data.message)
      setModal(null)
      setRefreshToken((value) => value + 1)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  const toggleStatus = async (user) => {
    setBusy(true)
    setError('')
    try {
      const response = await api.post(`/admin/users/${user.id}/status`, { status: user.account_status === 'active' ? 'suspended' : 'active' })
      setNotice(response.data.message)
      setRefreshToken((value) => value + 1)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const restore = async (user) => {
    setBusy(true)
    try {
      const response = await api.post(`/admin/users/${user.id}/restore`)
      setNotice(response.data.message)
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
      await api.delete(`/admin/users/${deleteTarget.id}`)
      setNotice('Administrator deleted.')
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
      key: 'name',
      label: 'Administrator',
      render: (user) => (
        <div>
          <div className="fw-semibold">{user.name}{user.id === currentUser?.id ? ' (you)' : ''}</div>
          <div className="small text-secondary">{user.email}</div>
        </div>
      ),
    },
    {
      key: 'roles',
      label: 'Roles',
      render: (user) => (
        <div className="d-flex flex-wrap gap-1">
          {(user.roles ?? []).map((role) => <span className="badge text-bg-light border" key={role}>{role}</span>)}
        </div>
      ),
    },
    { key: 'status', label: 'Status', render: (user) => <StatusBadge status={user.account_status} /> },
    { key: 'login', label: 'Last login', render: (user) => <span className="small text-secondary">{user.last_login_at ? formatDateTime(user.last_login_at) : 'Never'}</span> },
    {
      key: 'actions',
      label: '',
      className: 'text-end',
      render: (user) => {
        if (user.deleted_at) return <button className="btn btn-sm btn-outline-primary" disabled={busy} onClick={() => restore(user)} type="button">Restore</button>
        return (
          <div className="d-flex justify-content-end gap-1">
            {canEdit && <button className="btn btn-sm btn-outline-secondary" onClick={() => openEdit(user)} type="button">Edit</button>}
            {canEdit && user.id !== currentUser?.id && (
              <button className="btn btn-sm btn-outline-secondary" disabled={busy} onClick={() => toggleStatus(user)} type="button">
                {user.account_status === 'active' ? 'Suspend' : 'Activate'}
              </button>
            )}
            {canDelete && user.id !== currentUser?.id && (
              <button className="btn btn-sm btn-outline-danger" onClick={() => setDeleteTarget(user)} type="button">Delete</button>
            )}
          </div>
        )
      },
    },
  ]

  return (
    <div>
      <PageHeader
        actions={canCreate && <button className="btn btn-primary" onClick={openCreate} type="button">Add administrator</button>}
        eyebrow="Access control"
        subtitle="Manage administrator accounts and the roles assigned to them."
        title="Administrators"
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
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
          <div className="col-lg-4"><label className="form-label small fw-medium">Search</label><input className="form-control" onChange={(event) => setFilters({ ...filters, search: event.target.value })} placeholder="Name or email" value={filters.search} /></div>
          <div className="col-lg-3"><label className="form-label small fw-medium">Role</label><SearchableSelect onChange={(event) => setFilters({ ...filters, role: event.target.value })} options={roles.map((role) => ({ value: role.name, label: role.name }))} placeholder="All roles" value={filters.role} /></div>
          <div className="col-lg-2"><label className="form-label small fw-medium">Status</label><select className="form-select" onChange={(event) => setFilters({ ...filters, status: event.target.value })} value={filters.status}><option value="">Any</option><option value="active">Active</option><option value="suspended">Suspended</option></select></div>
          <div className="col-lg-2"><label className="form-label small fw-medium">Records</label><select className="form-select" onChange={(event) => setFilters({ ...filters, trashed: event.target.value })} value={filters.trashed}><option value="">Active</option><option value="only">Deleted</option></select></div>
          <div className="col-lg-1 d-grid"><button className="btn btn-primary" type="submit">Filter</button></div>
        </div>
      </form>

      <div className="admin-page-card">
        <DataTable columns={columns} emptyDescription="Add an administrator to delegate admin portal work." emptyTitle="No administrators found" loading={loading} rows={users} />
        {meta && (
          <div className="p-3 border-top">
            <div className="small text-secondary text-center mb-2">Showing {users.length} of {meta.total} administrators</div>
            <Pagination meta={meta} onPageChange={setPage} />
          </div>
        )}
      </div>

      {modal && (
        <div className="modal fade show d-block" role="dialog" style={{ backgroundColor: 'rgba(15, 23, 42, 0.55)' }}>
          <div className="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div className="modal-content">
              <form onSubmit={submit}>
                <div className="modal-header">
                  <h2 className="modal-title h5">{modal.mode === 'edit' ? 'Edit administrator' : 'Add administrator'}</h2>
                  <button className="btn-close" onClick={() => setModal(null)} type="button" />
                </div>
                <div className="modal-body">
                  <div className="row g-3">
                    <div className="col-md-6"><label className="form-label">Full name *</label><input className="form-control" onChange={(event) => setForm({ ...form, name: event.target.value })} required value={form.name} /></div>
                    <div className="col-md-6"><label className="form-label">Email *</label><input className="form-control" onChange={(event) => setForm({ ...form, email: event.target.value })} required type="email" value={form.email} /></div>
                    <div className="col-md-6"><label className="form-label">Phone</label><input className="form-control" onChange={(event) => setForm({ ...form, phone: event.target.value })} value={form.phone} /></div>
                    <div className="col-md-6"><label className="form-label">Password {modal.mode === 'edit' ? '(leave blank to keep)' : '*'}</label><input className="form-control" onChange={(event) => setForm({ ...form, password: event.target.value })} required={modal.mode === 'create'} type="password" value={form.password} /></div>
                    <div className="col-md-6"><label className="form-label">Account status</label><select className="form-select" onChange={(event) => setForm({ ...form, account_status: event.target.value })} value={form.account_status}><option value="active">Active</option><option value="suspended">Suspended</option></select></div>
                    <div className="col-12">
                      <label className="form-label">Roles *</label>
                      <div className="row g-2">
                        {roles.map((role) => (
                          <div className="col-md-6" key={role.id}>
                            <label className={`admin-role-option ${form.roles.includes(role.name) ? 'is-selected' : ''}`}>
                              <input checked={form.roles.includes(role.name)} className="form-check-input me-2" onChange={() => toggleRole(role.name)} type="checkbox" />
                              <span>
                                <span className="fw-medium d-block">{role.name}</span>
                                <span className="small text-secondary">{role.permissions_count} permissions{role.is_system ? ' · system role' : ''}</span>
                              </span>
                            </label>
                          </div>
                        ))}
                      </div>
                    </div>
                  </div>
                </div>
                <div className="modal-footer">
                  <button className="btn btn-outline-secondary" onClick={() => setModal(null)} type="button">Cancel</button>
                  <button className="btn btn-primary" disabled={saving} type="submit">{saving ? 'Saving...' : 'Save administrator'}</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      )}

      <ConfirmDialog
        busy={busy}
        confirmLabel="Delete administrator"
        message={`This will remove ${deleteTarget?.name ?? 'this administrator'}'s access to the admin portal.`}
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        show={Boolean(deleteTarget)}
        title="Delete administrator?"
      />
    </div>
  )
}

export default AdminUsers
