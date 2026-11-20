import { useEffect, useState } from 'react'
import Alert from '../../../components/admin/Alert'
import ConfirmDialog from '../../../components/admin/ConfirmDialog'
import EmptyState from '../../../components/admin/EmptyState'
import LoadingBlock from '../../../components/admin/LoadingBlock'
import { useAuth } from '../../../context/AuthContext'
import api, { getErrorMessage } from '../../../lib/api'
import { CmsModal, ImageField, Toggle } from './CmsShared'

const emptyForm = { name: '', designation: '', bio: '', photo: '', linkedin_url: '', sort_order: 0, is_active: true }

function CmsTeam() {
  const { hasPermission } = useAuth()
  const [members, setMembers] = useState([])
  const [search, setSearch] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [modal, setModal] = useState(null)
  const [form, setForm] = useState(emptyForm)
  const [saving, setSaving] = useState(false)
  const [deleteTarget, setDeleteTarget] = useState(null)
  const [busy, setBusy] = useState(false)
  const [refreshToken, setRefreshToken] = useState(0)

  const canCreate = hasPermission('cms.create')
  const canEdit = hasPermission('cms.edit')
  const canDelete = hasPermission('cms.delete')

  useEffect(() => {
    let active = true
    setLoading(true)
    api
      .get(`/admin/cms/team${search ? `?search=${encodeURIComponent(search)}` : ''}`)
      .then((response) => {
        if (active) setMembers(response.data.data ?? [])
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
  }, [search, refreshToken])

  const openCreate = () => {
    setForm(emptyForm)
    setModal({ mode: 'create' })
  }

  const openEdit = (member) => {
    setForm({
      name: member.name ?? '',
      designation: member.designation ?? '',
      bio: member.bio ?? '',
      photo: member.photo ?? '',
      linkedin_url: member.linkedin_url ?? '',
      sort_order: member.sort_order ?? 0,
      is_active: Boolean(member.is_active),
    })
    setModal({ mode: 'edit', id: member.id })
  }

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setError('')
    try {
      const response = modal.mode === 'edit'
        ? await api.put(`/admin/cms/team/${modal.id}`, form)
        : await api.post('/admin/cms/team', form)
      setNotice(response.data.message)
      setModal(null)
      setRefreshToken((value) => value + 1)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  const handleDelete = async () => {
    setBusy(true)
    try {
      await api.delete(`/admin/cms/team/${deleteTarget.id}`)
      setNotice('Team member deleted.')
      setDeleteTarget(null)
      setRefreshToken((value) => value + 1)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  return (
    <div>
      <div className="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
        <input className="form-control" onChange={(event) => setSearch(event.target.value)} placeholder="Search team" style={{ maxWidth: 300 }} value={search} />
        {canCreate && <button className="btn btn-primary" onClick={openCreate} type="button">Add team member</button>}
      </div>

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      {loading ? <LoadingBlock label="Loading team..." /> : members.length === 0 ? (
        <div className="admin-page-card"><EmptyState description="Add the people behind the company." title="No team members yet" /></div>
      ) : (
        <div className="row g-3">
          {members.map((member) => (
            <div className="col-md-6 col-xl-4" key={member.id}>
              <div className="admin-page-card p-4 h-100 d-flex flex-column">
                <div className="d-flex justify-content-between align-items-start gap-2">
                  <div className="d-flex gap-2 align-items-center">
                    {member.photo ? <img alt="" className="rounded-circle object-fit-cover" height="48" src={member.photo.startsWith('http') ? member.photo : `${(api.defaults.baseURL ?? '').replace(/\/api\/v1\/?$/, '')}/storage/${member.photo.replace(/^\/+/, '')}`} width="48" /> : <span className="admin-avatar">{(member.name ?? 'T').slice(0, 1)}</span>}
                    <div>
                      <div className="fw-semibold">{member.name}</div>
                      <div className="small text-secondary">{member.designation}</div>
                    </div>
                  </div>
                  <span className={`badge ${member.is_active ? 'text-bg-success' : 'text-bg-secondary'}`}>{member.is_active ? 'Active' : 'Hidden'}</span>
                </div>
                <p className="small text-secondary mt-3 flex-grow-1">{member.bio || 'No bio added.'}</p>
                <div className="d-flex justify-content-between align-items-center">
                  <span className="small text-secondary">Order: {member.sort_order}</span>
                  <div className="d-flex gap-1">
                    {canEdit && <button className="btn btn-sm btn-outline-secondary" onClick={() => openEdit(member)} type="button">Edit</button>}
                    {canDelete && <button className="btn btn-sm btn-outline-danger" onClick={() => setDeleteTarget(member)} type="button">Delete</button>}
                  </div>
                </div>
              </div>
            </div>
          ))}
        </div>
      )}

      {modal && (
        <CmsModal
          footer={(
            <>
              <button className="btn btn-outline-secondary" onClick={() => setModal(null)} type="button">Cancel</button>
              <button className="btn btn-primary" disabled={saving} form="team-form" type="submit">{saving ? 'Saving...' : 'Save team member'}</button>
            </>
          )}
          onClose={() => setModal(null)}
          size="modal-lg"
          title={modal.mode === 'edit' ? 'Edit team member' : 'Add team member'}
        >
          <form id="team-form" onSubmit={submit}>
            <div className="row g-3">
              <div className="col-md-6"><label className="form-label">Name *</label><input className="form-control" onChange={(event) => setForm({ ...form, name: event.target.value })} required value={form.name} /></div>
              <div className="col-md-6"><label className="form-label">Designation *</label><input className="form-control" onChange={(event) => setForm({ ...form, designation: event.target.value })} required value={form.designation} /></div>
              <div className="col-12"><label className="form-label">Bio</label><textarea className="form-control" onChange={(event) => setForm({ ...form, bio: event.target.value })} rows="4" value={form.bio} /></div>
              <div className="col-md-6"><label className="form-label">LinkedIn URL</label><input className="form-control" onChange={(event) => setForm({ ...form, linkedin_url: event.target.value })} type="url" value={form.linkedin_url} /></div>
              <div className="col-md-3"><label className="form-label">Sort order</label><input className="form-control" min="0" onChange={(event) => setForm({ ...form, sort_order: event.target.value })} type="number" value={form.sort_order} /></div>
              <div className="col-md-3 d-flex align-items-end"><Toggle checked={form.is_active} label="Active" onChange={(is_active) => setForm((current) => ({ ...current, is_active }))} /></div>
              <div className="col-md-8"><ImageField label="Photo" onChange={(photo) => setForm((current) => ({ ...current, photo }))} value={form.photo} /></div>
            </div>
          </form>
        </CmsModal>
      )}

      <ConfirmDialog busy={busy} confirmLabel="Delete team member" message="This team member will be permanently deleted." onCancel={() => setDeleteTarget(null)} onConfirm={handleDelete} show={Boolean(deleteTarget)} title="Delete team member?" />
    </div>
  )
}

export default CmsTeam
