import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import MultiSelect from '../../components/admin/MultiSelect'
import api, { getErrorMessage } from '../../lib/api'

const emptyCompany = {
  name: '',
  industry_ids: [],
  website: '',
  email: '',
  contact_number: '',
  address: '',
  short_introduction: '',
  status: 'active',
}

function wordCount(value) {
  return value.trim() === '' ? 0 : value.trim().split(/\s+/).length
}

function FieldError({ errors, name }) {
  if (!errors[name]) return null
  return <div className="invalid-feedback d-block">{errors[name][0]}</div>
}

function AdminCompanyForm() {
  const { id } = useParams()
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const [form, setForm] = useState(emptyCompany)
  const [industries, setIndustries] = useState([])
  const [logo, setLogo] = useState(null)
  const [logoUrl, setLogoUrl] = useState('')
  const [errors, setErrors] = useState({})
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)
  const [loading, setLoading] = useState(isEdit)

  useEffect(() => {
    let active = true
    api.get('/industries').then((response) => {
      if (active) setIndustries(response.data.data ?? [])
    }).catch(() => {
      if (active) setIndustries([])
    })

    if (isEdit) {
      api.get(`/admin/companies/${id}`).then((response) => {
        if (!active) return
        const company = response.data.data
        setForm({
          name: company.name ?? '',
          industry_ids: (company.industries ?? []).map((industry) => industry.id),
          website: company.website ?? '',
          email: company.email ?? '',
          contact_number: company.contact_number ?? '',
          address: company.address ?? '',
          short_introduction: company.short_introduction ?? '',
          status: company.status ?? 'active',
        })
        setLogoUrl(company.logo_url ?? '')
      }).catch((requestError) => {
        if (active) setError(getErrorMessage(requestError))
      }).finally(() => {
        if (active) setLoading(false)
      })
    }

    return () => {
      active = false
    }
  }, [id, isEdit])

  const update = (field, value) => setForm((current) => ({ ...current, [field]: value }))

  const handleSubmit = async (event) => {
    event.preventDefault()
    setErrors({})
    setError('')
    setSaving(true)

    const payload = new FormData()
    Object.entries(form).forEach(([key, value]) => {
      if (key === 'industry_ids') {
        payload.append('industry_ids_present', '1')
        value.forEach((industryId) => payload.append('industry_ids[]', industryId))
        return
      }

      if (value !== '' && value !== null && value !== undefined) payload.append(key, value)
    })
    if (logo) payload.append('logo', logo)

    try {
      const response = isEdit
        ? await api.post(`/admin/companies/${id}/update`, payload)
        : await api.post('/admin/companies', payload)

      navigate('/admin/companies', {
        state: { message: response.data.message ?? 'Company saved.' },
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
          <Link className="small text-decoration-none" to="/admin/companies">Back to companies</Link>
          <h1 className="h3 fw-bold mb-1 mt-2">{isEdit ? 'Edit company' : 'New company'}</h1>
        </div>
        <div className="d-flex gap-2">
          <Link className="btn btn-outline-secondary" to="/admin/companies">Cancel</Link>
          <button className="btn btn-primary" disabled={saving} type="submit">
            {saving ? 'Saving...' : isEdit ? 'Save changes' : 'Create company'}
          </button>
        </div>
      </div>

      {error && <div className="alert alert-danger" role="alert">{error}</div>}

      <div className="admin-page-card p-4">
        <div className="row g-4">
          <div className="col-md-8">
            <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Company details</h2>
            <div className="row g-3">
              <div className="col-md-8">
                <label className="form-label fw-medium" htmlFor="name">Company name *</label>
                <input className={`form-control ${errors.name ? 'is-invalid' : ''}`} id="name" onChange={(event) => update('name', event.target.value)} required value={form.name} />
                <FieldError errors={errors} name="name" />
              </div>
              <div className="col-md-4">
                <label className="form-label fw-medium" htmlFor="status">Status</label>
                <select className="form-select" id="status" onChange={(event) => update('status', event.target.value)} value={form.status}>
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
              </div>
              <div className="col-md-12">
                <label className="form-label fw-medium" htmlFor="industry_ids">Industries</label>
                <MultiSelect
                  error={Boolean(errors.industry_ids)}
                  id="industry_ids"
                  onChange={(value) => update('industry_ids', value)}
                  options={industries.map((industry) => ({ value: industry.id, label: industry.name }))}
                  placeholder="Select industries"
                  value={form.industry_ids}
                />
                <FieldError errors={errors} name="industry_ids" />
              </div>
              <div className="col-md-6">
                <label className="form-label fw-medium" htmlFor="email">Contact email</label>
                <input className={`form-control ${errors.email ? 'is-invalid' : ''}`} id="email" onChange={(event) => update('email', event.target.value)} type="email" value={form.email} />
                <FieldError errors={errors} name="email" />
              </div>
              <div className="col-md-6">
                <label className="form-label fw-medium" htmlFor="contact_number">Contact number</label>
                <input className="form-control" id="contact_number" onChange={(event) => update('contact_number', event.target.value)} value={form.contact_number} />
              </div>
              <div className="col-12">
                <label className="form-label fw-medium" htmlFor="website">Website</label>
                <input className={`form-control ${errors.website ? 'is-invalid' : ''}`} id="website" onChange={(event) => update('website', event.target.value)} value={form.website} />
                <FieldError errors={errors} name="website" />
              </div>
              <div className="col-12">
                <label className="form-label fw-medium" htmlFor="address">Address</label>
                <textarea className="form-control" id="address" onChange={(event) => update('address', event.target.value)} rows="2" value={form.address} />
              </div>
              <div className="col-12">
                <label className="form-label fw-medium" htmlFor="short_introduction">Short introduction</label>
                <textarea
                  className={`form-control ${errors.short_introduction ? 'is-invalid' : ''}`}
                  id="short_introduction"
                  maxLength="5000"
                  onChange={(event) => update('short_introduction', event.target.value)}
                  rows="5"
                  value={form.short_introduction}
                />
                <div className="form-text d-flex justify-content-between">
                  <span>Shown on public job listings.</span>
                  <span className={wordCount(form.short_introduction) > 250 ? 'text-danger' : ''}>
                    {wordCount(form.short_introduction)} / 250 words
                  </span>
                </div>
                <FieldError errors={errors} name="short_introduction" />
              </div>
            </div>
          </div>

          <div className="col-md-4">
            <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Logo</h2>
            {logoUrl && (
              <div className="mb-3">
                <img alt="Company logo preview" className="img-fluid rounded border bg-white p-2" src={logoUrl} style={{ maxHeight: 140 }} />
              </div>
            )}
            <input
              accept="image/jpeg,image/png,image/webp"
              className={`form-control ${errors.logo ? 'is-invalid' : ''}`}
              onChange={(event) => setLogo(event.target.files?.[0] ?? null)}
              type="file"
            />
            <div className="form-text">JPG, PNG or WEBP up to 2 MB.</div>
            <FieldError errors={errors} name="logo" />
          </div>
        </div>
      </div>
    </form>
  )
}

export default AdminCompanyForm
