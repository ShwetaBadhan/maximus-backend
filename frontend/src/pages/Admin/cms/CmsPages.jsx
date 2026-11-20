import { useEffect, useState } from 'react'
import Alert from '../../../components/admin/Alert'
import ConfirmDialog from '../../../components/admin/ConfirmDialog'
import DataTable from '../../../components/admin/DataTable'
import Pagination from '../../../components/Pagination'
import RichTextEditor from '../../../components/RichTextEditor'
import { useAuth } from '../../../context/AuthContext'
import api, { getErrorMessage } from '../../../lib/api'
import { formatDateTime } from '../../../lib/format'
import { CmsModal, ImageField, Toggle } from './CmsShared'

const emptyForm = { title: '', slug: '', content: '', meta_title: '', meta_description: '', og_image: '', is_published: true }

function CmsPages() {
  const { hasPermission } = useAuth()
  const [pages, setPages] = useState([])
  const [meta, setMeta] = useState(null)
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [published, setPublished] = useState('')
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
    const params = new URLSearchParams({ page: String(page) })
    if (search) params.set('search', search)
    if (published !== '') params.set('is_published', published)

    setLoading(true)
    setError('')
    api
      .get(`/admin/cms/pages?${params.toString()}`)
      .then((response) => {
        if (!active) return
        setPages(response.data.data)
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
  }, [page, search, published, refreshToken])

  const openCreate = () => {
    setForm(emptyForm)
    setModal({ mode: 'create' })
  }

  const openEdit = (item) => {
    setForm({
      title: item.title ?? '',
      slug: item.slug ?? '',
      content: item.content ?? '',
      meta_title: item.meta_title ?? '',
      meta_description: item.meta_description ?? '',
      og_image: item.og_image ?? '',
      is_published: Boolean(item.is_published),
    })
    setModal({ mode: 'edit', id: item.id })
  }

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setError('')
    try {
      const response = modal.mode === 'edit'
        ? await api.put(`/admin/cms/pages/${modal.id}`, form)
        : await api.post('/admin/cms/pages', form)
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
      await api.delete(`/admin/cms/pages/${deleteTarget.id}`)
      setNotice('Page deleted.')
      setDeleteTarget(null)
      setRefreshToken((value) => value + 1)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const columns = [
    { key: 'title', label: 'Page', render: (item) => <div><div className="fw-semibold">{item.title}</div><code className="small">/{item.slug}</code></div> },
    { key: 'status', label: 'Status', render: (item) => <span className={`badge ${item.is_published ? 'text-bg-success' : 'text-bg-secondary'}`}>{item.is_published ? 'Published' : 'Draft'}</span> },
    { key: 'updated', label: 'Updated', render: (item) => <span className="small text-secondary">{formatDateTime(item.updated_at)}</span> },
    {
      key: 'actions',
      label: '',
      className: 'text-end',
      render: (item) => (
        <div className="d-flex justify-content-end gap-1">
          {canEdit && <button className="btn btn-sm btn-outline-secondary" onClick={() => openEdit(item)} type="button">Edit</button>}
          {canDelete && <button className="btn btn-sm btn-outline-danger" onClick={() => setDeleteTarget(item)} type="button">Delete</button>}
        </div>
      ),
    },
  ]

  return (
    <div>
      <div className="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
        <div className="d-flex flex-wrap gap-2">
          <input className="form-control" onChange={(event) => { setPage(1); setSearch(event.target.value) }} placeholder="Search pages" style={{ maxWidth: 260 }} value={search} />
          <select className="form-select" onChange={(event) => { setPage(1); setPublished(event.target.value) }} style={{ maxWidth: 180 }} value={published}>
            <option value="">All statuses</option>
            <option value="1">Published</option>
            <option value="0">Draft</option>
          </select>
        </div>
        {canCreate && <button className="btn btn-primary" onClick={openCreate} type="button">New page</button>}
      </div>

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <div className="admin-page-card">
        <DataTable columns={columns} emptyDescription="Create pages such as About, Privacy Policy or Terms." emptyTitle="No pages yet" loading={loading} rows={pages} />
        {meta && <div className="p-3 border-top"><div className="small text-secondary text-center mb-2">Showing {pages.length} of {meta.total} pages</div><Pagination meta={meta} onPageChange={setPage} /></div>}
      </div>

      {modal && (
        <CmsModal
          footer={(
            <>
              <button className="btn btn-outline-secondary" onClick={() => setModal(null)} type="button">Cancel</button>
              <button className="btn btn-primary" disabled={saving} form="page-form" type="submit">{saving ? 'Saving...' : 'Save page'}</button>
            </>
          )}
          onClose={() => setModal(null)}
          size="modal-xl"
          title={modal.mode === 'edit' ? 'Edit page' : 'New page'}
        >
          <form id="page-form" onSubmit={submit}>
            <div className="row g-3 mb-3">
              <div className="col-md-7"><label className="form-label">Title *</label><input className="form-control" onChange={(event) => setForm({ ...form, title: event.target.value })} required value={form.title} /></div>
              <div className="col-md-5"><label className="form-label">Slug</label><input className="form-control" onChange={(event) => setForm({ ...form, slug: event.target.value })} placeholder="Generated from title" value={form.slug} /></div>
            </div>
            <div className="mb-3">
              <label className="form-label">Content *</label>
              <RichTextEditor initialValue={form.content} key={modal.id ?? 'new-page'} onChange={(content) => setForm((current) => ({ ...current, content }))} placeholder="Write the page content..." />
            </div>
            <div className="row g-3">
              <div className="col-md-6"><label className="form-label">Meta title</label><input className="form-control" onChange={(event) => setForm({ ...form, meta_title: event.target.value })} value={form.meta_title} /></div>
              <div className="col-md-6"><label className="form-label">Meta description</label><textarea className="form-control" onChange={(event) => setForm({ ...form, meta_description: event.target.value })} rows="2" value={form.meta_description} /></div>
              <div className="col-md-8"><ImageField label="Social sharing image" onChange={(og_image) => setForm((current) => ({ ...current, og_image }))} value={form.og_image} /></div>
              <div className="col-md-4 d-flex align-items-end"><Toggle checked={form.is_published} label="Published" onChange={(is_published) => setForm((current) => ({ ...current, is_published }))} /></div>
            </div>
          </form>
        </CmsModal>
      )}

      <ConfirmDialog busy={busy} confirmLabel="Delete page" message="This page will be permanently removed from the website." onCancel={() => setDeleteTarget(null)} onConfirm={handleDelete} show={Boolean(deleteTarget)} title="Delete page?" />
    </div>
  )
}

export default CmsPages
