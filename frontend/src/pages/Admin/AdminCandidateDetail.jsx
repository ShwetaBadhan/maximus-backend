import { useEffect, useRef, useState } from 'react'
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

function DataItem({ label, children }) {
  return (
    <div className="col-sm-6">
      <div className="small text-secondary">{label}</div>
      <div className="fw-medium">{children || <span className="text-secondary">Not provided</span>}</div>
    </div>
  )
}

function AdminCandidateDetail() {
  const { id } = useParams()
  const location = useLocation()
  const navigate = useNavigate()
  const { hasPermission } = useAuth()
  const cvInput = useRef(null)
  const avatarInput = useRef(null)
  const [candidate, setCandidate] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState(location.state?.message ?? '')
  const [busy, setBusy] = useState(false)
  const [note, setNote] = useState('')
  const [noteSaving, setNoteSaving] = useState(false)
  const [deleteOpen, setDeleteOpen] = useState(false)

  const canEdit = hasPermission('candidates.edit')
  const canDelete = hasPermission('candidates.delete')
  const canNotes = hasPermission('candidates.notes')
  const canDownload = hasPermission('candidates.download_cv')

  const load = () => {
    setLoading(true)
    setError('')
    api
      .get(`/admin/candidates/${id}`)
      .then((response) => setCandidate(response.data.data))
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }

  useEffect(() => {
    load()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id])

  const toggleArchive = async () => {
    setBusy(true)
    setError('')
    try {
      const response = await api.post(`/admin/candidates/${id}/${candidate.archived_at ? 'restore' : 'archive'}`)
      setCandidate(response.data.data)
      setNotice(response.data.message)
      load()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const deleteCandidate = async () => {
    setBusy(true)
    try {
      await api.delete(`/admin/candidates/${id}`)
      navigate('/admin/candidates', { state: { message: 'Candidate deleted.' } })
    } catch (requestError) {
      setError(getErrorMessage(requestError))
      setDeleteOpen(false)
    } finally {
      setBusy(false)
    }
  }

  const uploadCv = async (event) => {
    const file = event.target.files?.[0]
    if (!file) return

    const body = new FormData()
    body.append('cv', file)
    setBusy(true)
    setError('')
    try {
      const response = await api.post(`/admin/candidates/${id}/cv`, body)
      setCandidate((current) => ({ ...current, ...response.data.data }))
      setNotice(response.data.message)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
      event.target.value = ''
    }
  }

  const uploadAvatar = async (event) => {
    const file = event.target.files?.[0]
    if (!file) return

    const body = new FormData()
    body.append('avatar', file)
    setBusy(true)
    setError('')
    try {
      const response = await api.post(`/admin/candidates/${id}/avatar`, body)
      setCandidate((current) => ({ ...current, ...response.data.data }))
      setNotice(response.data.message)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
      event.target.value = ''
    }
  }

  const downloadCv = async () => {
    setError('')
    try {
      const response = await api.get(`/admin/candidates/${id}/cv`, { responseType: 'blob' })
      const url = URL.createObjectURL(response.data)
      const link = document.createElement('a')
      link.href = url
      link.download = candidate.cv_original_name || 'candidate-cv.pdf'
      document.body.appendChild(link)
      link.click()
      link.remove()
      URL.revokeObjectURL(url)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    }
  }

  const addNote = async (event) => {
    event.preventDefault()
    if (!note.trim()) return

    setNoteSaving(true)
    setError('')
    try {
      await api.post(`/admin/candidates/${id}/notes`, { note })
      setNote('')
      load()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setNoteSaving(false)
    }
  }

  const deleteNote = async (noteId) => {
    setError('')
    try {
      await api.delete(`/admin/candidates/${id}/notes/${noteId}`)
      load()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    }
  }

  if (loading) return <LoadingBlock label="Loading candidate profile..." />

  if (!candidate) {
    return (
      <div>
        <Alert variant="danger">{error || 'Candidate not found.'}</Alert>
        <Link className="btn btn-outline-secondary" to="/admin/candidates">Back to candidates</Link>
      </div>
    )
  }

  const preferences = candidate.job_preferences

  return (
    <div>
      <PageHeader
        actions={
          <>
            <Link className="btn btn-outline-secondary" to="/admin/candidates">Back</Link>
            {canEdit && <Link className="btn btn-outline-primary" to={`/admin/candidates/${id}/edit`}>Edit profile</Link>}
            {canEdit && (
              <button className="btn btn-outline-secondary" disabled={busy} onClick={toggleArchive} type="button">
                {candidate.archived_at ? 'Restore' : 'Archive'}
              </button>
            )}
            {canDelete && <button className="btn btn-outline-danger" onClick={() => setDeleteOpen(true)} type="button">Delete</button>}
          </>
        }
        eyebrow="Candidate profile"
        subtitle={candidate.email}
        title={candidate.name}
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <div className="admin-profile-hero mb-4">
        <div className="d-flex flex-column flex-md-row gap-3 align-items-md-center">
          <div className="position-relative">
            {candidate.avatar_url ? (
              <img alt="" className="rounded-circle object-fit-cover" height="92" src={candidate.avatar_url} width="92" />
            ) : (
              <span className="admin-avatar admin-avatar-lg">{(candidate.name ?? 'C').slice(0, 1).toUpperCase()}</span>
            )}
            {canEdit && (
              <>
                <button className="btn btn-sm btn-light border position-absolute bottom-0 end-0 rounded-circle" onClick={() => avatarInput.current?.click()} title="Upload avatar" type="button">
                  +
                </button>
                <input accept="image/*" className="d-none" onChange={uploadAvatar} ref={avatarInput} type="file" />
              </>
            )}
          </div>
          <div className="flex-grow-1">
            <div className="d-flex flex-wrap align-items-center gap-2 mb-1">
              <h1 className="h4 fw-bold mb-0">{candidate.name}</h1>
              <StatusBadge status={candidate.archived_at ? 'archived' : candidate.account_status} />
              {candidate.has_cv && <span className="badge text-bg-success">CV on file</span>}
            </div>
            <div className="text-secondary">{candidate.headline || 'No professional headline'}</div>
            <div className="d-flex flex-wrap gap-3 small text-secondary mt-2">
              {candidate.location && <span>{candidate.location}</span>}
              {candidate.professional_category?.name && <span>{candidate.professional_category.name}</span>}
              {candidate.experience_years !== null && <span>{candidate.experience_years} years experience</span>}
              <span>Joined {formatDate(candidate.created_at)}</span>
            </div>
          </div>
          <div className="text-md-end">
            <div className="small text-secondary">Profile completion</div>
            <div className="display-6 fw-bold">{Number(candidate.profile_completion).toFixed(0)}%</div>
            <div className="progress mt-2" style={{ height: 7, minWidth: 150 }}>
              <div className="progress-bar" style={{ width: `${Math.min(100, candidate.profile_completion)}%` }} />
            </div>
          </div>
        </div>
      </div>

      <div className="row g-4">
        <div className="col-xl-8">
          <section className="admin-page-card p-4 mb-4">
            <h2 className="h6 fw-bold mb-3">Profile</h2>
            <p className="text-secondary" style={{ whiteSpace: 'pre-line' }}>{candidate.summary || 'No professional summary provided.'}</p>
            <div className="row g-3 mt-1">
              <DataItem label="Phone">{candidate.phone}</DataItem>
              <DataItem label="Email">{candidate.email}</DataItem>
              <DataItem label="City">{candidate.city}</DataItem>
              <DataItem label="Country">{candidate.country}</DataItem>
              <DataItem label="Date of birth">{candidate.date_of_birth ? formatDate(candidate.date_of_birth) : null}</DataItem>
              <DataItem label="Gender">{candidate.gender}</DataItem>
              <DataItem label="Availability">{candidate.availability?.replaceAll('_', ' ')}</DataItem>
              <DataItem label="Expected salary">
                {candidate.expected_salary ? `${candidate.salary_currency || ''} ${Number(candidate.expected_salary).toLocaleString()} / ${candidate.salary_period}` : null}
              </DataItem>
            </div>
            {(candidate.skills ?? []).length > 0 && (
              <div className="mt-4">
                <div className="small text-secondary mb-2">Skills</div>
                <div className="d-flex flex-wrap gap-2">
                  {candidate.skills.map((skill) => (
                    <span className="badge text-bg-light border" key={skill.id}>{skill.name}</span>
                  ))}
                </div>
              </div>
            )}
          </section>

          <section className="admin-page-card p-4 mb-4">
            <h2 className="h6 fw-bold mb-3">Work experience</h2>
            {(candidate.experiences ?? []).length === 0 && <p className="text-secondary mb-0">No work experience added.</p>}
            {candidate.experiences?.map((experience) => (
              <div className="admin-timeline-item" key={experience.id}>
                <div className="fw-semibold">{experience.job_title}</div>
                <div className="text-secondary small">
                  {experience.company_name}
                  {experience.location ? ` · ${experience.location}` : ''}
                </div>
                <div className="small text-secondary">
                  {experience.start_date ? formatDate(experience.start_date) : '—'} to {experience.is_current ? 'Present' : experience.end_date ? formatDate(experience.end_date) : '—'}
                  {experience.employment_type ? ` · ${experience.employment_type}` : ''}
                </div>
                {experience.description && <p className="small mt-2 mb-0" style={{ whiteSpace: 'pre-line' }}>{experience.description}</p>}
              </div>
            ))}
          </section>

          <section className="admin-page-card p-4 mb-4">
            <h2 className="h6 fw-bold mb-3">Education</h2>
            {(candidate.educations ?? []).length === 0 && <p className="text-secondary mb-0">No education added.</p>}
            {candidate.educations?.map((education) => (
              <div className="admin-timeline-item" key={education.id}>
                <div className="fw-semibold">{education.qualification}</div>
                <div className="text-secondary small">{education.institution}{education.field_of_study ? ` · ${education.field_of_study}` : ''}</div>
                <div className="small text-secondary">
                  {education.start_date ? formatDate(education.start_date) : '—'} to {education.is_current ? 'Present' : education.end_date ? formatDate(education.end_date) : '—'}
                  {education.grade ? ` · ${education.grade}` : ''}
                </div>
              </div>
            ))}
          </section>

          <div className="row g-4">
            <div className="col-md-6">
              <section className="admin-page-card p-4 h-100">
                <h2 className="h6 fw-bold mb-3">Certifications</h2>
                {(candidate.certifications ?? []).length === 0 && <p className="text-secondary small mb-0">None added.</p>}
                {candidate.certifications?.map((certification) => (
                  <div className="mb-3" key={certification.id}>
                    <div className="fw-medium">{certification.name}</div>
                    <div className="small text-secondary">
                      {certification.issuing_organization}
                      {certification.issue_date ? ` · ${formatDate(certification.issue_date)}` : ''}
                    </div>
                  </div>
                ))}
              </section>
            </div>
            <div className="col-md-6">
              <section className="admin-page-card p-4 h-100">
                <h2 className="h6 fw-bold mb-3">Languages</h2>
                {(candidate.languages ?? []).length === 0 && <p className="text-secondary small mb-0">None added.</p>}
                {candidate.languages?.map((language) => (
                  <div className="d-flex justify-content-between border-bottom py-2" key={language.id}>
                    <span>{language.language}</span>
                    <span className="small text-secondary text-capitalize">{language.proficiency}</span>
                  </div>
                ))}
              </section>
            </div>
          </div>
        </div>

        <div className="col-xl-4">
          <section className="admin-page-card p-4 mb-4">
            <h2 className="h6 fw-bold mb-3">CV</h2>
            {candidate.has_cv ? (
              <>
                <div className="fw-medium">{candidate.cv_original_name || 'Candidate CV'}</div>
                <div className="small text-secondary mb-3">
                  {candidate.cv_size ? `${(candidate.cv_size / 1024).toFixed(0)} KB` : ''}
                  {candidate.cv_uploaded_at ? ` · uploaded ${formatDate(candidate.cv_uploaded_at)}` : ''}
                </div>
              </>
            ) : (
              <p className="text-secondary small">No CV uploaded.</p>
            )}
            <div className="d-flex flex-wrap gap-2">
              {candidate.has_cv && canDownload && <button className="btn btn-sm btn-outline-primary" onClick={downloadCv} type="button">Download</button>}
              {canEdit && (
                <>
                  <button className="btn btn-sm btn-outline-secondary" disabled={busy} onClick={() => cvInput.current?.click()} type="button">
                    {candidate.has_cv ? 'Replace CV' : 'Upload CV'}
                  </button>
                  <input accept=".pdf,.doc,.docx" className="d-none" onChange={uploadCv} ref={cvInput} type="file" />
                </>
              )}
            </div>
          </section>

          <section className="admin-page-card p-4 mb-4">
            <h2 className="h6 fw-bold mb-3">Applications</h2>
            {(candidate.applications ?? []).length === 0 && <p className="text-secondary small mb-0">No applications yet.</p>}
            {candidate.applications?.map((application) => (
              <Link className="d-block border-bottom py-2 text-decoration-none text-reset" key={application.id} to={`/admin/applications/${application.id}`}>
                <div className="d-flex justify-content-between gap-2">
                  <span className="fw-medium">{application.job_title}</span>
                  <StatusBadge status={application.status} />
                </div>
                <div className="small text-secondary">Applied {formatDate(application.created_at)}</div>
              </Link>
            ))}
          </section>

          <section className="admin-page-card p-4">
            <h2 className="h6 fw-bold mb-3">Job preferences</h2>
            {preferences ? (
              <div className="d-flex flex-column gap-3">
                <div><div className="small text-secondary">Preferred location</div><div>{preferences.preferred_location || 'Any'}</div></div>
                <div><div className="small text-secondary">Other locations</div><div>{preferences.preferred_locations?.join(', ') || '—'}</div></div>
                <div><div className="small text-secondary">Minimum salary</div><div>{preferences.minimum_salary ? `${preferences.salary_currency || ''} ${Number(preferences.minimum_salary).toLocaleString()} / ${preferences.salary_period}` : '—'}</div></div>
                <div><div className="small text-secondary">Availability</div><div className="text-capitalize">{preferences.availability?.replaceAll('_', ' ') || '—'}</div></div>
                <div><div className="small text-secondary">Open to relocate</div><div>{preferences.is_open_to_relocate ? 'Yes' : 'No'}</div></div>
              </div>
            ) : (
              <p className="text-secondary small mb-0">No job preferences set.</p>
            )}
          </section>
        </div>
      </div>

      <section className="admin-page-card p-4 mt-4">
        <h2 className="h6 fw-bold mb-3">Internal notes</h2>
        {canNotes && (
          <form className="mb-3" onSubmit={addNote}>
            <textarea className="form-control mb-2" onChange={(event) => setNote(event.target.value)} placeholder="Add an internal note about this candidate..." rows="3" value={note} />
            <button className="btn btn-sm btn-primary" disabled={noteSaving || !note.trim()} type="submit">{noteSaving ? 'Adding...' : 'Add note'}</button>
          </form>
        )}
        {(candidate.notes ?? []).length === 0 && <EmptyState compact description="No notes have been added for this candidate." title="No internal notes" />}
        {candidate.notes?.map((item) => (
          <div className="admin-note" key={item.id}>
            <p className="mb-1" style={{ whiteSpace: 'pre-line' }}>{item.note}</p>
            <div className="d-flex justify-content-between align-items-center">
              <small className="text-secondary">{item.admin || 'Admin'} · {formatDateTime(item.created_at)}</small>
              {canNotes && <button className="btn btn-sm btn-link text-danger text-decoration-none py-0" onClick={() => deleteNote(item.id)} type="button">Delete</button>}
            </div>
          </div>
        ))}
      </section>

      <ConfirmDialog
        busy={busy}
        confirmLabel="Delete candidate"
        message="This permanently removes the candidate, their profile and all applications. This cannot be undone."
        onCancel={() => setDeleteOpen(false)}
        onConfirm={deleteCandidate}
        show={deleteOpen}
        title="Delete candidate?"
      />
    </div>
  )
}

export default AdminCandidateDetail
