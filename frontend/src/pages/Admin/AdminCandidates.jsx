import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import ConfirmDialog from '../../components/admin/ConfirmDialog'
import DataTable from '../../components/admin/DataTable'
import PageHeader from '../../components/admin/PageHeader'
import SearchableSelect from '../../components/admin/SearchableSelect'
import StatusBadge from '../../components/admin/StatusBadge'
import Pagination from '../../components/Pagination'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'
import { downloadCsv } from '../../lib/download'
import { formatDate } from '../../lib/format'

const initialFilters = {
  search: '',
  category_id: '',
  archived: 'active',
  profile_status: '',
  sort: 'latest',
}

function AdminCandidates() {
  const { hasPermission } = useAuth()
  const navigate = useNavigate()
  const [filters, setFilters] = useState(initialFilters)
  const [appliedFilters, setAppliedFilters] = useState(initialFilters)
  const [categories, setCategories] = useState([])
  const [candidates, setCandidates] = useState([])
  const [meta, setMeta] = useState(null)
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [deleteTarget, setDeleteTarget] = useState(null)
  const [busy, setBusy] = useState(false)
  const [refreshToken, setRefreshToken] = useState(0)
  const [showImport, setShowImport] = useState(false)
  const [importFile, setImportFile] = useState(null)
  const [importPreview, setImportPreview] = useState(null)
  const [selectedRows, setSelectedRows] = useState([])
  const [importBusy, setImportBusy] = useState(false)

  const canCreate = hasPermission('candidates.create')
  const canEdit = hasPermission('candidates.edit')
  const canDelete = hasPermission('candidates.delete')
  const canImport = hasPermission('candidates.import') || hasPermission('candidates.create')
  const canExport = hasPermission('candidates.export') || hasPermission('candidates.view')

  useEffect(() => {
    api
      .get('/job-categories')
      .then((response) => setCategories(response.data.data ?? []))
      .catch(() => setCategories([]))
  }, [])

  useEffect(() => {
    let active = true
    const params = new URLSearchParams()

    Object.entries(appliedFilters).forEach(([key, value]) => {
      if (value !== '' && !(key === 'archived' && value === 'active') && !(key === 'sort' && value === 'latest')) {
        params.set(key, value)
      }
    })

    params.set('page', String(page))
    setLoading(true)
    setError('')

    api
      .get(`/admin/candidates?${params.toString()}`)
      .then((response) => {
        if (active) {
          setCandidates(response.data.data)
          setMeta(response.data.meta)
        }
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
  }, [appliedFilters, page, refreshToken])

  const refresh = () => setRefreshToken((value) => value + 1)

  const handleExport = async () => {
    setError('')
    const params = new URLSearchParams()
    if (filters.search) params.set('search', filters.search)
    if (filters.category_id) params.set('category_id', filters.category_id)

    try {
      await downloadCsv(`/admin/candidates/export?${params.toString()}`, 'candidates-export.csv')
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    }
  }

  const closeImport = () => {
    setShowImport(false)
    setImportFile(null)
    setImportPreview(null)
    setSelectedRows([])
  }

  const handlePreview = async () => {
    if (!importFile) {
      setError('Choose a CSV file first.')
      return
    }

    setImportBusy(true)
    setError('')
    setNotice('')

    const payload = new FormData()
    payload.append('file', importFile)

    try {
      const response = await api.post('/admin/candidates/import/preview', payload)
      const preview = response.data.data
      setImportPreview(preview)
      setSelectedRows(preview.rows.filter((row) => row.status === 'valid').map((row) => row.row))
      setNotice(`${preview.valid} valid row(s) ready. ${preview.failed} row(s) failed validation.`)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setImportBusy(false)
    }
  }

  const handleImport = async () => {
    if (!importPreview || selectedRows.length === 0) {
      setError('Select at least one valid row to import.')
      return
    }

    setImportBusy(true)
    setError('')

    try {
      const response = await api.post('/admin/candidates/import', {
        token: importPreview.token,
        rows: selectedRows,
      })
      setNotice(`${response.data.data.imported} candidate(s) imported.`)
      closeImport()
      refresh()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setImportBusy(false)
    }
  }

  const toggleImportRow = (rowNumber) => {
    setSelectedRows((current) => current.includes(rowNumber)
      ? current.filter((value) => value !== rowNumber)
      : [...current, rowNumber])
  }

  const handleSubmit = (event) => {
    event.preventDefault()
    setPage(1)
    setAppliedFilters({ ...filters })
  }

  const handleArchive = async (candidate) => {
    setBusy(true)
    setError('')
    try {
      const response = await api.post(`/admin/candidates/${candidate.id}/${candidate.archived_at ? 'restore' : 'archive'}`)
      setNotice(response.data.message)
      refresh()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const handleDelete = async () => {
    setBusy(true)
    try {
      await api.delete(`/admin/candidates/${deleteTarget.id}`)
      setNotice('Candidate deleted.')
      setDeleteTarget(null)
      refresh()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusy(false)
    }
  }

  const columns = [
    {
      key: 'candidate',
      label: 'Candidate',
      render: (candidate) => (
        <div className="d-flex align-items-center gap-2">
          {candidate.avatar_url ? (
            <img alt="" className="rounded-circle object-fit-cover" height="38" src={candidate.avatar_url} width="38" />
          ) : (
            <span className="admin-avatar" style={{ height: 38, width: 38 }}>
              {(candidate.name ?? 'C').slice(0, 1).toUpperCase()}
            </span>
          )}
          <div>
            <Link className="fw-semibold text-decoration-none" to={`/admin/candidates/${candidate.id}`}>
              {candidate.name}
            </Link>
            <div className="small text-secondary">
              <span className="me-2">{candidate.candidate_id}</span>{candidate.email}
            </div>
          </div>
        </div>
      ),
    },
    { key: 'headline', label: 'Headline', render: (candidate) => candidate.headline || <span className="text-secondary">Not set</span> },
    { key: 'category', label: 'Category', render: (candidate) => candidate.professional_category?.name ?? <span className="text-secondary">Uncategorised</span> },
    { key: 'location', label: 'Location', render: (candidate) => candidate.location || <span className="text-secondary">-</span> },
    {
      key: 'completion',
      label: 'Profile',
      render: (candidate) => (
        <div style={{ minWidth: 110 }}>
          <div className="progress" style={{ height: 6 }}>
            <div className="progress-bar" style={{ width: `${Math.min(100, candidate.profile_completion)}%` }} />
          </div>
          <div className="small text-secondary mt-1">{Number(candidate.profile_completion).toFixed(0)}%</div>
        </div>
      ),
    },
    {
      key: 'applications',
      label: 'Applications',
      render: (candidate) => <span className="badge text-bg-light border">{candidate.applications_count ?? 0}</span>,
    },
    { key: 'created', label: 'Joined', render: (candidate) => <span className="small text-secondary">{formatDate(candidate.created_at)}</span> },
    {
      key: 'status',
      label: 'Status',
      render: (candidate) => (
        <div className="d-flex flex-column gap-1 align-items-start">
          <StatusBadge status={candidate.archived_at ? 'archived' : candidate.account_status} />
          {candidate.has_cv && <span className="badge text-bg-light border">CV</span>}
        </div>
      ),
    },
    {
      key: 'actions',
      label: '',
      className: 'text-end',
      render: (candidate) => (
        <div className="dropdown">
          <button className="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" type="button">
            Actions
          </button>
          <ul className="dropdown-menu dropdown-menu-end">
            <li>
              <Link className="dropdown-item" to={`/admin/candidates/${candidate.id}`}>
                View profile
              </Link>
            </li>
            {canEdit && (
              <li>
                <Link className="dropdown-item" to={`/admin/candidates/${candidate.id}/edit`}>
                  Edit candidate
                </Link>
              </li>
            )}
            {canEdit && (
              <li>
                <button className="dropdown-item" disabled={busy} onClick={() => handleArchive(candidate)} type="button">
                  {candidate.archived_at ? 'Restore' : 'Archive'}
                </button>
              </li>
            )}
            {canDelete && (
              <>
                <li><hr className="dropdown-divider" /></li>
                <li>
                  <button className="dropdown-item text-danger" onClick={() => setDeleteTarget(candidate)} type="button">
                    Delete
                  </button>
                </li>
              </>
            )}
          </ul>
        </div>
      ),
    },
  ]

  return (
    <div>
      <PageHeader
        actions={
          <>
            {canExport && (
              <button className="btn btn-outline-secondary" onClick={handleExport} type="button">
                Export CSV
              </button>
            )}
            {canImport && (
              <button className="btn btn-outline-primary" onClick={() => setShowImport(true)} type="button">
                Import CSV
              </button>
            )}
            {canCreate && (
              <button className="btn btn-primary" onClick={() => navigate('/admin/candidates/create')} type="button">
                New candidate
              </button>
            )}
          </>
        }
        eyebrow="Recruitment"
        subtitle="Search candidate profiles, manage CVs and internal notes."
        title="Candidate management"
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <form className="admin-filter-bar mb-3" onSubmit={handleSubmit}>
        <div className="row g-2 align-items-end">
          <div className="col-lg-3 col-md-4">
            <label className="form-label small fw-medium">Search</label>
            <input className="form-control" onChange={(event) => setFilters({ ...filters, search: event.target.value })} placeholder="Name, email, phone or location" value={filters.search} />
          </div>
          <div className="col-lg-2 col-md-4">
            <label className="form-label small fw-medium">Category</label>
            <SearchableSelect
              onChange={(event) => setFilters({ ...filters, category_id: event.target.value })}
              options={categories.map((category) => ({ value: category.id, label: category.name }))}
              placeholder="All categories"
              value={filters.category_id}
            />
          </div>
          <div className="col-lg-2 col-md-4">
            <label className="form-label small fw-medium">Profile</label>
            <select className="form-select" onChange={(event) => setFilters({ ...filters, profile_status: event.target.value })} value={filters.profile_status}>
              <option value="">Any</option>
              <option value="complete">Complete</option>
              <option value="incomplete">Incomplete</option>
              <option value="cv">Has CV</option>
              <option value="no_cv">No CV</option>
            </select>
          </div>
          <div className="col-lg-2 col-md-4">
            <label className="form-label small fw-medium">Records</label>
            <select className="form-select" onChange={(event) => setFilters({ ...filters, archived: event.target.value })} value={filters.archived}>
              <option value="active">Active</option>
              <option value="archived">Archived</option>
              <option value="all">All</option>
            </select>
          </div>
          <div className="col-lg-2 col-md-4">
            <label className="form-label small fw-medium">Sort</label>
            <select className="form-select" onChange={(event) => setFilters({ ...filters, sort: event.target.value })} value={filters.sort}>
              <option value="latest">Newest first</option>
              <option value="name">Name</option>
              <option value="completion">Profile completion</option>
            </select>
          </div>
          <div className="col-lg-1 col-md-4 d-grid">
            <button className="btn btn-primary" type="submit">Filter</button>
          </div>
        </div>
      </form>

      <div className="admin-page-card">
        <DataTable
          columns={columns}
          emptyDescription="Candidates will appear here when they register or are added by an administrator."
          emptyTitle="No candidates found"
          loading={loading}
          rows={candidates}
        />
        {meta && (
          <div className="p-3 border-top">
            <div className="small text-secondary text-center mb-2">
              Showing {candidates.length} of {meta.total} candidates
            </div>
            <Pagination meta={meta} onPageChange={setPage} />
          </div>
        )}
      </div>

      {showImport && (
        <>
          <div className="modal d-block" role="dialog" aria-modal="true">
            <div className="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
              <div className="modal-content border-0 shadow">
                <div className="modal-header">
                  <h2 className="modal-title h5">Import candidates from CSV</h2>
                  <button className="btn-close" disabled={importBusy} onClick={closeImport} type="button" />
                </div>
                <div className="modal-body">
                  <div className="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                    <p className="text-secondary small mb-0">
                      Required columns: name and email. Duplicate emails and mobile numbers are skipped.
                    </p>
                    <button
                      className="btn btn-sm btn-outline-secondary"
                      onClick={() => downloadCsv('/admin/candidates/import/template', 'candidate-import-template.csv')}
                      type="button"
                    >
                      Download template
                    </button>
                  </div>

                  <div className="d-flex flex-column flex-md-row gap-2 mb-3">
                    <input
                      accept=".csv,text/csv"
                      className="form-control"
                      onChange={(event) => setImportFile(event.target.files?.[0] ?? null)}
                      type="file"
                    />
                    <button className="btn btn-primary" disabled={importBusy || !importFile} onClick={handlePreview} type="button">
                      {importBusy ? 'Working...' : 'Preview'}
                    </button>
                  </div>

                  {importPreview && (
                    <>
                      <div className="alert alert-light border small mb-3">
                        {importPreview.total} row(s) found · {importPreview.valid} valid · {importPreview.failed} failed
                      </div>
                      <div className="table-responsive" style={{ maxHeight: 380 }}>
                        <table className="table table-sm table-hover align-middle mb-0">
                          <thead className="table-light">
                            <tr>
                              <th>Import</th>
                              <th>Row</th>
                              <th>Name</th>
                              <th>Email</th>
                              <th>Category</th>
                              <th>Status</th>
                            </tr>
                          </thead>
                          <tbody>
                            {importPreview.rows.map((row) => (
                              <tr key={row.row}>
                                <td>
                                  <input
                                    checked={selectedRows.includes(row.row)}
                                    disabled={row.status !== 'valid'}
                                    onChange={() => toggleImportRow(row.row)}
                                    type="checkbox"
                                  />
                                </td>
                                <td>{row.row}</td>
                                <td>{row.data.name || <span className="text-secondary">-</span>}</td>
                                <td>{row.data.email || <span className="text-secondary">-</span>}</td>
                                <td>{row.data.category || <span className="text-secondary">-</span>}</td>
                                <td>
                                  {row.status === 'valid'
                                    ? <span className="badge text-bg-success">Valid</span>
                                    : <span className="badge text-bg-danger" title={row.errors.join(' ')}>Failed</span>}
                                  {row.errors.length > 0 && <div className="small text-danger">{row.errors.join(' ')}</div>}
                                </td>
                              </tr>
                            ))}
                          </tbody>
                        </table>
                      </div>
                    </>
                  )}
                </div>
                <div className="modal-footer">
                  <button className="btn btn-outline-secondary" disabled={importBusy} onClick={closeImport} type="button">
                    Cancel
                  </button>
                  <button
                    className="btn btn-success"
                    disabled={importBusy || !importPreview || selectedRows.length === 0}
                    onClick={handleImport}
                    type="button"
                  >
                    {importBusy ? 'Importing...' : `Import ${selectedRows.length} row(s)`}
                  </button>
                </div>
              </div>
            </div>
          </div>
          <div className="modal-backdrop show" />
        </>
      )}

      <ConfirmDialog
        busy={busy}
        confirmLabel="Delete candidate"
        message={`This permanently removes ${deleteTarget?.name ?? 'this candidate'} and their applications. This cannot be undone.`}
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        show={Boolean(deleteTarget)}
        title="Delete candidate?"
      />
    </div>
  )
}

export default AdminCandidates
