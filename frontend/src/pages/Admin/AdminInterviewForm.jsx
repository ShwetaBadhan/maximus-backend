import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import LoadingBlock from '../../components/admin/LoadingBlock'
import PageHeader from '../../components/admin/PageHeader'
import SearchableSelect from '../../components/admin/SearchableSelect'
import api, { getErrorMessage } from '../../lib/api'

const statuses = ['scheduled', 'completed', 'cancelled', 'rescheduled', 'no_show']
const types = [
  { value: 'phone', label: 'Phone' },
  { value: 'video', label: 'Video' },
  { value: 'in_person', label: 'In person' },
  { value: 'technical', label: 'Technical' },
]

const initialForm = {
  application_id: '',
  interview_date: '',
  interview_time: '',
  duration_minutes: 45,
  type: 'video',
  status: 'scheduled',
  interviewer_name: '',
  interviewer_email: '',
  meeting_link: '',
  location: '',
  notes: '',
}

function AdminInterviewForm() {
  const { id } = useParams()
  const [searchParams] = useSearchParams()
  const navigate = useNavigate()
  const isEdit = Boolean(id)
  const [form, setForm] = useState({ ...initialForm, application_id: searchParams.get('application_id') ?? '' })
  const [applications, setApplications] = useState([])
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')

  useEffect(() => {
    const requests = [api.get('/admin/applications?per_page=100&sort=latest').then((response) => response.data.data ?? [])]

    if (isEdit) {
      requests.push(api.get(`/admin/interviews/${id}`).then((response) => response.data.data))
    }

    Promise.all(requests)
      .then(([applicationData, interview]) => {
        setApplications(applicationData)
        if (interview) {
          setForm({
            application_id: String(interview.application_id ?? ''),
            interview_date: interview.interview_date ?? '',
            interview_time: interview.interview_time?.slice(0, 5) ?? '',
            duration_minutes: interview.duration_minutes ?? 45,
            type: interview.type ?? 'video',
            status: interview.status ?? 'scheduled',
            interviewer_name: interview.interviewer_name ?? '',
            interviewer_email: interview.interviewer_email ?? '',
            meeting_link: interview.meeting_link ?? '',
            location: interview.location ?? '',
            notes: interview.notes ?? '',
          })
        }
      })
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [id, isEdit])

  const update = (key, value) => setForm((current) => ({ ...current, [key]: value }))

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setError('')

    const payload = { ...form, duration_minutes: Number(form.duration_minutes) }

    try {
      const response = isEdit
        ? await api.put(`/admin/interviews/${id}`, payload)
        : await api.post('/admin/interviews', payload)
      const interview = response.data.data
      navigate(interview.application_id ? `/admin/applications/${interview.application_id}` : '/admin/interviews', { state: { message: response.data.message } })
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  const selectedApplication = applications.find((application) => String(application.id) === String(form.application_id))

  if (loading) return <LoadingBlock label="Loading interview..." />

  return (
    <div>
      <PageHeader
        actions={<Link className="btn btn-outline-secondary" to={isEdit ? '/admin/interviews' : form.application_id ? `/admin/applications/${form.application_id}` : '/admin/interviews'}>Cancel</Link>}
        eyebrow="Interviews"
        subtitle={isEdit ? 'Update the interview schedule and outcome.' : 'Choose an application and set the interview details.'}
        title={isEdit ? 'Edit interview' : 'Schedule interview'}
      />

      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <form className="admin-page-card p-4" onSubmit={submit}>
        <div className="row g-3">
          <div className="col-md-6">
            <label className="form-label">Application *</label>
            <SearchableSelect
              disabled={isEdit}
              onChange={(event) => update('application_id', event.target.value)}
              options={applications.map((application) => ({ value: application.id, label: `${application.candidate?.name} — ${application.job?.title}` }))}
              placeholder="Select an application"
              required
              value={form.application_id}
            />
            {selectedApplication && (
              <div className="form-text">
                {selectedApplication.candidate?.email} · Current status: {selectedApplication.status?.replaceAll('_', ' ')}
              </div>
            )}
          </div>
          <div className="col-md-3">
            <label className="form-label">Date *</label>
            <input className="form-control" onChange={(event) => update('interview_date', event.target.value)} required type="date" value={form.interview_date} />
          </div>
          <div className="col-md-3">
            <label className="form-label">Time *</label>
            <input className="form-control" onChange={(event) => update('interview_time', event.target.value)} required type="time" value={form.interview_time} />
          </div>
          <div className="col-md-4">
            <label className="form-label">Interview type</label>
            <select className="form-select" onChange={(event) => update('type', event.target.value)} value={form.type}>
              {types.map((type) => <option key={type.value} value={type.value}>{type.label}</option>)}
            </select>
          </div>
          <div className="col-md-3">
            <label className="form-label">Duration (minutes)</label>
            <input className="form-control" max="600" min="5" onChange={(event) => update('duration_minutes', event.target.value)} type="number" value={form.duration_minutes} />
          </div>
          <div className="col-md-5">
            <label className="form-label">Status</label>
            <select className="form-select" onChange={(event) => update('status', event.target.value)} value={form.status}>
              {statuses.map((status) => <option className="text-capitalize" key={status} value={status}>{status.replaceAll('_', ' ')}</option>)}
            </select>
          </div>
          <div className="col-md-6">
            <label className="form-label">Interviewer name</label>
            <input className="form-control" onChange={(event) => update('interviewer_name', event.target.value)} value={form.interviewer_name} />
          </div>
          <div className="col-md-6">
            <label className="form-label">Interviewer email</label>
            <input className="form-control" onChange={(event) => update('interviewer_email', event.target.value)} type="email" value={form.interviewer_email} />
          </div>
          <div className="col-md-6">
            <label className="form-label">Meeting link</label>
            <input className="form-control" onChange={(event) => update('meeting_link', event.target.value)} placeholder="https://..." type="url" value={form.meeting_link} />
          </div>
          <div className="col-12">
            <label className="form-label">Location</label>
            <input className="form-control" onChange={(event) => update('location', event.target.value)} placeholder="Office address or room" value={form.location} />
          </div>
          <div className="col-12">
            <label className="form-label">Internal notes</label>
            <textarea className="form-control" onChange={(event) => update('notes', event.target.value)} rows="4" value={form.notes} />
          </div>
        </div>
        <div className="d-flex justify-content-end gap-2 mt-4">
          <Link className="btn btn-outline-secondary" to="/admin/interviews">Cancel</Link>
          <button className="btn btn-primary" disabled={saving} type="submit">{saving ? 'Saving...' : isEdit ? 'Save interview' : 'Schedule interview'}</button>
        </div>
      </form>
    </div>
  )
}

export default AdminInterviewForm
