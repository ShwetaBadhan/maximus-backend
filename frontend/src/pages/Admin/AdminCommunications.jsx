import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import LoadingBlock from '../../components/admin/LoadingBlock'
import PageHeader from '../../components/admin/PageHeader'
import SearchableSelect from '../../components/admin/SearchableSelect'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'

const audiences = [
  { value: 'manual', label: 'Specific email address' },
  { value: 'candidate', label: 'One candidate' },
  { value: 'candidates', label: 'Selected candidates' },
  { value: 'all_candidates', label: 'All active candidates' },
]

const TEMPLATE_FIELDS = {
  job_title: { label: 'Job title', placeholder: 'Senior Laravel Engineer' },
  job_reference: { label: 'Job reference', placeholder: 'JOB-2026-001' },
  interview_date: { label: 'Interview date', placeholder: '25 November 2026' },
  interview_time: { label: 'Interview time', placeholder: '10:00 AM' },
  interview_location: { label: 'Interview location', placeholder: 'Head Office / Google Meet' },
  interview_type: { label: 'Interview format', placeholder: 'Video call' },
  interviewer: { label: 'Interviewer', placeholder: 'Hiring Manager' },
  notes: { label: 'Notes', placeholder: 'Optional notes', textarea: true },
}

function AdminCommunications() {
  const { hasPermission } = useAuth()
  const [templates, setTemplates] = useState([])
  const [candidates, setCandidates] = useState([])
  const [categories, setCategories] = useState([])
  const [loading, setLoading] = useState(true)
  const [sending, setSending] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [result, setResult] = useState(null)
  const [form, setForm] = useState({
    audience: 'manual',
    email: '',
    name: '',
    candidate_id: '',
    candidate_ids: [],
    job_category_id: '',
    location: '',
    template_key: '',
    subject: '',
    body: '',
    message: '',
    job_title: '',
    job_reference: '',
    interview_date: '',
    interview_time: '',
    interview_location: '',
    interview_type: '',
    interviewer: '',
    notes: '',
  })

  useEffect(() => {
    Promise.all([
      api.get('/admin/email-templates/options').then(async (response) => {
        const managed = response.data.data ?? []

        if (managed.length > 0) return managed

        const fallback = await api.get('/admin/communications/templates')

        return fallback.data.data ?? []
      }),
      api.get('/admin/candidates?per_page=100&sort=name').then((response) => response.data.data ?? []).catch(() => []),
      api.get('/job-categories').then((response) => response.data.data ?? []).catch(() => []),
    ])
      .then(([templateData, candidateData, categoryData]) => {
        setTemplates(templateData)
        setCandidates(candidateData)
        setCategories(categoryData)

        if (templateData.length > 0) {
          setForm((current) => current.template_key ? current : {
            ...current,
            template_key: templateData[0].key,
            subject: templateData[0].subject ?? '',
            body: templateData[0].body ?? '',
          })
        }
      })
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [])

  const selectedTemplate = templates.find((template) => template.key === form.template_key)
  const templateFields = selectedTemplate
    ? (selectedTemplate.variables ?? []).filter((variable) => TEMPLATE_FIELDS[variable])
    : []

  const update = (key, value) => setForm((current) => ({ ...current, [key]: value }))

  const selectTemplate = (key) => {
    const template = templates.find((item) => item.key === key)

    setForm((current) => ({
      ...current,
      template_key: key,
      subject: template?.subject ?? '',
      body: template?.body ?? '',
      message: '',
    }))
  }

  const toggleCandidate = (id) => {
    setForm((current) => ({
      ...current,
      candidate_ids: current.candidate_ids.includes(id)
        ? current.candidate_ids.filter((candidateId) => candidateId !== id)
        : [...current.candidate_ids, id],
    }))
  }

  const submit = async (event) => {
    event.preventDefault()
    setSending(true)
    setError('')
    setNotice('')
    setResult(null)

    const payload = { ...form }
    if (payload.audience === 'manual') {
      delete payload.candidate_id
      delete payload.candidate_ids
      delete payload.job_category_id
      delete payload.location
    } else if (payload.audience === 'candidate') {
      delete payload.email
      delete payload.name
      delete payload.candidate_ids
      delete payload.job_category_id
      delete payload.location
    } else if (payload.audience === 'candidates') {
      delete payload.email
      delete payload.name
      delete payload.candidate_id
      delete payload.job_category_id
      delete payload.location
    } else {
      delete payload.email
      delete payload.name
      delete payload.candidate_id
      delete payload.candidate_ids
    }

    try {
      const response = await api.post('/admin/communications/send', payload)
      setResult(response.data.data)
      setNotice(response.data.message)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSending(false)
    }
  }

  if (loading) return <LoadingBlock label="Loading communications..." />

  return (
    <div>
      <PageHeader
        actions={(
          <div className="d-flex gap-2">
            {(hasPermission('email_templates.view') || hasPermission('email_templates.manage')) && (
              <Link className="btn btn-outline-secondary" to="/admin/email-templates">Manage templates</Link>
            )}
            <Link className="btn btn-outline-secondary" to="/admin/email-logs">Email logs</Link>
          </div>
        )}
        eyebrow="Communications"
        subtitle="Send templated or custom emails to candidates individually or in bulk."
        title="Send communication"
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      {result && (
        <div className="alert alert-info">
          <strong>Processed:</strong> {result.sent} sent, {result.skipped} skipped, {result.failed} failed.
        </div>
      )}

      <form className="admin-page-card p-4" onSubmit={submit}>
        <div className="row g-3">
          <div className="col-md-6">
            <label className="form-label">Audience *</label>
            <select className="form-select" onChange={(event) => update('audience', event.target.value)} value={form.audience}>
              {audiences.map((audience) => <option key={audience.value} value={audience.value}>{audience.label}</option>)}
            </select>
          </div>
          <div className="col-md-6">
            <label className="form-label">Template *</label>
            <SearchableSelect
              onChange={(event) => selectTemplate(event.target.value)}
              options={templates.map((template) => ({ value: template.key, label: template.label }))}
              placeholder="Select template"
              required
              value={form.template_key}
            />
            {selectedTemplate && <div className="form-text">Variables: {(selectedTemplate.variables ?? []).join(', ') || 'none'}</div>}
          </div>

          {form.audience === 'manual' && (
            <>
              <div className="col-md-6"><label className="form-label">Email address *</label><input className="form-control" onChange={(event) => update('email', event.target.value)} required type="email" value={form.email} /></div>
              <div className="col-md-6"><label className="form-label">Name</label><input className="form-control" onChange={(event) => update('name', event.target.value)} value={form.name} /></div>
            </>
          )}

          {form.audience === 'candidate' && (
            <div className="col-md-6">
              <label className="form-label">Candidate *</label>
              <SearchableSelect
                onChange={(event) => update('candidate_id', event.target.value)}
                options={candidates.map((candidate) => ({ value: candidate.id, label: `${candidate.name} — ${candidate.email}` }))}
                placeholder="Select candidate"
                required
                value={form.candidate_id}
              />
            </div>
          )}

          {form.audience === 'candidates' && (
            <div className="col-12">
              <label className="form-label">Candidates * <span className="text-secondary small">({form.candidate_ids.length} selected)</span></label>
              <div className="border rounded p-3" style={{ maxHeight: 260, overflowY: 'auto' }}>
                <div className="row g-2">
                  {candidates.map((candidate) => (
                    <div className="col-md-6" key={candidate.id}>
                      <div className="form-check">
                        <input checked={form.candidate_ids.includes(candidate.id)} className="form-check-input" id={`candidate-${candidate.id}`} onChange={() => toggleCandidate(candidate.id)} type="checkbox" />
                        <label className="form-check-label small" htmlFor={`candidate-${candidate.id}`}>{candidate.name}<span className="d-block text-secondary">{candidate.email}</span></label>
                      </div>
                    </div>
                  ))}
                </div>
              </div>
            </div>
          )}

          {form.audience === 'all_candidates' && (
            <>
              <div className="col-md-6">
                <label className="form-label">Filter by category</label>
                <SearchableSelect
                  onChange={(event) => update('job_category_id', event.target.value)}
                  options={categories.map((category) => ({ value: category.id, label: category.name }))}
                  placeholder="All categories"
                  value={form.job_category_id}
                />
              </div>
              <div className="col-md-6"><label className="form-label">Filter by location</label><input className="form-control" onChange={(event) => update('location', event.target.value)} placeholder="e.g. Dubai" value={form.location} /></div>
            </>
          )}

          {templateFields.length > 0 && (
            <>
              <div className="col-12"><hr className="my-2" /></div>
              <div className="col-12">
                <h2 className="h6 fw-semibold mb-1">Template details</h2>
                <p className="small text-secondary mb-0">Fill these values so the selected template is personalised before sending.</p>
              </div>
              {templateFields.map((key) => {
                const field = TEMPLATE_FIELDS[key]

                return (
                  <div className={field.textarea ? 'col-12' : 'col-md-6'} key={key}>
                    <label className="form-label" htmlFor={`template-${key}`}>{field.label}</label>
                    {field.textarea ? (
                      <textarea className="form-control" id={`template-${key}`} onChange={(event) => update(key, event.target.value)} placeholder={field.placeholder} rows="2" value={form[key] ?? ''} />
                    ) : (
                      <input className="form-control" id={`template-${key}`} onChange={(event) => update(key, event.target.value)} placeholder={field.placeholder} value={form[key] ?? ''} />
                    )}
                  </div>
                )
              })}
            </>
          )}

          <div className="col-12"><hr className="my-2" /></div>
          <div className="col-12">
            <label className="form-label">Email subject</label>
            <input className="form-control" onChange={(event) => update('subject', event.target.value)} placeholder="Optional subject override" value={form.subject} />
            <div className="form-text">Placeholders such as {'{name}'} and {'{job_title}'} are replaced per recipient.</div>
          </div>
          <div className="col-12">
            <label className="form-label">Email body</label>
            <textarea className="form-control" onChange={(event) => update('body', event.target.value)} rows="7" value={form.body} />
            <div className="form-text">Prefilled from the selected template. Edit it for this send if needed.</div>
          </div>
          {selectedTemplate?.body?.includes('{message}') && (
            <div className="col-12">
              <label className="form-label">Message text <span className="text-secondary small">for {'{message}'}</span></label>
              <textarea className="form-control" onChange={(event) => update('message', event.target.value)} rows="3" value={form.message} />
            </div>
          )}
        </div>

        <div className="d-flex justify-content-end mt-4">
          <button className="btn btn-primary" disabled={sending} type="submit">{sending ? 'Sending...' : 'Send communication'}</button>
        </div>
      </form>
    </div>
  )
}

export default AdminCommunications
