import { useEffect, useState } from 'react'
import Alert from '../../../components/admin/Alert'
import ConfirmDialog from '../../../components/admin/ConfirmDialog'
import EmptyState from '../../../components/admin/EmptyState'
import LoadingBlock from '../../../components/admin/LoadingBlock'
import { useAuth } from '../../../context/AuthContext'
import api, { getErrorMessage } from '../../../lib/api'
import { CmsModal, ImageField, Toggle } from './CmsShared'

const emptyForm = {
  author_name: '',
  author_role: '',
  company: '',
  quote: '',
  photo: '',
  rating: 5,
  sort_order: 0,
  is_active: true,
}

function CmsTestimonials() {
  const { hasPermission } = useAuth()
  const [testimonials, setTestimonials] = useState([])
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
      .get(`/admin/cms/testimonials${search ? `?search=${encodeURIComponent(search)}` : ''}`)
      .then((response) => {
        if (active) setTestimonials(response.data.data ?? [])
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

  const openEdit = (testimonial) => {
    setForm({
      author_name: testimonial.author_name ?? '',
      author_role: testimonial.author_role ?? '',
      company: testimonial.company ?? '',
      quote: testimonial.quote ?? '',
      photo: testimonial.photo ?? '',
      rating: testimonial.rating ?? 5,
      sort_order: testimonial.sort_order ?? 0,
      is_active: Boolean(testimonial.is_active),
    })
    setModal({ mode: 'edit', id: testimonial.id })
  }

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setError('')
    try {
      const response = modal.mode === 'edit'
        ? await api.put(`/admin/cms/testimonials/${modal.id}`, form)
        : await api.post('/admin/cms/testimonials', form)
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
      await api.delete(`/admin/cms/testimonials/${deleteTarget.id}`)
      setNotice('Testimonial deleted.')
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
        <input className="form-control" onChange={(event) => setSearch(event.target.value)} placeholder="Search testimonials" style={{ maxWidth: 300 }} value={search} />
        {canCreate && <button className="btn btn-primary" onClick={openCreate} type="button">New testimonial</button>}
      </div>

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      {loading ? <LoadingBlock label="Loading testimonials..." /> : testimonials.length === 0 ? (
        <div className="admin-page-card"><EmptyState description="Add social proof from candidates and employers." title="No testimonials yet" /></div>
      ) : (
        <div className="row g-3">
          {testimonials.map((testimonial) => (
            <div className="col-md-6 col-xl-4" key={testimonial.id}>
              <div className="admin-page-card p-4 h-100 d-flex flex-column">
                <div className="d-flex justify-content-between align-items-start gap-2">
                  <div className="d-flex gap-2 align-items-center">
                    {testimonial.photo ? <img alt="" className="rounded-circle object-fit-cover" height="44" src={testimonial.photo.startsWith('http') ? testimonial.photo : `${(api.defaults.baseURL ?? '').replace(/\/api\/v1\/?$/, '')}/storage/${testimonial.photo.replace(/^\/+/, '')}`} width="44" /> : <span className="admin-avatar">{(testimonial.author_name ?? 'T').slice(0, 1)}</span>}
                    <div>
                      <div className="fw-semibold">{testimonial.author_name}</div>
                      <div className="small text-secondary">{testimonial.author_role}{testimonial.company ? `, ${testimonial.company}` : ''}</div>
                    </div>
                  </div>
                  <span className={`badge ${testimonial.is_active ? 'text-bg-success' : 'text-bg-secondary'}`}>{testimonial.is_active ? 'Active' : 'Hidden'}</span>
                </div>
                <div className="text-warning my-2">{'★'.repeat(testimonial.rating ?? 0)}{'☆'.repeat(5 - (testimonial.rating ?? 0))}</div>
                <p className="small flex-grow-1">{testimonial.quote}</p>
                <div className="d-flex justify-content-between align-items-center">
                  <span className="small text-secondary">Order: {testimonial.sort_order}</span>
                  <div className="d-flex gap-1">
                    {canEdit && <button className="btn btn-sm btn-outline-secondary" onClick={() => openEdit(testimonial)} type="button">Edit</button>}
                    {canDelete && <button className="btn btn-sm btn-outline-danger" onClick={() => setDeleteTarget(testimonial)} type="button">Delete</button>}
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
              <button className="btn btn-primary" disabled={saving} form="testimonial-form" type="submit">{saving ? 'Saving...' : 'Save testimonial'}</button>
            </>
          )}
          onClose={() => setModal(null)}
          size="modal-lg"
          title={modal.mode === 'edit' ? 'Edit testimonial' : 'New testimonial'}
        >
          <form id="testimonial-form" onSubmit={submit}>
            <div className="row g-3">
              <div className="col-md-6"><label className="form-label">Author name *</label><input className="form-control" onChange={(event) => setForm({ ...form, author_name: event.target.value })} required value={form.author_name} /></div>
              <div className="col-md-6"><label className="form-label">Author role</label><input className="form-control" onChange={(event) => setForm({ ...form, author_role: event.target.value })} value={form.author_role} /></div>
              <div className="col-md-6"><label className="form-label">Company</label><input className="form-control" onChange={(event) => setForm({ ...form, company: event.target.value })} value={form.company} /></div>
              <div className="col-md-3"><label className="form-label">Rating</label><select className="form-select" onChange={(event) => setForm({ ...form, rating: event.target.value })} value={form.rating}>{[1, 2, 3, 4, 5].map((rating) => <option key={rating} value={rating}>{rating} star{rating > 1 ? 's' : ''}</option>)}</select></div>
              <div className="col-md-3"><label className="form-label">Sort order</label><input className="form-control" min="0" onChange={(event) => setForm({ ...form, sort_order: event.target.value })} type="number" value={form.sort_order} /></div>
              <div className="col-12"><label className="form-label">Quote *</label><textarea className="form-control" onChange={(event) => setForm({ ...form, quote: event.target.value })} required rows="4" value={form.quote} /></div>
              <div className="col-md-8"><ImageField label="Photo" onChange={(photo) => setForm((current) => ({ ...current, photo }))} value={form.photo} /></div>
              <div className="col-md-4 d-flex align-items-end"><Toggle checked={form.is_active} label="Active" onChange={(is_active) => setForm((current) => ({ ...current, is_active }))} /></div>
            </div>
          </form>
        </CmsModal>
      )}

      <ConfirmDialog busy={busy} confirmLabel="Delete testimonial" message="This testimonial will be permanently deleted." onCancel={() => setDeleteTarget(null)} onConfirm={handleDelete} show={Boolean(deleteTarget)} title="Delete testimonial?" />
    </div>
  )
}

export default CmsTestimonials
