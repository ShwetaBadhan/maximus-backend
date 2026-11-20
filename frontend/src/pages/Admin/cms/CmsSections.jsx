import { useEffect, useState } from 'react'
import Alert from '../../../components/admin/Alert'
import EmptyState from '../../../components/admin/EmptyState'
import LoadingBlock from '../../../components/admin/LoadingBlock'
import { useAuth } from '../../../context/AuthContext'
import api, { getErrorMessage } from '../../../lib/api'
import { CmsModal, ImageField, Toggle } from './CmsShared'

const emptyForm = {
  title: '',
  subtitle: '',
  contentText: '',
  image: '',
  cta_label: '',
  cta_url: '',
  sort_order: 0,
  is_active: true,
}

function CmsSections() {
  const { hasPermission } = useAuth()
  const [sections, setSections] = useState([])
  const [search, setSearch] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [modal, setModal] = useState(null)
  const [form, setForm] = useState(emptyForm)
  const [saving, setSaving] = useState(false)
  const [refreshToken, setRefreshToken] = useState(0)

  const canEdit = hasPermission('cms.edit')

  useEffect(() => {
    let active = true
    setLoading(true)
    api
      .get(`/admin/cms/sections${search ? `?search=${encodeURIComponent(search)}` : ''}`)
      .then((response) => {
        if (active) setSections(response.data.data ?? [])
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

  const openEdit = (section) => {
    setForm({
      title: section.title ?? '',
      subtitle: section.subtitle ?? '',
      contentText: section.content ? JSON.stringify(section.content, null, 2) : '',
      image: section.image ?? '',
      cta_label: section.cta_label ?? '',
      cta_url: section.cta_url ?? '',
      sort_order: section.sort_order ?? 0,
      is_active: Boolean(section.is_active),
    })
    setModal({ section })
  }

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setError('')

    let content = null
    if (form.contentText.trim()) {
      try {
        content = JSON.parse(form.contentText)
      } catch {
        setError('Section content must be valid JSON.')
        setSaving(false)
        return
      }
    }

    try {
      const response = await api.put(`/admin/cms/sections/${modal.section.id}`, {
        title: form.title,
        subtitle: form.subtitle,
        content,
        image: form.image,
        cta_label: form.cta_label,
        cta_url: form.cta_url,
        sort_order: Number(form.sort_order),
        is_active: form.is_active,
      })
      setNotice(response.data.message)
      setModal(null)
      setRefreshToken((value) => value + 1)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  return (
    <div>
      <div className="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
        <input className="form-control" onChange={(event) => setSearch(event.target.value)} placeholder="Search homepage sections" style={{ maxWidth: 300 }} value={search} />
      </div>

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      {loading ? <LoadingBlock label="Loading homepage sections..." /> : sections.length === 0 ? (
        <div className="admin-page-card"><EmptyState description="Homepage sections are managed by the site template." title="No sections found" /></div>
      ) : (
        <div className="row g-3">
          {sections.map((section) => (
            <div className="col-md-6" key={section.id}>
              <div className="admin-page-card p-4 h-100">
                <div className="d-flex justify-content-between align-items-start gap-2 mb-2">
                  <div>
                    <div className="small text-secondary text-uppercase">{section.section_key}</div>
                    <h2 className="h5 fw-bold mb-1">{section.title || 'Untitled section'}</h2>
                  </div>
                  <span className={`badge ${section.is_active ? 'text-bg-success' : 'text-bg-secondary'}`}>{section.is_active ? 'Active' : 'Hidden'}</span>
                </div>
                <p className="small text-secondary">{section.subtitle || 'No subtitle'}</p>
                {section.image && <img alt="" className="img-fluid rounded mb-3" src={section.image.startsWith('http') ? section.image : `${(api.defaults.baseURL ?? '').replace(/\/api\/v1\/?$/, '')}/storage/${section.image.replace(/^\/+/, '')}`} />}
                <div className="small text-secondary">Order: {section.sort_order}</div>
                {canEdit && <button className="btn btn-sm btn-outline-primary mt-3" onClick={() => openEdit(section)} type="button">Edit section</button>}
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
              <button className="btn btn-primary" disabled={saving} form="section-form" type="submit">{saving ? 'Saving...' : 'Save section'}</button>
            </>
          )}
          onClose={() => setModal(null)}
          size="modal-lg"
          title={`Edit ${modal.section.section_key} section`}
        >
          <form id="section-form" onSubmit={submit}>
            <div className="row g-3">
              <div className="col-md-8"><label className="form-label">Title</label><input className="form-control" onChange={(event) => setForm({ ...form, title: event.target.value })} value={form.title} /></div>
              <div className="col-md-4"><label className="form-label">Sort order</label><input className="form-control" min="0" onChange={(event) => setForm({ ...form, sort_order: event.target.value })} type="number" value={form.sort_order} /></div>
              <div className="col-12"><label className="form-label">Subtitle</label><textarea className="form-control" onChange={(event) => setForm({ ...form, subtitle: event.target.value })} rows="2" value={form.subtitle} /></div>
              <div className="col-12"><label className="form-label">Content (JSON)</label><textarea className="form-control font-monospace" onChange={(event) => setForm({ ...form, contentText: event.target.value })} placeholder='{"key": "value"}' rows="6" value={form.contentText} /><div className="form-text">Optional structured content. Leave blank for none.</div></div>
              <div className="col-md-8"><ImageField label="Section image" onChange={(image) => setForm((current) => ({ ...current, image }))} value={form.image} /></div>
              <div className="col-md-4 d-flex align-items-end"><Toggle checked={form.is_active} label="Active" onChange={(is_active) => setForm((current) => ({ ...current, is_active }))} /></div>
              <div className="col-md-6"><label className="form-label">CTA label</label><input className="form-control" onChange={(event) => setForm({ ...form, cta_label: event.target.value })} value={form.cta_label} /></div>
              <div className="col-md-6"><label className="form-label">CTA URL</label><input className="form-control" onChange={(event) => setForm({ ...form, cta_url: event.target.value })} value={form.cta_url} /></div>
            </div>
          </form>
        </CmsModal>
      )}
    </div>
  )
}

export default CmsSections
