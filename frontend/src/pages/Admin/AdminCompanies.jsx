import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import ConfirmDialog from '../../components/admin/ConfirmDialog'
import DataTable from '../../components/admin/DataTable'
import PageHeader from '../../components/admin/PageHeader'
import StatusBadge from '../../components/admin/StatusBadge'
import Pagination from '../../components/Pagination'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'
import { formatDate } from '../../lib/format'

const initialFilters = { search: '', status: '', industry: '', sort: 'latest' }

function AdminCompanies() {
  const { hasPermission } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [filters, setFilters] = useState(initialFilters)
  const [appliedFilters, setAppliedFilters] = useState(initialFilters)
  const [companies, setCompanies] = useState([])
  const [meta, setMeta] = useState(null)
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState(location.state?.message ?? '')
  const [deleteTarget, setDeleteTarget] = useState(null)
  const [busy, setBusy] = useState(false)
  const [refreshToken, setRefreshToken] = useState(0)

  const canCreate = hasPermission('companies.create')
  const canEdit = hasPermission('companies.edit')
  const canDelete = hasPermission('companies.delete')

  useEffect(() => {
    let active = true
    const params = new URLSearchParams()

    Object.entries(appliedFilters).forEach(([key, value]) => {
      if (value !== '' && !(key === 'sort' && value === 'latest')) params.set(key, value)
    })
    params.set('page', String(page))

    setLoading(true)
    setError('')

    api
      .get(`/admin/companies?${params.toString()}`)
      .then((response) => {
        if (active) {
          setCompanies(response.data.data)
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

  const handleSubmit = (event) => {
    event.preventDefault()
    setPage(1)
    setAppliedFilters({ ...filters })
  }

  const handleDelete = async () => {
    setBusy(true)
    setError('')
    try {
      const response = await api.delete(`/admin/companies/${deleteTarget.id}`)
      setNotice(response.data.message ?? 'Company deleted.')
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
      key: 'company',
      label: 'Company',
      render: (company) => (
        <div className="d-flex align-items-center gap-2">
          {company.logo_url ? (
            <img alt="" className="rounded border object-fit-contain bg-white" height="40" src={company.logo_url} width="40" />
          ) : (
            <span className="admin-avatar">{company.name.slice(0, 2).toUpperCase()}</span>
          )}
          <div>
            <Link className="fw-semibold text-decoration-none" to={`/admin/companies/${company.id}`}>{company.name}</Link>
            <div className="small text-secondary">{company.company_id}</div>
          </div>
        </div>
      ),
    },
    {
      key: 'industry',
      label: 'Industries',
      render: (company) => (
        <div className="d-flex flex-wrap gap-1">
          {(company.industries ?? []).length > 0
            ? company.industries.map((industry) => <span className="badge text-bg-light border" key={industry.id}>{industry.name}</span>)
            : <span className="text-secondary">Not set</span>}
        </div>
      ),
    },
    {
      key: 'contact',
      label: 'Contact',
      render: (company) => (
        <div>
          <div className="small">{company.email || <span className="text-secondary">No email</span>}</div>
          <div className="small text-secondary">{company.contact_number || ''}</div>
        </div>
      ),
    },
    { key: 'jobs', label: 'Jobs', render: (company) => <span className="badge text-bg-light border">{company.jobs_count ?? 0}</span> },
    { key: 'status', label: 'Status', render: (company) => <StatusBadge status={company.status} /> },
    { key: 'created', label: 'Created', render: (company) => <span className="small text-secondary">{formatDate(company.created_at)}</span> },
    {
      key: 'actions',
      label: '',
      className: 'text-end',
      render: (company) => (
        <div className="btn-group btn-group-sm">
          <Link className="btn btn-outline-secondary" to={`/admin/companies/${company.id}`}>
            View
          </Link>
          {canEdit && (
            <Link className="btn btn-outline-secondary" to={`/admin/companies/${company.id}/edit`}>
              Edit
            </Link>
          )}
          {canDelete && (
            <button className="btn btn-outline-danger" onClick={() => setDeleteTarget(company)} type="button">
              Delete
            </button>
          )}
        </div>
      ),
    },
  ]

  return (
    <div>
      <PageHeader
        actions={canCreate && <button className="btn btn-primary" onClick={() => navigate('/admin/companies/create')} type="button">New company</button>}
        eyebrow="Recruitment"
        subtitle="Create and maintain hiring companies. Existing jobs keep their company association."
        title="Company management"
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <form className="admin-filter-bar mb-3" onSubmit={handleSubmit}>
        <div className="row g-2 align-items-end">
          <div className="col-md-4">
            <label className="form-label small fw-medium">Search</label>
            <input className="form-control" onChange={(event) => setFilters({ ...filters, search: event.target.value })} placeholder="Name, email or ID" value={filters.search} />
          </div>
          <div className="col-md-3">
            <label className="form-label small fw-medium">Status</label>
            <select className="form-select" onChange={(event) => setFilters({ ...filters, status: event.target.value })} value={filters.status}>
              <option value="">All statuses</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
          <div className="col-md-3">
            <label className="form-label small fw-medium">Industry</label>
            <input className="form-control" onChange={(event) => setFilters({ ...filters, industry: event.target.value })} placeholder="e.g. Technology" value={filters.industry} />
          </div>
          <div className="col-md-2 d-grid">
            <button className="btn btn-primary" type="submit">Filter</button>
          </div>
        </div>
      </form>

      <div className="admin-page-card">
        <DataTable
          columns={columns}
          emptyDescription="Add a company to start associating job postings with an employer."
          emptyTitle="No companies found"
          rows={companies}
          loading={loading}
        />
        <Pagination meta={meta} onPageChange={setPage} />
      </div>

      <ConfirmDialog
        busy={busy}
        confirmLabel="Delete company"
        message="This company can only be deleted when it has no jobs assigned."
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        show={Boolean(deleteTarget)}
        title={`Delete ${deleteTarget?.name ?? 'company'}?`}
      />
    </div>
  )
}

export default AdminCompanies
