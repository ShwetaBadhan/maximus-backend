import { useEffect, useMemo, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import api, { getErrorMessage } from '../../lib/api'

const COMMON_TOKENS = ['name', 'email', 'message', 'job_title', 'company_name', 'sender_name', 'portal_url', 'date', 'current_year']

const emptyTemplate = {
  template_key: '',
  label: '',
  subject: '',
  body: '',
  is_active: true,
}

function slugify(value) {
  return value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')
}

function FieldError({ errors, name }) {
  if (!errors[name]) return null
  return <div className="invalid-feedback d-block">{errors[name][0]}</div>
}

function AdminEmailTemplateForm() {
  const { id } = useParams()
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const [form, setForm] = useState(emptyTemplate)
  const [errors, setErrors] = useState({})
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)
  const [loading, setLoading] = useState(isEdit)

  useEffect(() => {
    if (!isEdit) return undefined

    let active = true
    api.get(`/admin/email-templates/${id}`)
      .then((response) => {
        if (!active) return
        const template = response.data.data
        setForm({
          template_key: template.key ?? '',
          label: template.label ?? '',
          subject: template.subject ?? '',
          body: template.body ?? '',
          is_active: Boolean(template.is_active),
        })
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
  }, [id, isEdit])

  const detectedVariables = useMemo(() => {
    const matches = `${form.subject} ${form.body}`.match(/\{[a-z_]+\}/g) ?? []
    return [...new Set(matches.map((token) => token.slice(1, -1)))]
  }, [form.body, form.subject])

  const update = (field, value) => setForm((current) => ({ ...current, [field]: value }))

  const handleSubmit = async (event) => {
    event.preventDefault()
    setErrors({})
    setError('')
    setSaving(true)

    const payload = {
      ...form,
      template_key: isEdit ? form.template_key : form.template_key || slugify(form.label),
    }

    try {
      const response = isEdit
        ? await api.put(`/admin/email-templates/${id}`, payload)
        : await api.post('/admin/email-templates', payload)

      navigate('/admin/email-templates', {
        state: { message: response.data.message ?? 'Email template saved.' },
      })
    } catch (requestError) {
      setErrors(requestError?.response?.data?.errors ?? {})
      setError(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return (
      <div className="d-flex justify-content-center py-5">
        <div className="spinner-border text-primary" role="status"><span className="visually-hidden">Loading...</span></div>
      </div>
    )
  }

  return (
    <form noValidate onSubmit={handleSubmit}>
      <div className="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
          <Link className="small text-decoration-none" to="/admin/email-templates">Back to email templates</Link>
          <h1 className="h3 fw-bold mb-1 mt-2">{isEdit ? 'Edit email template' : 'New email template'}</h1>
        </div>
        <div className="d-flex gap-2">
          <Link className="btn btn-outline-secondary" to="/admin/email-templates">Cancel</Link>
          <button className="btn btn-primary" disabled={saving} type="submit">
            {saving ? 'Saving...' : isEdit ? 'Save changes' : 'Create template'}
          </button>
        </div>
      </div>

      {error && <div className="alert alert-danger" role="alert">{error}</div>}

      <div className="admin-page-card p-4">
        <div className="row g-4">
          <div className="col-md-7">
            <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Template details</h2>
            <div className="row g-3">
              <div className="col-md-8">
                <label className="form-label fw-medium" htmlFor="label">Label *</label>
                <input className={`form-control ${errors.label ? 'is-invalid' : ''}`} id="label" onChange={(event) => update('label', event.target.value)} required value={form.label} />
                <FieldError errors={errors} name="label" />
              </div>
              <div className="col-md-4">
                <label className="form-label fw-medium" htmlFor="is_active">Status</label>
                <select className="form-select" id="is_active" onChange={(event) => update('is_active', event.target.value === 'true')} value={String(form.is_active)}>
                  <option value="true">Active</option>
                  <option value="false">Inactive</option>
                </select>
              </div>
              <div className="col-12">
                <label className="form-label fw-medium" htmlFor="template_key">Template key</label>
                <input className={`form-control ${errors.template_key ? 'is-invalid' : ''}`} disabled={isEdit} id="template_key" onChange={(event) => update('template_key', event.target.value)} placeholder="auto-generated-from-label" value={form.template_key} />
                <div className="form-text">Lowercase letters, numbers and hyphens. Generated from the label when left blank.</div>
                <FieldError errors={errors} name="template_key" />
              </div>
              <div className="col-12">
                <label className="form-label fw-medium" htmlFor="subject">Subject *</label>
                <input className={`form-control ${errors.subject ? 'is-invalid' : ''}`} id="subject" onChange={(event) => update('subject', event.target.value)} placeholder="A message from {company_name}" required value={form.subject} />
                <FieldError errors={errors} name="subject" />
              </div>
              <div className="col-12">
                <label className="form-label fw-medium" htmlFor="body">Body *</label>
                <textarea className={`form-control ${errors.body ? 'is-invalid' : ''}`} id="body" onChange={(event) => update('body', event.target.value)} rows="12" required value={form.body} />
                <div className="form-text">HTML is supported. Use placeholders such as {'{name}'} and {'{job_title}'}.</div>
                <FieldError errors={errors} name="body" />
              </div>
            </div>
          </div>

          <div className="col-md-5">
            <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Placeholders</h2>
            <div className="admin-page-card h-100">
              <p className="small text-secondary">
                Detected in this template: {detectedVariables.length ? detectedVariables.map((token) => `{${token}}`).join(', ') : 'none yet'}
              </p>
              <div className="d-flex flex-wrap gap-1 mb-3">
                {COMMON_TOKENS.map((token) => (
                  <button
                    className="btn btn-sm btn-outline-secondary"
                    key={token}
                    onClick={() => update('body', `${form.body}{${token}}`)}
                    type="button"
                  >
                    {`{${token}}`}
                  </button>
                ))}
              </div>
              <p className="small text-secondary mb-0">
                {'{message}'} is filled from the optional message box on the send page. All other placeholders are replaced with recipient and job details when available.
              </p>
            </div>
          </div>
        </div>
      </div>
    </form>
  )
}

export default AdminEmailTemplateForm
