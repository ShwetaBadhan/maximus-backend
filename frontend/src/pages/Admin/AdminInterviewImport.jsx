import { Fragment, useState } from 'react'
import { Link } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import PageHeader from '../../components/admin/PageHeader'
import api, { getErrorMessage } from '../../lib/api'
import { downloadCsv } from '../../lib/download'

const steps = ['Upload', 'Summary', 'Resolve issues', 'Confirm', 'Results']

const statusMeta = {
  valid: { label: 'Ready', className: 'text-bg-success' },
  invalid: { label: 'Invalid', className: 'text-bg-danger' },
  duplicate: { label: 'Duplicate', className: 'text-bg-warning' },
  conflict: { label: 'Conflict', className: 'text-bg-info' },
}

const editableFields = [
  { key: 'candidate_id', label: 'Candidate ID' },
  { key: 'candidate_email', label: 'Candidate email', type: 'email' },
  { key: 'job_id', label: 'Job ID' },
  { key: 'interview_date', label: 'Date', type: 'date' },
  { key: 'interview_time', label: 'Time', type: 'time' },
  { key: 'interviewer_name', label: 'Interviewer name' },
  { key: 'interviewer_email', label: 'Interviewer email', type: 'email' },
  { key: 'meeting_link', label: 'Meeting link', type: 'url' },
  { key: 'interview_location', label: 'Location' },
  { key: 'interview_notes', label: 'Notes' },
]

function SummaryCards({ summary }) {
  const cards = [
    { label: 'Total rows', value: summary.total, className: 'text-bg-light border' },
    { label: 'Ready', value: summary.valid, className: 'text-bg-success' },
    { label: 'Invalid', value: summary.invalid, className: 'text-bg-danger' },
    { label: 'Duplicates', value: summary.duplicates, className: 'text-bg-warning' },
    { label: 'Conflicts', value: summary.conflicts, className: 'text-bg-info' },
  ]

  return (
    <div className="row g-3">
      {cards.map((card) => (
        <div className="col-6 col-lg" key={card.label}>
          <div className={`card border-0 shadow-sm h-100 ${card.className}`}>
            <div className="card-body p-3">
              <div className="small opacity-75">{card.label}</div>
              <div className="h3 fw-bold mb-0">{card.value}</div>
            </div>
          </div>
        </div>
      ))}
    </div>
  )
}

function RowEditor({ row, onChange }) {
  return (
    <div className="row g-2">
      <div className="col-md-3">
        <label className="form-label small mb-1">Interview type</label>
        <select
          className="form-select form-select-sm"
          onChange={(event) => onChange(row.row_number, 'interview_type', event.target.value)}
          value={row.data.interview_type}
        >
          <option value="Online">Online</option>
          <option value="Offline">Offline</option>
          <option value="Phone">Phone</option>
          <option value="Technical">Technical</option>
        </select>
      </div>
      {editableFields.map((field) => (
        <div className={field.key === 'interview_notes' ? 'col-12' : 'col-md-3'} key={field.key}>
          <label className="form-label small mb-1">{field.label}</label>
          <input
            className="form-control form-control-sm"
            onChange={(event) => onChange(row.row_number, field.key, event.target.value)}
            type={field.type ?? 'text'}
            value={row.data[field.key] ?? ''}
          />
        </div>
      ))}
      {row.errors.length > 0 && (
        <div className="col-12">
          <div className="alert alert-danger py-2 px-3 small mb-0">{row.errors.join(' ')}</div>
        </div>
      )}
    </div>
  )
}

function AdminInterviewImport() {
  const [step, setStep] = useState(1)
  const [file, setFile] = useState(null)
  const [fileInputKey, setFileInputKey] = useState(0)
  const [token, setToken] = useState('')
  const [rows, setRows] = useState([])
  const [summary, setSummary] = useState(null)
  const [removedRows, setRemovedRows] = useState([])
  const [notify, setNotify] = useState(true)
  const [result, setResult] = useState(null)
  const [editingRow, setEditingRow] = useState(null)
  const [statusFilter, setStatusFilter] = useState('')
  const [page, setPage] = useState(1)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')

  const perPage = 50
  const filteredRows = statusFilter === '' ? rows : rows.filter((row) => row.status === statusFilter)
  const pageCount = Math.max(1, Math.ceil(filteredRows.length / perPage))
  const visibleRows = filteredRows.slice((page - 1) * perPage, page * perPage)

  const reset = () => {
    setStep(1)
    setFile(null)
    setFileInputKey((value) => value + 1)
    setToken('')
    setRows([])
    setSummary(null)
    setRemovedRows([])
    setNotify(true)
    setResult(null)
    setEditingRow(null)
    setStatusFilter('')
    setPage(1)
    setError('')
    setNotice('')
  }

  const handlePreview = async (event) => {
    event.preventDefault()

    if (!file) {
      setError('Choose a CSV file first.')
      return
    }

    setBusy(true)
    setError('')
    setNotice('')
    const payload = new FormData()
    payload.append('file', file)

    try {
      const response = await api.post('/admin/interviews/import/preview', payload)
      setToken(response.data.data.token)
      setRows(response.data.data.rows)
      setSummary(response.data.data.summary)
      setPage(1)
      setStep(2)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const updateRow = (rowNumber, field, value) => {
    setRows((current) => current.map((row) => (
      row.row_number === rowNumber ? { ...row, data: { ...row.data, [field]: value } } : row
    )))
  }

  const removeRow = (rowNumber) => {
    setRemovedRows((current) => [...current, rowNumber])
    setRows((current) => current.filter((row) => row.row_number !== rowNumber))
    if (editingRow === rowNumber) setEditingRow(null)
  }

  const revalidate = async () => {
    setBusy(true)
    setError('')
    setNotice('')

    try {
      const response = await api.post('/admin/interviews/import/validate', {
        token,
        rows: rows.map((row) => ({ row_number: row.row_number, data: row.data })),
        removed_row_numbers: removedRows,
      })
      setRows(response.data.data.rows)
      setSummary(response.data.data.summary)
      setRemovedRows([])
      setPage(1)
      setNotice('Rows revalidated.')
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const commit = async () => {
    setBusy(true)
    setError('')
    setNotice('')

    try {
      const response = await api.post('/admin/interviews/import/commit', { token, notify })
      setResult(response.data.data)
      setStep(5)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const resendFailed = async () => {
    setBusy(true)
    setError('')
    setNotice('')

    try {
      const response = await api.post(`/admin/interviews/import/${token}/resend`)
      setResult((current) => ({
        ...current,
        emails_sent: (current.emails_sent ?? 0) + (response.data.data.sent ?? 0),
        emails_failed: response.data.data.failed ?? 0,
        emails_skipped: (current.emails_skipped ?? 0) + (response.data.data.skipped ?? 0),
        failed_email_interview_ids: response.data.data.failed_email_interview_ids ?? [],
      }))
      setNotice('Failed invitations processed.')
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  return (
    <div>
      <PageHeader
        actions={<Link className="btn btn-outline-secondary" to="/admin/interviews">Back to interviews</Link>}
        eyebrow="Interviews"
        subtitle="Upload a CSV, resolve issues and schedule interviews in one batch."
        title="Import interview schedules"
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <ol className="nav nav-pills gap-2 mb-4">
        {steps.map((label, index) => (
          <li className="nav-item" key={label}>
            <span className={`nav-link ${step === index + 1 ? 'active' : step > index + 1 ? 'text-success' : 'disabled'}`}>
              {index + 1}. {label}
            </span>
          </li>
        ))}
      </ol>

      {step === 1 && (
        <form className="admin-page-card p-4" onSubmit={handlePreview}>
          <div className="row g-4">
            <div className="col-lg-8">
              <h2 className="h5 fw-semibold">Upload CSV</h2>
              <p className="text-secondary">
                Use the template to prepare rows. Required columns are candidate ID, candidate email, job ID, date, time, type and interviewer name.
              </p>
              <input
                accept=".csv,text/csv"
                className="form-control"
                key={fileInputKey}
                onChange={(event) => setFile(event.target.files?.[0] ?? null)}
                type="file"
              />
              <div className="form-text">Maximum 5000 rows and 10 MB.</div>
              <div className="d-flex flex-wrap gap-2 mt-4">
                <button className="btn btn-primary" disabled={busy || !file} type="submit">
                  {busy ? 'Reading CSV...' : 'Upload and preview'}
                </button>
                <button
                  className="btn btn-outline-secondary"
                  onClick={() => downloadCsv('/admin/interviews/import/template', 'interview-import-template.csv')}
                  type="button"
                >
                  Download template
                </button>
              </div>
            </div>
            <div className="col-lg-4">
              <div className="border rounded p-3 bg-light">
                <h3 className="h6 fw-semibold">CSV format</h3>
                <ul className="small text-secondary mb-0 ps-3">
                  <li>Interview type: Online or Offline.</li>
                  <li>Online rows require a meeting link.</li>
                  <li>Offline rows require a location.</li>
                  <li>Candidate and job IDs accept business or numeric IDs.</li>
                </ul>
              </div>
            </div>
          </div>
        </form>
      )}

      {step === 2 && summary && (
        <div className="admin-page-card p-4">
          <div className="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
            <div>
              <h2 className="h5 fw-semibold mb-1">Import summary</h2>
              <p className="text-secondary mb-0">{summary.ready_to_schedule} of {summary.total} rows are ready to schedule.</p>
            </div>
            <div className="d-flex gap-2">
              <button className="btn btn-outline-secondary" onClick={reset} type="button">Start over</button>
              <button className="btn btn-primary" onClick={() => setStep(3)} type="button">Review rows</button>
            </div>
          </div>
          <SummaryCards summary={summary} />
        </div>
      )}

      {step === 3 && summary && (
        <div className="admin-page-card p-4">
          <div className="d-flex flex-column flex-md-row justify-content-between gap-3 mb-3">
            <div>
              <h2 className="h5 fw-semibold mb-1">Resolve issues</h2>
              <p className="text-secondary mb-0">Edit invalid rows, remove unwanted rows, then revalidate.</p>
            </div>
            <div className="d-flex gap-2">
              <button className="btn btn-outline-secondary" onClick={() => setStep(2)} type="button">Back</button>
              <button className="btn btn-outline-primary" disabled={busy} onClick={revalidate} type="button">
                {busy ? 'Validating...' : 'Revalidate'}
              </button>
              <button className="btn btn-primary" disabled={busy || rows.length === 0} onClick={() => setStep(4)} type="button">Continue</button>
            </div>
          </div>

          <SummaryCards summary={summary} />

          <div className="d-flex flex-wrap justify-content-between align-items-end gap-2 my-3">
            <div style={{ maxWidth: 240 }}>
              <label className="form-label small fw-medium">Status</label>
              <select className="form-select form-select-sm" onChange={(event) => { setStatusFilter(event.target.value); setPage(1) }} value={statusFilter}>
                <option value="">All statuses</option>
                <option value="valid">Ready</option>
                <option value="invalid">Invalid</option>
                <option value="duplicate">Duplicate</option>
                <option value="conflict">Conflict</option>
              </select>
            </div>
            <div className="small text-secondary">Showing {filteredRows.length} row(s)</div>
          </div>

          <div className="table-responsive">
            <table className="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Row</th>
                  <th>Candidate</th>
                  <th>Job</th>
                  <th>Schedule</th>
                  <th>Interviewer</th>
                  <th>Status</th>
                  <th className="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                {visibleRows.map((row) => (
                  <Fragment key={row.row_number}>
                    <tr>
                      <td>{row.row_number}</td>
                      <td>
                        <div className="small fw-medium">{row.resolved.candidate_name || row.data.candidate_id}</div>
                        <div className="small text-secondary">{row.data.candidate_email}</div>
                      </td>
                      <td>
                        <div className="small">{row.resolved.job_title || row.data.job_id}</div>
                        <div className="small text-secondary">{row.resolved.company_name || ''}</div>
                      </td>
                      <td className="small">{row.data.interview_date} {row.data.interview_time}</td>
                      <td className="small">
                        <div>{row.data.interviewer_name}</div>
                        <div className="text-secondary">{row.data.interviewer_email}</div>
                      </td>
                      <td>
                        <span className={`badge ${statusMeta[row.status]?.className ?? 'text-bg-secondary'}`}>
                          {statusMeta[row.status]?.label ?? row.status}
                        </span>
                      </td>
                      <td className="text-end">
                        <div className="btn-group btn-group-sm">
                          <button className="btn btn-outline-secondary" onClick={() => setEditingRow(editingRow === row.row_number ? null : row.row_number)} type="button">
                            {editingRow === row.row_number ? 'Close' : 'Edit'}
                          </button>
                          <button className="btn btn-outline-danger" onClick={() => removeRow(row.row_number)} type="button">Remove</button>
                        </div>
                      </td>
                    </tr>
                    {editingRow === row.row_number && (
                      <tr>
                        <td colSpan="7" className="bg-light">
                          <RowEditor onChange={updateRow} row={row} />
                        </td>
                      </tr>
                    )}
                  </Fragment>
                ))}
              </tbody>
            </table>
          </div>

          {pageCount > 1 && (
            <div className="d-flex justify-content-between align-items-center">
              <button className="btn btn-outline-secondary btn-sm" disabled={page <= 1} onClick={() => setPage((value) => value - 1)} type="button">Previous</button>
              <span className="small text-secondary">Page {page} of {pageCount}</span>
              <button className="btn btn-outline-secondary btn-sm" disabled={page >= pageCount} onClick={() => setPage((value) => value + 1)} type="button">Next</button>
            </div>
          )}
        </div>
      )}

      {step === 4 && summary && (
        <div className="admin-page-card p-4">
          <h2 className="h5 fw-semibold mb-1">Confirm import</h2>
          <p className="text-secondary">Only rows marked Ready will be scheduled. Invalid, duplicate and conflicting rows will be skipped.</p>
          <SummaryCards summary={summary} />
          <div className="form-check my-4">
            <input checked={notify} className="form-check-input" id="import-notify" onChange={(event) => setNotify(event.target.checked)} type="checkbox" />
            <label className="form-check-label" htmlFor="import-notify">Send interview invitation emails</label>
          </div>
          <div className="d-flex flex-wrap gap-2">
            <button className="btn btn-outline-secondary" onClick={() => setStep(3)} type="button">Back</button>
            <button className="btn btn-primary" disabled={busy || summary.valid === 0} onClick={commit} type="button">
              {busy ? 'Scheduling...' : `Schedule ${summary.valid} interview(s)`}
            </button>
          </div>
        </div>
      )}

      {step === 5 && result && (
        <div className="admin-page-card p-4">
          <div className="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
            <div>
              <h2 className="h5 fw-semibold mb-1">Import results</h2>
              <p className="text-secondary mb-0">Batch {result.batch_id}</p>
            </div>
            <div className="d-flex flex-wrap gap-2">
              {result.failures?.length > 0 && (
                <button
                  className="btn btn-outline-secondary"
                  onClick={() => downloadCsv(`/admin/interviews/import/${token}/failures`, 'interview-import-failures.csv')}
                  type="button"
                >
                  Download failures
                </button>
              )}
              {(result.failed_email_interview_ids ?? []).length > 0 && (
                <button className="btn btn-outline-primary" disabled={busy} onClick={resendFailed} type="button">
                  Resend failed emails
                </button>
              )}
              <button className="btn btn-primary" onClick={reset} type="button">New import</button>
            </div>
          </div>

          <div className="row g-3 mb-4">
            {[
              { label: 'Scheduled', value: result.scheduled, className: 'text-bg-success' },
              { label: 'Skipped', value: result.skipped, className: 'text-bg-warning' },
              { label: 'Failed', value: result.failed, className: 'text-bg-danger' },
              { label: 'Emails sent', value: result.emails_sent, className: 'text-bg-primary' },
              { label: 'Emails failed', value: result.emails_failed, className: 'text-bg-danger' },
            ].map((card) => (
              <div className="col-6 col-lg" key={card.label}>
                <div className={`card border-0 shadow-sm ${card.className}`}>
                  <div className="card-body p-3">
                    <div className="small opacity-75">{card.label}</div>
                    <div className="h3 fw-bold mb-0">{card.value}</div>
                  </div>
                </div>
              </div>
            ))}
          </div>

          {(result.failures ?? []).length > 0 ? (
            <div className="table-responsive">
              <table className="table table-sm align-middle">
                <thead>
                  <tr>
                    <th>Row</th>
                    <th>Candidate</th>
                    <th>Kind</th>
                    <th>Message</th>
                    <th>Interview ID</th>
                  </tr>
                </thead>
                <tbody>
                  {result.failures.map((failure, index) => (
                    <tr key={`${failure.row_number}-${failure.kind}-${index}`}>
                      <td>{failure.row_number}</td>
                      <td className="small">
                        <div>{failure.resolved?.candidate_name || failure.data?.candidate_id}</div>
                        <div className="text-secondary">{failure.data?.candidate_email}</div>
                      </td>
                      <td><span className="badge text-bg-light border text-capitalize">{failure.kind}</span></td>
                      <td className="small">{failure.message}</td>
                      <td className="small">{failure.interview_id || '—'}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ) : (
            <p className="text-secondary mb-0">All rows were scheduled successfully.</p>
          )}
        </div>
      )}
    </div>
  )
}

export default AdminInterviewImport
