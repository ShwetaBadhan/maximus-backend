import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import LoadingBlock from '../../components/admin/LoadingBlock'
import PageHeader from '../../components/admin/PageHeader'
import SearchableSelect from '../../components/admin/SearchableSelect'
import api, { getErrorMessage } from '../../lib/api'

const statuses = ['applied', 'under_review', 'shortlisted', 'interview', 'selected', 'rejected', 'withdrawn']

function AdminApplicationForm() {
  const navigate = useNavigate()
  const [form, setForm] = useState({ candidate_id: '', job_id: '', status: 'applied', cover_letter: '', additional_information: '' })
  const [candidates, setCandidates] = useState([])
  const [jobs, setJobs] = useState([])
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')

  useEffect(() => {
    Promise.all([
      api.get('/admin/candidates?per_page=100&sort=name').then((response) => response.data.data ?? []),
      api.get('/admin/jobs?per_page=100&sort=latest').then((response) => response.data.data ?? []),
    ])
      .then(([candidateData, jobData]) => {
        setCandidates(candidateData)
        setJobs(jobData)
      })
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }, [])

  const submit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setError('')

    try {
      const response = await api.post('/admin/applications', form)
      navigate(`/admin/applications/${response.data.data.id}`, { state: { message: response.data.message } })
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  if (loading) return <LoadingBlock label="Loading candidates and jobs..." />

  return (
    <div>
      <PageHeader
        actions={<Link className="btn btn-outline-secondary" to="/admin/applications">Cancel</Link>}
        eyebrow="Applications"
        subtitle="Add an application on behalf of a candidate. The candidate must have a CV on file."
        title="New application"
      />

      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <form className="admin-page-card p-4" onSubmit={submit}>
        <div className="row g-3">
          <div className="col-md-6">
            <label className="form-label">Candidate *</label>
            <SearchableSelect
              onChange={(event) => setForm({ ...form, candidate_id: event.target.value })}
              options={candidates.map((candidate) => ({ value: candidate.id, label: `${candidate.name} — ${candidate.email}` }))}
              placeholder="Select a candidate"
              required
              value={form.candidate_id}
            />
          </div>
          <div className="col-md-6">
            <label className="form-label">Job *</label>
            <SearchableSelect
              onChange={(event) => setForm({ ...form, job_id: event.target.value })}
              options={jobs.map((job) => ({ value: job.id, label: `${job.title} — ${job.location || 'No location'}` }))}
              placeholder="Select a job"
              required
              value={form.job_id}
            />
          </div>
          <div className="col-md-4">
            <label className="form-label">Initial status</label>
            <select className="form-select" onChange={(event) => setForm({ ...form, status: event.target.value })} value={form.status}>
              {statuses.map((status) => <option className="text-capitalize" key={status} value={status}>{status.replaceAll('_', ' ')}</option>)}
            </select>
          </div>
          <div className="col-12">
            <label className="form-label">Cover letter</label>
            <textarea className="form-control" onChange={(event) => setForm({ ...form, cover_letter: event.target.value })} rows="6" value={form.cover_letter} />
          </div>
          <div className="col-12">
            <label className="form-label">Additional information</label>
            <textarea className="form-control" onChange={(event) => setForm({ ...form, additional_information: event.target.value })} rows="3" value={form.additional_information} />
          </div>
        </div>
        <div className="d-flex justify-content-end gap-2 mt-4">
          <Link className="btn btn-outline-secondary" to="/admin/applications">Cancel</Link>
          <button className="btn btn-primary" disabled={saving} type="submit">{saving ? 'Creating...' : 'Create application'}</button>
        </div>
      </form>
    </div>
  )
}

export default AdminApplicationForm
