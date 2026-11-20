import { useEffect, useState } from 'react'
import SearchableSelect from '../../components/admin/SearchableSelect'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'

const TYPES = [
  { key: 'industries', label: 'Industries', hasSort: true, hasActive: true },
  { key: 'job-categories', label: 'Job categories', hasSort: true, hasActive: true, hasIndustry: true },
  { key: 'employment-types', label: 'Employment types', hasSort: true, hasActive: true },
  { key: 'experience-levels', label: 'Experience levels', hasSort: true, hasYears: true },
  { key: 'skills', label: 'Skills', hasActive: true },
]

function emptyForm() {
  return {
    name: '',
    slug: '',
    is_active: true,
    sort_order: 0,
    industry_id: '',
    min_years: 0,
    max_years: '',
  }
}

function formFrom(item) {
  return {
    name: item.name ?? '',
    slug: item.slug ?? '',
    is_active: item.is_active ?? true,
    sort_order: item.sort_order ?? 0,
    industry_id: item.industry_id ?? '',
    min_years: item.min_years ?? 0,
    max_years: item.max_years ?? '',
  }
}

function yearsLabel(item) {
  if (item.max_years === null || item.max_years === undefined) {
    return `${item.min_years}+ yrs`
  }

  if (item.max_years === item.min_years) {
    return `${item.max_years} yrs`
  }

  return `${item.min_years}-${item.max_years} yrs`
}

function FieldError({ errors, name }) {
  if (!errors[name]) {
    return null
  }

  return <div className="invalid-feedback d-block">{errors[name][0]}</div>
}

function AdminLookups() {
  const { hasPermission } = useAuth()
  const canManage = hasPermission('jobs.edit')

  const [type, setType] = useState('industries')
  const [items, setItems] = useState([])
  const [industries, setIndustries] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(emptyForm)
  const [formErrors, setFormErrors] = useState({})
  const [saving, setSaving] = useState(false)
  const [refreshToken, setRefreshToken] = useState(0)
  const [busyId, setBusyId] = useState(null)

  const config = TYPES.find((entry) => entry.key === type) ?? TYPES[0]

  useEffect(() => {
    let active = true

    setLoading(true)
    setError('')
    setEditing(null)

    api
      .get(`/admin/lookups/${type}`)
      .then((response) => {
        if (active) {
          setItems(response.data.data)
        }
      })
      .catch((requestError) => {
        if (active) {
          setError(getErrorMessage(requestError))
          setItems([])
        }
      })
      .finally(() => {
        if (active) {
          setLoading(false)
        }
      })

    return () => {
      active = false
    }
  }, [type, refreshToken])

  useEffect(() => {
    if (!config.hasIndustry) {
      return
    }

    let active = true

    api
      .get('/admin/lookups/industries')
      .then((response) => {
        if (active) {
          setIndustries(response.data.data)
        }
      })
      .catch(() => {
        if (active) {
          setIndustries([])
        }
      })

    return () => {
      active = false
    }
  }, [config.hasIndustry])

  const refresh = () => setRefreshToken((value) => value + 1)

  const handleChange = (event) => {
    const { name, value, type: inputType, checked } = event.target
    setForm((current) => ({ ...current, [name]: inputType === 'checkbox' ? checked : value }))
  }

  const startCreate = () => {
    setEditing('new')
    setForm(emptyForm())
    setFormErrors({})
    setError('')
    setNotice('')
  }

  const startEdit = (item) => {
    setEditing(item.id)
    setForm(formFrom(item))
    setFormErrors({})
    setError('')
    setNotice('')
  }

  const cancelForm = () => {
    setEditing(null)
    setFormErrors({})
  }

  const handleSubmit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setFormErrors({})
    setError('')

    const payload = { name: form.name.trim() }

    if (form.slug.trim() !== '') {
      payload.slug = form.slug.trim()
    }

    if (config.hasActive) {
      payload.is_active = form.is_active
    }

    if (config.hasSort) {
      payload.sort_order = form.sort_order === '' ? 0 : Number(form.sort_order)
    }

    if (config.hasIndustry) {
      payload.industry_id = form.industry_id === '' ? null : Number(form.industry_id)
    }

    if (config.hasYears) {
      payload.min_years = form.min_years === '' ? 0 : Number(form.min_years)
      payload.max_years = form.max_years === '' ? null : Number(form.max_years)
    }

    try {
      const response =
        editing === 'new'
          ? await api.post(`/admin/lookups/${type}`, payload)
          : await api.put(`/admin/lookups/${type}/${editing}`, payload)

      setNotice(response.data.message ?? 'Saved.')
      setEditing(null)
      refresh()
    } catch (requestError) {
      setFormErrors(requestError?.response?.data?.errors ?? {})
      setError(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  const handleDelete = async (item) => {
    if (!window.confirm(`Delete "${item.name}"? Linked records will lose this reference.`)) {
      return
    }

    setBusyId(item.id)
    setError('')
    setNotice('')

    try {
      await api.delete(`/admin/lookups/${type}/${item.id}`)

      if (editing === item.id) {
        setEditing(null)
      }

      setNotice('Entry deleted.')
      refresh()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusyId(null)
    }
  }

  const handleToggleActive = async (item) => {
    setBusyId(item.id)
    setError('')
    setNotice('')

    try {
      await api.put(`/admin/lookups/${type}/${item.id}`, {
        name: item.name,
        is_active: !item.is_active,
      })
      setNotice(item.is_active ? 'Entry deactivated.' : 'Entry activated.')
      refresh()
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setBusyId(null)
    }
  }

  const columnCount = 2 + (config.hasIndustry ? 1 : 0) + (config.hasYears ? 1 : 0) + (config.hasActive ? 1 : 0) + (config.hasSort ? 1 : 0)

  return (
    <div>
      <div className="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
          <h1 className="h3 fw-bold mb-1">Lookups</h1>
          <p className="text-secondary mb-0">Manage reference data used across jobs and candidate profiles.</p>
        </div>
        {canManage && (
          <button className="btn btn-primary" onClick={startCreate} type="button">
            New entry
          </button>
        )}
      </div>

      {notice && (
        <div className="alert alert-success alert-dismissible" role="alert">
          {notice}
          <button className="btn-close" onClick={() => setNotice('')} type="button" />
        </div>
      )}

      {error && (
        <div className="alert alert-danger alert-dismissible" role="alert">
          {error}
          <button className="btn-close" onClick={() => setError('')} type="button" />
        </div>
      )}

      <ul className="nav nav-pills flex-wrap gap-1 mb-4">
        {TYPES.map((entry) => (
          <li className="nav-item" key={entry.key}>
            <button
              className={`nav-link ${type === entry.key ? 'active' : ''}`}
              onClick={() => setType(entry.key)}
              type="button"
            >
              {entry.label}
            </button>
          </li>
        ))}
      </ul>

      {editing !== null && (
        <div className="card border-0 shadow-sm mb-4">
          <div className="card-body p-4">
            <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">
              {editing === 'new' ? `New ${config.label.toLowerCase().replace(/s$/, '')}` : 'Edit entry'}
            </h2>

            <form noValidate onSubmit={handleSubmit}>
              <div className="row g-3">
                <div className="col-md-4">
                  <label className="form-label fw-medium" htmlFor="lookup-name">
                    Name
                  </label>
                  <input
                    className={`form-control ${formErrors.name ? 'is-invalid' : ''}`}
                    id="lookup-name"
                    name="name"
                    onChange={handleChange}
                    required
                    value={form.name}
                  />
                  <FieldError errors={formErrors} name="name" />
                </div>

                <div className="col-md-4">
                  <label className="form-label fw-medium" htmlFor="lookup-slug">
                    Slug <span className="text-secondary fw-normal">(optional)</span>
                  </label>
                  <input
                    className={`form-control ${formErrors.slug ? 'is-invalid' : ''}`}
                    id="lookup-slug"
                    name="slug"
                    onChange={handleChange}
                    placeholder="auto-generated from name"
                    value={form.slug}
                  />
                  <FieldError errors={formErrors} name="slug" />
                </div>

                {config.hasIndustry && (
                  <div className="col-md-4">
                    <label className="form-label fw-medium" htmlFor="lookup-industry">
                      Industry
                    </label>
                    <SearchableSelect
                      id="lookup-industry"
                      isInvalid={Boolean(formErrors.industry_id)}
                      name="industry_id"
                      onChange={handleChange}
                      options={industries.map((industry) => ({ value: industry.id, label: industry.name }))}
                      placeholder="No industry"
                      value={form.industry_id}
                    />
                    <FieldError errors={formErrors} name="industry_id" />
                  </div>
                )}

                {config.hasYears && (
                  <>
                    <div className="col-md-2">
                      <label className="form-label fw-medium" htmlFor="lookup-min-years">
                        Min years
                      </label>
                      <input
                        className={`form-control ${formErrors.min_years ? 'is-invalid' : ''}`}
                        id="lookup-min-years"
                        min="0"
                        name="min_years"
                        onChange={handleChange}
                        type="number"
                        value={form.min_years}
                      />
                      <FieldError errors={formErrors} name="min_years" />
                    </div>
                    <div className="col-md-2">
                      <label className="form-label fw-medium" htmlFor="lookup-max-years">
                        Max years
                      </label>
                      <input
                        className={`form-control ${formErrors.max_years ? 'is-invalid' : ''}`}
                        id="lookup-max-years"
                        min="0"
                        name="max_years"
                        onChange={handleChange}
                        type="number"
                        value={form.max_years}
                      />
                      <FieldError errors={formErrors} name="max_years" />
                    </div>
                  </>
                )}

                {config.hasSort && (
                  <div className="col-md-2">
                    <label className="form-label fw-medium" htmlFor="lookup-sort">
                      Sort order
                    </label>
                    <input
                      className={`form-control ${formErrors.sort_order ? 'is-invalid' : ''}`}
                      id="lookup-sort"
                      min="0"
                      name="sort_order"
                      onChange={handleChange}
                      type="number"
                      value={form.sort_order}
                    />
                    <FieldError errors={formErrors} name="sort_order" />
                  </div>
                )}

                {config.hasActive && (
                  <div className="col-md-auto d-flex align-items-end">
                    <div className="form-check mb-2">
                      <input
                        checked={form.is_active}
                        className="form-check-input"
                        id="lookup-active"
                        name="is_active"
                        onChange={handleChange}
                        type="checkbox"
                      />
                      <label className="form-check-label" htmlFor="lookup-active">
                        Active
                      </label>
                    </div>
                  </div>
                )}
              </div>

              <div className="d-flex gap-2 mt-4">
                <button className="btn btn-primary" disabled={saving} type="submit">
                  {saving ? 'Saving...' : editing === 'new' ? 'Create entry' : 'Save changes'}
                </button>
                <button className="btn btn-outline-secondary" onClick={cancelForm} type="button">
                  Cancel
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      <div className="card border-0 shadow-sm">
        <div className="table-responsive">
          <table className="table table-hover align-middle mb-0">
            <thead className="table-light">
              <tr>
                <th>Name</th>
                {config.hasIndustry && <th>Industry</th>}
                {config.hasYears && <th>Years</th>}
                {config.hasActive && <th>Status</th>}
                {config.hasSort && <th>Sort</th>}
                <th className="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              {loading ? (
                <tr>
                  <td className="text-center py-5" colSpan={columnCount}>
                    <div className="spinner-border spinner-border-sm text-primary me-2" role="status" />
                    Loading entries...
                  </td>
                </tr>
              ) : items.length === 0 ? (
                <tr>
                  <td className="text-center text-secondary py-5" colSpan={columnCount}>
                    No entries yet.
                  </td>
                </tr>
              ) : (
                items.map((item) => (
                  <tr key={item.id}>
                    <td>
                      <div className="fw-semibold">{item.name}</div>
                      <div className="small text-secondary">{item.slug}</div>
                    </td>
                    {config.hasIndustry && <td className="small">{item.industry?.name ?? '—'}</td>}
                    {config.hasYears && <td className="small">{yearsLabel(item)}</td>}
                    {config.hasActive && (
                      <td>
                        <span className={`badge ${item.is_active ? 'text-bg-success' : 'text-bg-secondary'}`}>
                          {item.is_active ? 'Active' : 'Inactive'}
                        </span>
                      </td>
                    )}
                    {config.hasSort && <td className="small">{item.sort_order}</td>}
                    <td className="text-end">
                      {canManage ? (
                        <div className="d-flex flex-wrap justify-content-end gap-1">
                          <button className="btn btn-sm btn-outline-primary" onClick={() => startEdit(item)} type="button">
                            Edit
                          </button>
                          {config.hasActive && (
                            <button
                              className="btn btn-sm btn-outline-secondary"
                              disabled={busyId === item.id}
                              onClick={() => handleToggleActive(item)}
                              type="button"
                            >
                              {item.is_active ? 'Deactivate' : 'Activate'}
                            </button>
                          )}
                          <button
                            className="btn btn-sm btn-outline-danger"
                            disabled={busyId === item.id}
                            onClick={() => handleDelete(item)}
                            type="button"
                          >
                            Delete
                          </button>
                        </div>
                      ) : (
                        <span className="small text-secondary">View only</span>
                      )}
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
        {!loading && items.length > 0 && (
          <div className="card-body border-top py-3 small text-secondary">
            {items.length} entr{items.length === 1 ? 'y' : 'ies'}
          </div>
        )}
      </div>
    </div>
  )
}

export default AdminLookups
