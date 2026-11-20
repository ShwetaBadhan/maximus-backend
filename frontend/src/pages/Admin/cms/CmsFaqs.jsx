import { useEffect, useState } from 'react'
import Alert from '../../../components/admin/Alert'
import ConfirmDialog from '../../../components/admin/ConfirmDialog'
import EmptyState from '../../../components/admin/EmptyState'
import LoadingBlock from '../../../components/admin/LoadingBlock'
import { useAuth } from '../../../context/AuthContext'
import api, { getErrorMessage } from '../../../lib/api'
import { CmsModal, Toggle } from './CmsShared'

const emptyForm = { question: '', answer: '', group_name: 'general', sort_order: 0, is_active: true }

function CmsFaqs() {
  const { hasPermission } = useAuth()
  const [faqs, setFaqs] = useState([])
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
      .get(`/admin/cms/faqs${search ? `?search=${encodeURIComponent(search)}` : ''}`)
      .then((response) => {
        if (active) setFaqs(response.data.data ?? [])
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

  const openEdit = (faq) => {
    setForm({
      question: faq.question ?? '',
      answer: faq.answer ?? '',
      group_name: faq.group_name ?? 'general',
      sort_order: faq.sort_order ?? 0,
      is_active: Boolean(faq.is_active),
    })
    setModal({ mode: 'edit', id: faq.id })
  }

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setError('')
    try {
      const response = modal.mode === 'edit'
        ? await api.put(`/admin/cms/faqs/${modal.id}`, form)
        : await api.post('/admin/cms/faqs', form)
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
      await api.delete(`/admin/cms/faqs/${deleteTarget.id}`)
      setNotice('FAQ deleted.')
      setDeleteTarget(null)
      setRefreshToken((value) => value + 1)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const groups = faqs.reduce((result, faq) => {
    const key = faq.group_name || 'general'
    result[key] = [...(result[key] ?? []), faq]
    return result
  }, {})

  return (
    <div>
      <div className="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
        <input className="form-control" onChange={(event) => setSearch(event.target.value)} placeholder="Search questions" style={{ maxWidth: 300 }} value={search} />
        {canCreate && <button className="btn btn-primary" onClick={openCreate} type="button">New FAQ</button>}
      </div>

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      {loading ? <LoadingBlock label="Loading FAQs..." /> : faqs.length === 0 ? (
        <div className="admin-page-card"><EmptyState description="Answer common questions about the job portal." title="No FAQs yet" /></div>
      ) : (
        Object.entries(groups).map(([group, items]) => (
          <div className="mb-4" key={group}>
            <h2 className="h6 text-secondary text-uppercase mb-2">{group.replaceAll('_', ' ')}</h2>
            {items.map((faq) => (
              <div className="admin-page-card p-3 mb-2" key={faq.id}>
                <div className="d-flex justify-content-between align-items-start gap-3">
                  <div>
                    <div className="fw-semibold">{faq.question}</div>
                    <div className="small text-secondary mt-1" style={{ whiteSpace: 'pre-line' }}>{faq.answer}</div>
                  </div>
                  <div className="d-flex align-items-center gap-2 flex-shrink-0">
                    <span className={`badge ${faq.is_active ? 'text-bg-success' : 'text-bg-secondary'}`}>{faq.is_active ? 'Active' : 'Hidden'}</span>
                    {canEdit && <button className="btn btn-sm btn-outline-secondary" onClick={() => openEdit(faq)} type="button">Edit</button>}
                    {canDelete && <button className="btn btn-sm btn-outline-danger" onClick={() => setDeleteTarget(faq)} type="button">Delete</button>}
                  </div>
                </div>
              </div>
            ))}
          </div>
        ))
      )}

      {modal && (
        <CmsModal
          footer={(
            <>
              <button className="btn btn-outline-secondary" onClick={() => setModal(null)} type="button">Cancel</button>
              <button className="btn btn-primary" disabled={saving} form="faq-form" type="submit">{saving ? 'Saving...' : 'Save FAQ'}</button>
            </>
          )}
          onClose={() => setModal(null)}
          size="modal-lg"
          title={modal.mode === 'edit' ? 'Edit FAQ' : 'New FAQ'}
        >
          <form id="faq-form" onSubmit={submit}>
            <div className="mb-3"><label className="form-label">Question *</label><input className="form-control" onChange={(event) => setForm({ ...form, question: event.target.value })} required value={form.question} /></div>
            <div className="mb-3"><label className="form-label">Answer *</label><textarea className="form-control" onChange={(event) => setForm({ ...form, answer: event.target.value })} required rows="5" value={form.answer} /></div>
            <div className="row g-3 align-items-end">
              <div className="col-md-5"><label className="form-label">Group</label><input className="form-control" onChange={(event) => setForm({ ...form, group_name: event.target.value })} placeholder="general" value={form.group_name} /></div>
              <div className="col-md-3"><label className="form-label">Sort order</label><input className="form-control" min="0" onChange={(event) => setForm({ ...form, sort_order: event.target.value })} type="number" value={form.sort_order} /></div>
              <div className="col-md-4"><Toggle checked={form.is_active} label="Active" onChange={(is_active) => setForm({ ...form, is_active })} /></div>
            </div>
          </form>
        </CmsModal>
      )}

      <ConfirmDialog busy={busy} confirmLabel="Delete FAQ" message="This FAQ will be permanently deleted." onCancel={() => setDeleteTarget(null)} onConfirm={handleDelete} show={Boolean(deleteTarget)} title="Delete FAQ?" />
    </div>
  )
}

export default CmsFaqs
