import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate, useParams } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import ConfirmDialog from '../../components/admin/ConfirmDialog'
import EmptyState from '../../components/admin/EmptyState'
import LoadingBlock from '../../components/admin/LoadingBlock'
import PageHeader from '../../components/admin/PageHeader'
import StatusBadge from '../../components/admin/StatusBadge'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'
import { formatDate, formatDateTime } from '../../lib/format'

function AdminApplicationDetail() {
  const { id } = useParams()
  const location = useLocation()
  const navigate = useNavigate()
  const { hasPermission } = useAuth()
  const [application, setApplication] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState(location.state?.message ?? '')
  const [status, setStatus] = useState('')
  const [statusNote, setStatusNote] = useState('')
  const [note, setNote] = useState('')
  const [details, setDetails] = useState({ cover_letter: '', additional_information: '' })
  const [busy, setBusy] = useState(false)
  const [deleteOpen, setDeleteOpen] = useState(false)

  const canEdit = hasPermission('applications.edit')
  const canDelete = hasPermission('applications.delete')
  const canShortlist = hasPermission(['applications.shortlist', 'applications.manage'])
  const canReject = hasPermission(['applications.reject', 'applications.manage'])
  const canDownload = hasPermission(['applications.view', 'candidates.download_cv'])

  const load = () => {
    setLoading(true)
    setError('')
    api
      .get(`/admin/applications/${id}`)
      .then((response) => {
        setApplication(response.data.data)
        setDetails({
          cover_letter: response.data.data.cover_letter ?? '',
          additional_information: response.data.data.additional_information ?? '',
        })
      })
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }

  useEffect(() => {
    load()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id])

  const permissionForStatus = (value) => {
    if (['shortlisted', 'interview', 'selected'].includes(value)) return canShortlist
    if (value === 'rejected') return canReject
    return true
  }

  const updateStatus = async (event) => {
    event.preventDefault()
    if (!status) return
    setBusy(true)
    setError('')
    try {
      const response = await api.post(`/admin/applications/${id}/status`, { status, note: statusNote || null })
      setApplication(response.data.data)
      setNotice(response.data.message)
      setStatus('')
      setStatusNote('')
      load()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const addNote = async (event) => {
    event.preventDefault()
    if (!note.trim()) return
    setBusy(true)
    setError('')
    try {
      const response = await api.post(`/admin/applications/${id}/notes`, { note })
      setApplication(response.data.data)
      setNote('')
      setNotice(response.data.message)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const saveDetails = async (event) => {
    event.preventDefault()
    setBusy(true)
    setError('')
    try {
      const response = await api.put(`/admin/applications/${id}`, details)
      setApplication(response.data.data)
      setNotice(response.data.message)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const downloadCv = async () => {
    setError('')
    try {
      const response = await api.get(`/admin/applications/${id}/cv`, { responseType: 'blob' })
      const url = URL.createObjectURL(response.data)
      const link = document.createElement('a')
      link.href = url
      link.download = application.cv_original_name || 'application-cv.pdf'
      document.body.appendChild(link)
      link.click()
      link.remove()
      URL.revokeObjectURL(url)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    }
  }

  const deleteApplication = async () => {
    setBusy(true)
    try {
      await api.delete(`/admin/applications/${id}`)
      navigate('/admin/applications', { state: { message: 'Application deleted.' } })
    } catch (requestError) {
      setError(getErrorMessage(requestError))
      setDeleteOpen(false)
    } finally {
      setBusy(false)
    }
  }

  if (loading) return <LoadingBlock label="Loading application..." />

  if (!application) {
    return (
      <div>
        <Alert variant="danger">{error || 'Application not found.'}</Alert>
        <Link className="btn btn-outline-secondary" to="/admin/applications">Back to applications</Link>
      </div>
    )
  }

  const candidate = application.candidate
  const transitions = (application.allowed_transitions ?? []).filter((item) => permissionForStatus(item.value))

  return (
    <div>
      <PageHeader
        actions={
          <>
            <Link className="btn btn-outline-secondary" to="/admin/applications">Back</Link>
            {hasPermission('interviews.create') && (
              <Link className="btn btn-outline-primary" to={`/admin/interviews/create?application_id=${application.id}`}>Schedule interview</Link>
            )}
            {canDelete && <button className="btn btn-outline-danger" onClick={() => setDeleteOpen(true)} type="button">Delete</button>}
          </>
        }
        eyebrow={application.job?.title ?? 'Application'}
        subtitle={`Applied ${formatDate(application.created_at)} · ${application.job?.location || 'No location'}`}
        title={candidate?.name ?? 'Application'}
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <div className="row g-4">
        <div className="col-xl-8">
          <section className="admin-page-card p-4 mb-4">
            <div className="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
              <div>
                <h2 className="h6 fw-bold mb-1">Candidate</h2>
                <div className="text-secondary small">{candidate?.headline || 'No headline'}</div>
              </div>
              <StatusBadge status={application.status} />
            </div>
            <div className="row g-3">
              <div className="col-md-4"><div className="small text-secondary">Email</div><div>{candidate?.email || '—'}</div></div>
              <div className="col-md-4"><div className="small text-secondary">Phone</div><div>{candidate?.phone || '—'}</div></div>
              <div className="col-md-4"><div className="small text-secondary">Location</div><div>{candidate?.location || '—'}</div></div>
              <div className="col-md-4"><div className="small text-secondary">Category</div><div>{candidate?.professional_category || '—'}</div></div>
              <div className="col-md-4"><div className="small text-secondary">Profile completion</div><div>{candidate?.profile_completion ?? 0}%</div></div>
              <div className="col-md-4"><div className="small text-secondary">Candidate record</div><Link to={`/admin/candidates/${application.candidate_id}`}>View full profile</Link></div>
            </div>
            {(candidate?.skills ?? []).length > 0 && (
              <div className="d-flex flex-wrap gap-2 mt-3">
                {candidate.skills.map((skill) => <span className="badge text-bg-light border" key={skill.id}>{skill.name}</span>)}
              </div>
            )}
          </section>

          {canEdit ? (
            <section className="admin-page-card p-4 mb-4">
              <h2 className="h6 fw-bold mb-3">Application details</h2>
              <form onSubmit={saveDetails}>
                <div className="mb-3">
                  <label className="form-label">Cover letter</label>
                  <textarea className="form-control" onChange={(event) => setDetails({ ...details, cover_letter: event.target.value })} rows="7" value={details.cover_letter} />
                </div>
                <div className="mb-3">
                  <label className="form-label">Additional information</label>
                  <textarea className="form-control" onChange={(event) => setDetails({ ...details, additional_information: event.target.value })} rows="3" value={details.additional_information} />
                </div>
                <button className="btn btn-sm btn-primary" disabled={busy} type="submit">{busy ? 'Saving...' : 'Save details'}</button>
              </form>
            </section>
          ) : (
            <section className="admin-page-card p-4 mb-4">
              <h2 className="h6 fw-bold mb-3">Cover letter</h2>
              <p className="mb-4" style={{ whiteSpace: 'pre-line' }}>{application.cover_letter || 'No cover letter submitted.'}</p>
              {application.additional_information && (
                <>
                  <h3 className="h6 fw-bold">Additional information</h3>
                  <p className="mb-0" style={{ whiteSpace: 'pre-line' }}>{application.additional_information}</p>
                </>
              )}
            </section>
          )}

          <section className="admin-page-card p-4 mb-4">
            <h2 className="h6 fw-bold mb-3">Interviews</h2>
            {(application.interviews ?? []).length === 0 && <p className="text-secondary small mb-0">No interviews scheduled.</p>}
            {application.interviews?.map((interview) => (
              <div className="d-flex flex-column flex-sm-row justify-content-between gap-2 border-bottom py-3" key={interview.id}>
                <div>
                  <div className="fw-medium">{formatDate(interview.interview_date)} at {interview.interview_time}</div>
                  <div className="small text-secondary text-capitalize">
                    {interview.type_label} · {interview.duration_minutes} minutes · {interview.interviewer_name || 'Interviewer not set'}
                  </div>
                </div>
                <div className="d-flex align-items-start gap-2">
                  <StatusBadge status={interview.status} />
                  <Link className="btn btn-sm btn-outline-secondary" to={`/admin/interviews/${interview.id}/edit`}>Edit</Link>
                </div>
              </div>
            ))}
          </section>

          <section className="admin-page-card p-4">
            <h2 className="h6 fw-bold mb-3">Status history</h2>
            {(application.histories ?? []).length === 0 && <p className="text-secondary small mb-0">No status changes recorded.</p>}
            {application.histories?.map((history) => (
              <div className="admin-timeline-item" key={history.id}>
                <div className="fw-medium text-capitalize">
                  {(history.from_status || 'new').replaceAll('_', ' ')} → {(history.to_status || '').replaceAll('_', ' ')}
                </div>
                <div className="small text-secondary">{history.changed_by || 'System'} · {formatDateTime(history.created_at)}</div>
                {history.note && <p className="small mb-0 mt-1">{history.note}</p>}
              </div>
            ))}
          </section>
        </div>

        <div className="col-xl-4">
          <section className="admin-page-card p-4 mb-4">
            <h2 className="h6 fw-bold mb-3">Move application</h2>
            {transitions.length === 0 ? (
              <p className="text-secondary small mb-0">No further status changes are available for this application.</p>
            ) : (
              <form onSubmit={updateStatus}>
                <label className="form-label">New status</label>
                <select className="form-select mb-2" onChange={(event) => setStatus(event.target.value)} value={status}>
                  <option value="">Select status</option>
                  {transitions.map((transition) => <option className="text-capitalize" key={transition.value} value={transition.value}>{transition.label}</option>)}
                </select>
                <label className="form-label">Note (optional)</label>
                <textarea className="form-control mb-2" onChange={(event) => setStatusNote(event.target.value)} rows="2" value={statusNote} />
                <button className="btn btn-primary w-100" disabled={!status || busy} type="submit">{busy ? 'Updating...' : 'Update status'}</button>
              </form>
            )}
          </section>

          <section className="admin-page-card p-4 mb-4">
            <h2 className="h6 fw-bold mb-3">CV snapshot</h2>
            <div className="small text-secondary mb-2">{application.cv_original_name || 'No CV attached'}</div>
            {application.has_cv_snapshot && canDownload && (
              <button className="btn btn-sm btn-outline-primary" onClick={downloadCv} type="button">Download CV</button>
            )}
          </section>

          <section className="admin-page-card p-4">
            <h2 className="h6 fw-bold mb-3">Internal notes</h2>
            <form className="mb-3" onSubmit={addNote}>
              <textarea className="form-control mb-2" onChange={(event) => setNote(event.target.value)} placeholder="Add a note..." rows="3" value={note} />
              <button className="btn btn-sm btn-primary" disabled={busy || !note.trim()} type="submit">Add note</button>
            </form>
            {(application.notes ?? []).length === 0 && <EmptyState compact description="No notes for this application yet." title="No notes" />}
            {application.notes?.map((item) => (
              <div className="admin-note" key={item.id}>
                <p className="mb-1" style={{ whiteSpace: 'pre-line' }}>{item.note}</p>
                <small className="text-secondary">{item.admin || 'Admin'} · {formatDateTime(item.created_at)}</small>
              </div>
            ))}
          </section>
        </div>
      </div>

      <ConfirmDialog
        busy={busy}
        confirmLabel="Delete application"
        message="This removes the application from active records. This cannot be undone."
        onCancel={() => setDeleteOpen(false)}
        onConfirm={deleteApplication}
        show={deleteOpen}
        title="Delete application?"
      />
    </div>
  )
}

export default AdminApplicationDetail
