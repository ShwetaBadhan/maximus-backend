import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import RichTextEditor from '../../components/RichTextEditor'
import SearchableSelect from '../../components/admin/SearchableSelect'
import api, { getErrorMessage } from '../../lib/api'
import { formatDateTime } from '../../lib/format'

const statusClasses = {
  draft: 'text-bg-secondary',
  scheduled: 'text-bg-info',
  published: 'text-bg-success',
  closed: 'text-bg-dark',
  archived: 'text-bg-light text-secondary border',
}

const emptyJob = {
  company_id: '',
  title: '',
  industry_id: '',
  job_category_id: '',
  employment_type_id: '',
  experience_level_id: '',
  location: '',
  city: '',
  country: '',
  description: '',
  responsibilities: '',
  requirements: '',
  benefits: '',
  salary_min: '',
  salary_max: '',
  salary_currency: 'USD',
  salary_period: 'year',
  salary_negotiable: false,
  vacancies_count: '1',
  application_deadline: '',
  required_skills: '',
  work_mode: 'onsite',
  is_featured: false,
  featured_until: '',
  meta_title: '',
  meta_description: '',
}

function toForm(job) {
  return {
    company_id: job.company_id ?? '',
    title: job.title ?? '',
    industry_id: job.industry?.id ?? '',
    job_category_id: job.job_category?.id ?? '',
    employment_type_id: job.employment_type?.id ?? '',
    experience_level_id: job.experience_level?.id ?? '',
    location: job.location ?? '',
    city: job.city ?? '',
    country: job.country ?? '',
    description: job.description_html ?? '',
    responsibilities: job.responsibilities_html ?? '',
    requirements: job.requirements_html ?? '',
    benefits: job.benefits_html ?? '',
    salary_min: job.salary_min ?? '',
    salary_max: job.salary_max ?? '',
    salary_currency: job.salary_currency ?? 'USD',
    salary_period: job.salary_period ?? 'year',
    salary_negotiable: Boolean(job.salary_negotiable),
    vacancies_count: job.vacancies_count ?? '1',
    application_deadline: job.application_deadline ?? '',
    required_skills: job.required_skills ?? '',
    work_mode: job.work_mode ?? 'onsite',
    is_featured: Boolean(job.is_featured),
    featured_until: job.featured_until ?? '',
    meta_title: job.meta_title ?? '',
    meta_description: job.meta_description ?? '',
  }
}

function idOrNull(value) {
  return value === '' || value === null ? null : Number(value)
}

function numberOrNull(value) {
  return value === '' || value === null ? null : Number(value)
}

function FieldError({ errors, name }) {
  if (!errors[name]) {
    return null
  }

  return <div className="invalid-feedback d-block">{errors[name][0]}</div>
}

function JobForm({ initial, options, job, isEdit }) {
  const navigate = useNavigate()

  const [form, setForm] = useState(() => toForm(initial))
  const [errors, setErrors] = useState({})
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)

  const handleChange = (event) => {
    const { name, value, type, checked } = event.target
    setForm((current) => ({ ...current, [name]: type === 'checkbox' ? checked : value }))
  }

  const handleRichText = (field) => (html) => {
    setForm((current) => ({ ...current, [field]: html }))
  }

  const handleSubmit = async (event) => {
    event.preventDefault()
    setErrors({})
    setError('')
    setSaving(true)

    const payload = {
      ...form,
      company_id: idOrNull(form.company_id),
      industry_id: idOrNull(form.industry_id),
      job_category_id: idOrNull(form.job_category_id),
      employment_type_id: idOrNull(form.employment_type_id),
      experience_level_id: idOrNull(form.experience_level_id),
      city: form.city === '' ? null : form.city,
      country: form.country === '' ? null : form.country,
      benefits: form.benefits === '' ? null : form.benefits,
      salary_min: numberOrNull(form.salary_min),
      salary_max: numberOrNull(form.salary_max),
      vacancies_count: form.vacancies_count === '' ? 1 : Number(form.vacancies_count),
      application_deadline: form.application_deadline === '' ? null : form.application_deadline,
      featured_until: form.is_featured && form.featured_until !== '' ? form.featured_until : null,
      meta_title: form.meta_title === '' ? null : form.meta_title,
      meta_description: form.meta_description === '' ? null : form.meta_description,
    }

    try {
      const response = isEdit
        ? await api.put(`/admin/jobs/${job.id}`, payload)
        : await api.post('/admin/jobs', payload)

      navigate('/admin/jobs', {
        state: { message: response.data.message ?? 'Job saved.' },
      })
    } catch (requestError) {
      setErrors(requestError?.response?.data?.errors ?? {})
      setError(getErrorMessage(requestError))
      window.scrollTo({ top: 0, behavior: 'smooth' })
    } finally {
      setSaving(false)
    }
  }

  return (
    <form noValidate onSubmit={handleSubmit}>
      <div className="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
          <Link className="small text-decoration-none" to="/admin/jobs">
            Back to jobs
          </Link>
          <h1 className="h3 fw-bold mb-1 mt-2">{isEdit ? 'Edit job' : 'New job'}</h1>
          {isEdit && (
            <p className="text-secondary mb-0">
              Status: <span className="text-capitalize">{job.status}</span> · /jobs/{job.slug}
            </p>
          )}
        </div>
        <div className="d-flex gap-2">
          <Link className="btn btn-outline-secondary" to="/admin/jobs">
            Cancel
          </Link>
          <button className="btn btn-primary" disabled={saving} type="submit">
            {saving ? 'Saving...' : isEdit ? 'Save changes' : 'Create draft'}
          </button>
        </div>
      </div>

      {error && (
        <div className="alert alert-danger" role="alert">
          {error}
        </div>
      )}

      <div className="row g-4">
        <div className="col-xl-8">
          <div className="card border-0 shadow-sm mb-4">
            <div className="card-body p-4">
              <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Basics</h2>

              <div className="mb-3">
                <label className="form-label fw-medium" htmlFor="title">
                  Job title
                </label>
                <input
                  className={`form-control ${errors.title ? 'is-invalid' : ''}`}
                  id="title"
                  name="title"
                  onChange={handleChange}
                  required
                  value={form.title}
                />
                <FieldError errors={errors} name="title" />
              </div>

              <div className="mb-3">
                <label className="form-label fw-medium" htmlFor="company_id">
                  Hiring company <span className="text-danger">*</span>
                </label>
                <SearchableSelect
                  id="company_id"
                  isInvalid={Boolean(errors.company_id)}
                  name="company_id"
                  onChange={handleChange}
                  options={options.companies.map((company) => ({ value: company.id, label: `${company.company_id} | ${company.name}` }))}
                  placeholder="Select an active company"
                  required
                  value={form.company_id}
                />
                <FieldError errors={errors} name="company_id" />
              </div>

              <div className="row g-3">
                <div className="col-md-6">
                  <label className="form-label fw-medium" htmlFor="job_category_id">
                    Category
                  </label>
                  <SearchableSelect
                    id="job_category_id"
                    isInvalid={Boolean(errors.job_category_id)}
                    name="job_category_id"
                    onChange={handleChange}
                    options={options.categories.map((category) => ({ value: category.id, label: category.name }))}
                    placeholder="Select category"
                    required
                    value={form.job_category_id}
                  />
                  <FieldError errors={errors} name="job_category_id" />
                </div>

                <div className="col-md-6">
                  <label className="form-label fw-medium" htmlFor="industry_id">
                    Industry
                  </label>
                  <SearchableSelect
                    id="industry_id"
                    isInvalid={Boolean(errors.industry_id)}
                    name="industry_id"
                    onChange={handleChange}
                    options={options.industries.map((industry) => ({ value: industry.id, label: industry.name }))}
                    placeholder="No industry"
                    value={form.industry_id}
                  />
                  <FieldError errors={errors} name="industry_id" />
                </div>

                <div className="col-md-6">
                  <label className="form-label fw-medium" htmlFor="employment_type_id">
                    Employment type
                  </label>
                  <SearchableSelect
                    id="employment_type_id"
                    isInvalid={Boolean(errors.employment_type_id)}
                    name="employment_type_id"
                    onChange={handleChange}
                    options={options.employmentTypes.map((type) => ({ value: type.id, label: type.name }))}
                    placeholder="Select type"
                    required
                    value={form.employment_type_id}
                  />
                  <FieldError errors={errors} name="employment_type_id" />
                </div>

                <div className="col-md-6">
                  <label className="form-label fw-medium" htmlFor="experience_level_id">
                    Experience level
                  </label>
                  <SearchableSelect
                    id="experience_level_id"
                    isInvalid={Boolean(errors.experience_level_id)}
                    name="experience_level_id"
                    onChange={handleChange}
                    options={options.experienceLevels.map((level) => ({ value: level.id, label: level.name }))}
                    placeholder="Any level"
                    value={form.experience_level_id}
                  />
                  <FieldError errors={errors} name="experience_level_id" />
                </div>
              </div>
            </div>
          </div>

          <div className="card border-0 shadow-sm mb-4">
            <div className="card-body p-4">
              <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Location</h2>

              <div className="row g-3">
                <div className="col-12">
                  <label className="form-label fw-medium" htmlFor="location">
                    Display location
                  </label>
                  <input
                    className={`form-control ${errors.location ? 'is-invalid' : ''}`}
                    id="location"
                    name="location"
                    onChange={handleChange}
                    placeholder="e.g. Dubai, UAE"
                    required
                    value={form.location}
                  />
                  <FieldError errors={errors} name="location" />
                </div>
                <div className="col-md-6">
                  <label className="form-label fw-medium" htmlFor="city">
                    City
                  </label>
                  <input className="form-control" id="city" name="city" onChange={handleChange} value={form.city} />
                </div>
                <div className="col-md-6">
                  <label className="form-label fw-medium" htmlFor="country">
                    Country
                  </label>
                  <input className="form-control" id="country" name="country" onChange={handleChange} value={form.country} />
                </div>
                <div className="col-md-6">
                  <label className="form-label fw-medium" htmlFor="work_mode">Work mode</label>
                  <select className={`form-select ${errors.work_mode ? 'is-invalid' : ''}`} id="work_mode" name="work_mode" onChange={handleChange} value={form.work_mode}>
                    <option value="onsite">On-site</option>
                    <option value="remote">Remote</option>
                    <option value="hybrid">Hybrid</option>
                  </select>
                  <FieldError errors={errors} name="work_mode" />
                </div>
              </div>
            </div>
          </div>

          <div className="card border-0 shadow-sm mb-4">
            <div className="card-body p-4">
              <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Content</h2>

              {[
                ['description', 'Description'],
                ['responsibilities', 'Responsibilities'],
                ['requirements', 'Requirements'],
                ['benefits', 'Benefits'],
              ].map(([field, label]) => (
                <div className="mb-4" key={field}>
                  <label className="form-label fw-medium d-block">{label}</label>
                  <RichTextEditor
                    initialValue={form[field]}
                    onChange={handleRichText(field)}
                    placeholder={`Write the ${label.toLowerCase()}...`}
                  />
                  <FieldError errors={errors} name={field} />
                </div>
              ))}

              <div>
                <label className="form-label fw-medium" htmlFor="required_skills">Required skills</label>
                <input
                  className="form-control"
                  id="required_skills"
                  name="required_skills"
                  onChange={handleChange}
                  placeholder="PHP, Laravel, MySQL"
                  value={form.required_skills}
                />
                <div className="form-text">Separate skills with commas.</div>
                <FieldError errors={errors} name="required_skills" />
              </div>
            </div>
          </div>

          {isEdit && job?.status_history?.length > 0 && (
            <div className="card border-0 shadow-sm">
              <div className="card-body p-4">
                <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Activity</h2>

                <ul className="list-unstyled mb-0">
                  {job.status_history.map((history) => (
                    <li className="d-flex gap-3 pb-3" key={history.id}>
                      <span className={`badge align-self-start ${statusClasses[history.to_status] ?? 'text-bg-secondary'}`}>
                        {history.to_status}
                      </span>
                      <div>
                        <div className="small fw-medium">{history.note ?? 'Status changed.'}</div>
                        <div className="small text-secondary">
                          {formatDateTime(history.created_at)} · {history.changed_by_name ?? 'System'}
                        </div>
                      </div>
                    </li>
                  ))}
                </ul>
              </div>
            </div>
          )}
        </div>

        <div className="col-xl-4">
          <div className="card border-0 shadow-sm mb-4">
            <div className="card-body p-4">
              <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Compensation</h2>

              <div className="row g-3">
                <div className="col-6">
                  <label className="form-label fw-medium" htmlFor="salary_min">
                    Minimum
                  </label>
                  <input
                    className={`form-control ${errors.salary_min ? 'is-invalid' : ''}`}
                    id="salary_min"
                    min="0"
                    name="salary_min"
                    onChange={handleChange}
                    type="number"
                    value={form.salary_min}
                  />
                  <FieldError errors={errors} name="salary_min" />
                </div>
                <div className="col-6">
                  <label className="form-label fw-medium" htmlFor="salary_max">
                    Maximum
                  </label>
                  <input
                    className={`form-control ${errors.salary_max ? 'is-invalid' : ''}`}
                    id="salary_max"
                    min="0"
                    name="salary_max"
                    onChange={handleChange}
                    type="number"
                    value={form.salary_max}
                  />
                  <FieldError errors={errors} name="salary_max" />
                </div>
                <div className="col-6">
                  <label className="form-label fw-medium" htmlFor="salary_currency">
                    Currency
                  </label>
                  <select
                    className="form-select"
                    id="salary_currency"
                    name="salary_currency"
                    onChange={handleChange}
                    value={form.salary_currency}
                  >
                    <option value="USD">USD</option>
                    <option value="EUR">EUR</option>
                    <option value="GBP">GBP</option>
                    <option value="AED">AED</option>
                    <option value="SAR">SAR</option>
                  </select>
                </div>
                <div className="col-6">
                  <label className="form-label fw-medium" htmlFor="salary_period">
                    Period
                  </label>
                  <select
                    className="form-select"
                    id="salary_period"
                    name="salary_period"
                    onChange={handleChange}
                    value={form.salary_period}
                  >
                    <option value="year">Per year</option>
                    <option value="month">Per month</option>
                    <option value="hour">Per hour</option>
                  </select>
                </div>
              </div>

              <div className="form-check mt-3">
                <input
                  checked={form.salary_negotiable}
                  className="form-check-input"
                  id="salary_negotiable"
                  name="salary_negotiable"
                  onChange={handleChange}
                  type="checkbox"
                />
                <label className="form-check-label" htmlFor="salary_negotiable">
                  Salary is negotiable
                </label>
              </div>
            </div>
          </div>

          <div className="card border-0 shadow-sm mb-4">
            <div className="card-body p-4">
              <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">Details</h2>

              <div className="mb-3">
                <label className="form-label fw-medium" htmlFor="vacancies_count">
                  Vacancies
                </label>
                <input
                  className={`form-control ${errors.vacancies_count ? 'is-invalid' : ''}`}
                  id="vacancies_count"
                  min="1"
                  name="vacancies_count"
                  onChange={handleChange}
                  type="number"
                  value={form.vacancies_count}
                />
                <FieldError errors={errors} name="vacancies_count" />
              </div>

              <div className="mb-3">
                <label className="form-label fw-medium" htmlFor="application_deadline">
                  Application deadline
                </label>
                <input
                  className={`form-control ${errors.application_deadline ? 'is-invalid' : ''}`}
                  id="application_deadline"
                  name="application_deadline"
                  onChange={handleChange}
                  type="date"
                  value={form.application_deadline}
                />
                <FieldError errors={errors} name="application_deadline" />
              </div>

              <div className="form-check mb-2">
                <input
                  checked={form.is_featured}
                  className="form-check-input"
                  id="is_featured"
                  name="is_featured"
                  onChange={handleChange}
                  type="checkbox"
                />
                <label className="form-check-label" htmlFor="is_featured">
                  Feature this job
                </label>
              </div>

              {form.is_featured && (
                <div>
                  <label className="form-label fw-medium" htmlFor="featured_until">
                    Featured until (optional)
                  </label>
                  <input
                    className={`form-control ${errors.featured_until ? 'is-invalid' : ''}`}
                    id="featured_until"
                    name="featured_until"
                    onChange={handleChange}
                    type="date"
                    value={form.featured_until}
                  />
                  <FieldError errors={errors} name="featured_until" />
                </div>
              )}
            </div>
          </div>

          <div className="card border-0 shadow-sm">
            <div className="card-body p-4">
              <h2 className="h6 text-uppercase text-secondary fw-semibold mb-3">SEO</h2>

              <div className="mb-3">
                <label className="form-label fw-medium" htmlFor="meta_title">
                  Meta title
                </label>
                <input
                  className="form-control"
                  id="meta_title"
                  maxLength="255"
                  name="meta_title"
                  onChange={handleChange}
                  value={form.meta_title}
                />
                <FieldError errors={errors} name="meta_title" />
              </div>

              <div>
                <label className="form-label fw-medium" htmlFor="meta_description">
                  Meta description
                </label>
                <textarea
                  className="form-control"
                  id="meta_description"
                  maxLength="500"
                  name="meta_description"
                  onChange={handleChange}
                  rows="3"
                  value={form.meta_description}
                />
                <FieldError errors={errors} name="meta_description" />
              </div>
            </div>
          </div>
        </div>
      </div>
    </form>
  )
}

function AdminJobForm() {
  const { id } = useParams()
  const isEdit = Boolean(id)

  const [options, setOptions] = useState(null)
  const [initial, setInitial] = useState(null)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true

    setOptions(null)
    setInitial(null)
    setError('')

    const requests = [
      api.get('/admin/companies/options?active_only=1'),
      api.get('/industries'),
      api.get('/job-categories'),
      api.get('/employment-types'),
      api.get('/experience-levels'),
    ]

    if (isEdit) {
      requests.push(api.get(`/admin/jobs/${id}`))
    }

    Promise.all(requests)
      .then((responses) => {
        if (!active) {
          return
        }

        setOptions({
          companies: responses[0].data.data ?? [],
          industries: responses[1].data.data,
          categories: responses[2].data.data,
          employmentTypes: responses[3].data.data,
          experienceLevels: responses[4].data.data,
        })

        setInitial(isEdit ? responses[5].data.data : emptyJob)
      })
      .catch((requestError) => {
        if (active) {
          setError(getErrorMessage(requestError))
        }
      })

    return () => {
      active = false
    }
  }, [id, isEdit])

  if (error) {
    return (
      <div className="alert alert-danger" role="alert">
        {error}
      </div>
    )
  }

  if (!options || !initial) {
    return (
      <div className="d-flex justify-content-center py-5">
        <div className="spinner-border text-primary" role="status">
          <span className="visually-hidden">Loading...</span>
        </div>
      </div>
    )
  }

  return (
    <JobForm
      initial={initial}
      isEdit={isEdit}
      job={isEdit ? initial : null}
      key={id ?? 'new'}
      options={options}
    />
  )
}

export default AdminJobForm
