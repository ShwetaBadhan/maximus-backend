import { useEffect, useState } from 'react'
import Alert from '../../../components/admin/Alert'
import ConfirmDialog from '../../../components/admin/ConfirmDialog'
import DataTable from '../../../components/admin/DataTable'
import Pagination from '../../../components/Pagination'
import RichTextEditor from '../../../components/RichTextEditor'
import { useAuth } from '../../../context/AuthContext'
import api, { getErrorMessage } from '../../../lib/api'
import { formatDate } from '../../../lib/format'
import { CmsModal, ImageField } from './CmsShared'

const emptyForm = {
  title: '',
  slug: '',
  excerpt: '',
  body: '',
  featured_image: '',
  status: 'draft',
  meta_title: '',
  meta_description: '',
}

function CmsPosts() {
  const { hasPermission } = useAuth()
  const [posts, setPosts] = useState([])
  const [meta, setMeta] = useState(null)
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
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
    if (status) params.set('status', status)

    setLoading(true)
    setError('')
    api
      .get(`/admin/cms/posts?${params.toString()}`)
      .then((response) => {
        if (!active) return
        setPosts(response.data.data)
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
  }, [page, search, status, refreshToken])

  const openCreate = () => {
    setForm(emptyForm)
    setModal({ mode: 'create' })
  }

  const openEdit = (post) => {
    setForm({
      title: post.title ?? '',
      slug: post.slug ?? '',
      excerpt: post.excerpt ?? '',
      body: post.body ?? '',
      featured_image: post.featured_image ?? '',
      status: post.status ?? 'draft',
      meta_title: post.meta_title ?? '',
      meta_description: post.meta_description ?? '',
    })
    setModal({ mode: 'edit', id: post.id })
  }

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setError('')
    try {
      const response = modal.mode === 'edit'
        ? await api.put(`/admin/cms/posts/${modal.id}`, form)
        : await api.post('/admin/cms/posts', form)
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
      await api.delete(`/admin/cms/posts/${deleteTarget.id}`)
      setNotice('Post deleted.')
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
      key: 'title',
      label: 'Post',
      render: (post) => (
        <div className="d-flex gap-2 align-items-center">
          {post.featured_image_url ? <img alt="" className="rounded object-fit-cover" height="42" src={post.featured_image_url} width="56" /> : null}
          <div>
            <div className="fw-semibold">{post.title}</div>
            <div className="small text-secondary">by {post.author || 'Unknown'} · {formatDate(post.created_at)}</div>
          </div>
        </div>
      ),
    },
    { key: 'status', label: 'Status', render: (post) => <span className={`badge text-capitalize ${post.status === 'published' ? 'text-bg-success' : post.status === 'archived' ? 'text-bg-secondary' : 'text-bg-warning'}`}>{post.status}</span> },
    { key: 'published', label: 'Published', render: (post) => <span className="small text-secondary">{post.published_at ? formatDate(post.published_at) : 'Not published'}</span> },
    {
      key: 'actions',
      label: '',
      className: 'text-end',
      render: (post) => (
        <div className="d-flex justify-content-end gap-1">
          {canEdit && <button className="btn btn-sm btn-outline-secondary" onClick={() => openEdit(post)} type="button">Edit</button>}
          {canDelete && <button className="btn btn-sm btn-outline-danger" onClick={() => setDeleteTarget(post)} type="button">Delete</button>}
        </div>
      ),
    },
  ]

  return (
    <div>
      <div className="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
        <div className="d-flex flex-wrap gap-2">
          <input className="form-control" onChange={(event) => { setPage(1); setSearch(event.target.value) }} placeholder="Search posts" style={{ maxWidth: 260 }} value={search} />
          <select className="form-select" onChange={(event) => { setPage(1); setStatus(event.target.value) }} style={{ maxWidth: 180 }} value={status}>
            <option value="">All statuses</option>
            <option value="draft">Draft</option>
            <option value="published">Published</option>
            <option value="archived">Archived</option>
          </select>
        </div>
        {canCreate && <button className="btn btn-primary" onClick={openCreate} type="button">New post</button>}
      </div>

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <div className="admin-page-card">
        <DataTable columns={columns} emptyDescription="Publish articles and career advice for candidates." emptyTitle="No blog posts yet" loading={loading} rows={posts} />
        {meta && <div className="p-3 border-top"><div className="small text-secondary text-center mb-2">Showing {posts.length} of {meta.total} posts</div><Pagination meta={meta} onPageChange={setPage} /></div>}
      </div>

      {modal && (
        <CmsModal
          footer={(
            <>
              <button className="btn btn-outline-secondary" onClick={() => setModal(null)} type="button">Cancel</button>
              <button className="btn btn-primary" disabled={saving} form="post-form" type="submit">{saving ? 'Saving...' : 'Save post'}</button>
            </>
          )}
          onClose={() => setModal(null)}
          size="modal-xl"
          title={modal.mode === 'edit' ? 'Edit blog post' : 'New blog post'}
        >
          <form id="post-form" onSubmit={submit}>
            <div className="row g-3 mb-3">
              <div className="col-md-7"><label className="form-label">Title *</label><input className="form-control" onChange={(event) => setForm({ ...form, title: event.target.value })} required value={form.title} /></div>
              <div className="col-md-5"><label className="form-label">Slug</label><input className="form-control" onChange={(event) => setForm({ ...form, slug: event.target.value })} placeholder="Generated from title" value={form.slug} /></div>
              <div className="col-12"><label className="form-label">Excerpt</label><textarea className="form-control" maxLength="500" onChange={(event) => setForm({ ...form, excerpt: event.target.value })} rows="2" value={form.excerpt} /></div>
            </div>
            <div className="mb-3">
              <label className="form-label">Body *</label>
              <RichTextEditor initialValue={form.body} key={modal.id ?? 'new-post'} onChange={(body) => setForm((current) => ({ ...current, body }))} placeholder="Write the article..." />
            </div>
            <div className="row g-3">
              <div className="col-md-8"><ImageField label="Featured image" onChange={(featured_image) => setForm((current) => ({ ...current, featured_image }))} value={form.featured_image} /></div>
              <div className="col-md-4">
                <label className="form-label">Status</label>
                <select className="form-select" onChange={(event) => setForm({ ...form, status: event.target.value })} value={form.status}>
                  <option value="draft">Draft</option>
                  <option value="published">Published</option>
                  <option value="archived">Archived</option>
                </select>
              </div>
              <div className="col-md-6"><label className="form-label">Meta title</label><input className="form-control" onChange={(event) => setForm({ ...form, meta_title: event.target.value })} value={form.meta_title} /></div>
              <div className="col-md-6"><label className="form-label">Meta description</label><textarea className="form-control" onChange={(event) => setForm({ ...form, meta_description: event.target.value })} rows="2" value={form.meta_description} /></div>
            </div>
          </form>
        </CmsModal>
      )}

      <ConfirmDialog busy={busy} confirmLabel="Delete post" message="This blog post will be permanently deleted." onCancel={() => setDeleteTarget(null)} onConfirm={handleDelete} show={Boolean(deleteTarget)} title="Delete blog post?" />
    </div>
  )
}

export default CmsPosts
