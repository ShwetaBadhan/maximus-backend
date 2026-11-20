import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import Alert from '../../components/admin/Alert'
import PageHeader from '../../components/admin/PageHeader'
import SearchableSelect from '../../components/admin/SearchableSelect'
import LoadingBlock from '../../components/admin/LoadingBlock'
import api, { getErrorMessage } from '../../lib/api'

const emptyEducation = { institution: '', qualification: '', field_of_study: '', start_date: '', end_date: '', is_current: false, grade: '', description: '' }
const emptyExperience = { company_name: '', job_title: '', employment_type_id: '', location: '', start_date: '', end_date: '', is_current: false, description: '' }
const emptyCertification = { name: '', issuing_organization: '', issue_date: '', expiry_date: '', credential_id: '', credential_url: '' }
const emptyLanguage = { language: '', proficiency: 'professional' }

const initialState = {
  name: '',
  email: '',
  phone: '',
  password: '',
  account_status: 'active',
  professional_category_id: '',
  headline: '',
  summary: '',
  date_of_birth: '',
  gender: '',
  address_line: '',
  city: '',
  region: '',
  country: '',
  location: '',
  expected_salary: '',
  salary_currency: 'USD',
  salary_period: 'year',
  availability: '',
  skillsText: '',
  educations: [],
  experiences: [],
  certifications: [],
  languages: [],
  preferences: {
    job_category_id: '',
    employment_type_id: '',
    preferred_location: '',
    preferred_locations: '',
    preferred_job_category_ids: '',
    preferred_employment_type_ids: '',
    minimum_salary: '',
    salary_currency: 'USD',
    salary_period: 'year',
    is_open_to_relocate: false,
    availability: '',
  },
}

function Section({ title, description, children, actions }) {
  return (
    <section className="admin-form-section">
      <div className="d-flex justify-content-between align-items-start gap-3 mb-3">
        <div>
          <h2 className="h6 fw-bold mb-1">{title}</h2>
          {description && <p className="small text-secondary mb-0">{description}</p>}
        </div>
        {actions}
      </div>
      {children}
    </section>
  )
}

function AdminCandidateForm() {
  const { id } = useParams()
  const navigate = useNavigate()
  const isEdit = Boolean(id)
  const [form, setForm] = useState(initialState)
  const [categories, setCategories] = useState([])
  const [employmentTypes, setEmploymentTypes] = useState([])
  const [loading, setLoading] = useState(isEdit)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')

  useEffect(() => {
    Promise.all([
      api.get('/job-categories').then((response) => response.data.data ?? []).catch(() => []),
      api.get('/employment-types').then((response) => response.data.data ?? []).catch(() => []),
    ]).then(([categoryData, typeData]) => {
      setCategories(categoryData)
      setEmploymentTypes(typeData)
    })
  }, [])

  useEffect(() => {
    if (!isEdit) {
      setForm(initialState)
      setLoading(false)
      return
    }

    let active = true
    setLoading(true)

    api
      .get(`/admin/candidates/${id}`)
      .then((response) => {
        if (!active) return
        const candidate = response.data.data
        const preferences = candidate.job_preferences ?? initialState.preferences

        setForm({
          ...initialState,
          name: candidate.name ?? '',
          email: candidate.email ?? '',
          phone: candidate.phone ?? '',
          password: '',
          account_status: candidate.account_status ?? 'active',
          professional_category_id: candidate.professional_category_id ?? '',
          headline: candidate.headline ?? '',
          summary: candidate.summary ?? '',
          date_of_birth: candidate.date_of_birth ?? '',
          gender: candidate.gender ?? '',
          address_line: candidate.address_line ?? '',
          city: candidate.city ?? '',
          region: candidate.region ?? '',
          country: candidate.country ?? '',
          location: candidate.location ?? '',
          expected_salary: candidate.expected_salary ?? '',
          salary_currency: candidate.salary_currency ?? 'USD',
          salary_period: candidate.salary_period ?? 'year',
          availability: candidate.availability ?? '',
          skillsText: (candidate.skills ?? []).map((skill) => skill.name).join(', '),
          educations: candidate.educations ?? [],
          experiences: (candidate.experiences ?? []).map((experience) => ({ ...experience, employment_type_id: experience.employment_type_id ?? '' })),
          certifications: candidate.certifications ?? [],
          languages: candidate.languages ?? [],
          preferences: {
            ...initialState.preferences,
            ...preferences,
            preferred_locations: Array.isArray(preferences?.preferred_locations) ? preferences.preferred_locations.join(', ') : '',
            preferred_job_category_ids: Array.isArray(preferences?.preferred_job_category_ids) ? preferences.preferred_job_category_ids.join(', ') : '',
            preferred_employment_type_ids: Array.isArray(preferences?.preferred_employment_type_ids) ? preferences.preferred_employment_type_ids.join(', ') : '',
          },
        })
      })
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => {
      active = false
    }
  }, [id, isEdit])

  const update = (key, value) => setForm((current) => ({ ...current, [key]: value }))
  const updatePreference = (key, value) => setForm((current) => ({ ...current, preferences: { ...current.preferences, [key]: value } }))

  const updateRow = (collection, index, key, value) => {
    setForm((current) => ({
      ...current,
      [collection]: current[collection].map((row, rowIndex) => (rowIndex === index ? { ...row, [key]: value } : row)),
    }))
  }

  const addRow = (collection, row) => setForm((current) => ({ ...current, [collection]: [...current[collection], { ...row }] }))
  const removeRow = (collection, index) =>
    setForm((current) => ({ ...current, [collection]: current[collection].filter((_, rowIndex) => rowIndex !== index) }))

  const handleSubmit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setError('')

    const skills = form.skillsText
      .split(',')
      .map((value) => value.trim())
      .filter(Boolean)
      .filter((value, index, list) => list.indexOf(value) === index)
      .map((name) => ({ name, proficiency: 'intermediate' }))

    const payload = {
      ...form,
      skills,
      preferences: {
        ...form.preferences,
        preferred_locations: form.preferences.preferred_locations
          ? form.preferences.preferred_locations.split(',').map((value) => value.trim()).filter(Boolean)
          : null,
        preferred_job_category_ids: form.preferences.preferred_job_category_ids
          ? form.preferences.preferred_job_category_ids.split(',').map((value) => Number(value.trim())).filter(Boolean)
          : null,
        preferred_employment_type_ids: form.preferences.preferred_employment_type_ids
          ? form.preferences.preferred_employment_type_ids.split(',').map((value) => Number(value.trim())).filter(Boolean)
          : null,
      },
    }

    delete payload.skillsText

    if (!payload.password) {
      delete payload.password
    }

    try {
      const response = isEdit
        ? await api.put(`/admin/candidates/${id}`, payload)
        : await api.post('/admin/candidates', payload)

      const candidate = response.data.data
      navigate(`/admin/candidates/${candidate.id}`, { state: { message: response.data.message } })
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  if (loading) return <LoadingBlock label="Loading candidate..." />

  return (
    <div>
      <PageHeader
        actions={
          <>
            <Link className="btn btn-outline-secondary" to={isEdit ? `/admin/candidates/${id}` : '/admin/candidates'}>
              Cancel
            </Link>
            <button className="btn btn-primary" disabled={saving} form="candidate-form" type="submit">
              {saving ? 'Saving...' : isEdit ? 'Save changes' : 'Create candidate'}
            </button>
          </>
        }
        eyebrow="Candidates"
        subtitle={isEdit ? 'Update the candidate account, profile and job preferences.' : 'Create a candidate account and build their profile.'}
        title={isEdit ? 'Edit candidate' : 'New candidate'}
      />

      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <form id="candidate-form" onSubmit={handleSubmit}>
        <Section title="Account details" description="Sign-in details and contact information.">
          <div className="row g-3">
            <div className="col-md-6">
              <label className="form-label">Full name *</label>
              <input className="form-control" onChange={(event) => update('name', event.target.value)} required value={form.name} />
            </div>
            <div className="col-md-6">
              <label className="form-label">Email *</label>
              <input className="form-control" onChange={(event) => update('email', event.target.value)} required type="email" value={form.email} />
            </div>
            <div className="col-md-4">
              <label className="form-label">Phone</label>
              <input className="form-control" onChange={(event) => update('phone', event.target.value)} value={form.phone} />
            </div>
            <div className="col-md-4">
              <label className="form-label">Password {isEdit ? '(leave blank to keep)' : '(optional)'}</label>
              <input className="form-control" onChange={(event) => update('password', event.target.value)} type="password" value={form.password} />
            </div>
            <div className="col-md-4">
              <label className="form-label">Account status</label>
              <select className="form-select" onChange={(event) => update('account_status', event.target.value)} value={form.account_status}>
                <option value="active">Active</option>
                <option value="suspended">Suspended</option>
              </select>
            </div>
          </div>
        </Section>

        <Section title="Professional profile">
          <div className="row g-3">
            <div className="col-md-8">
              <label className="form-label">Headline</label>
              <input className="form-control" maxLength="160" onChange={(event) => update('headline', event.target.value)} placeholder="Senior product designer with 8 years experience" value={form.headline} />
            </div>
            <div className="col-md-4">
              <label className="form-label">Professional category</label>
              <SearchableSelect
                onChange={(event) => update('professional_category_id', event.target.value)}
                options={categories.map((category) => ({ value: category.id, label: category.name }))}
                placeholder="Uncategorised"
                value={form.professional_category_id}
              />
            </div>
            <div className="col-12">
              <label className="form-label">Professional summary</label>
              <textarea className="form-control" onChange={(event) => update('summary', event.target.value)} rows="4" value={form.summary} />
            </div>
            <div className="col-md-4">
              <label className="form-label">Date of birth</label>
              <input className="form-control" onChange={(event) => update('date_of_birth', event.target.value)} type="date" value={form.date_of_birth} />
            </div>
            <div className="col-md-4">
              <label className="form-label">Gender</label>
              <input className="form-control" onChange={(event) => update('gender', event.target.value)} value={form.gender} />
            </div>
            <div className="col-md-4">
              <label className="form-label">Availability</label>
              <select className="form-select" onChange={(event) => update('availability', event.target.value)} value={form.availability}>
                <option value="">Not set</option>
                <option value="immediately">Immediately</option>
                <option value="2_weeks">2 weeks</option>
                <option value="1_month">1 month</option>
                <option value="2_months">2 months</option>
                <option value="3_months">3 months</option>
                <option value="flexible">Flexible</option>
              </select>
            </div>
            <div className="col-md-4">
              <label className="form-label">City</label>
              <input className="form-control" onChange={(event) => update('city', event.target.value)} value={form.city} />
            </div>
            <div className="col-md-4">
              <label className="form-label">Region / state</label>
              <input className="form-control" onChange={(event) => update('region', event.target.value)} value={form.region} />
            </div>
            <div className="col-md-4">
              <label className="form-label">Country</label>
              <input className="form-control" onChange={(event) => update('country', event.target.value)} value={form.country} />
            </div>
            <div className="col-md-6">
              <label className="form-label">Location (display)</label>
              <input className="form-control" onChange={(event) => update('location', event.target.value)} value={form.location} />
            </div>
            <div className="col-md-6">
              <label className="form-label">Address</label>
              <input className="form-control" onChange={(event) => update('address_line', event.target.value)} value={form.address_line} />
            </div>
            <div className="col-md-4">
              <label className="form-label">Expected salary</label>
              <input className="form-control" min="0" onChange={(event) => update('expected_salary', event.target.value)} type="number" value={form.expected_salary} />
            </div>
            <div className="col-md-4">
              <label className="form-label">Currency</label>
              <input className="form-control" maxLength="3" onChange={(event) => update('salary_currency', event.target.value.toUpperCase())} value={form.salary_currency} />
            </div>
            <div className="col-md-4">
              <label className="form-label">Salary period</label>
              <select className="form-select" onChange={(event) => update('salary_period', event.target.value)} value={form.salary_period}>
                <option value="year">Per year</option>
                <option value="month">Per month</option>
                <option value="hour">Per hour</option>
              </select>
            </div>
            <div className="col-12">
              <label className="form-label">Skills</label>
              <input className="form-control" onChange={(event) => update('skillsText', event.target.value)} placeholder="React, TypeScript, Product design" value={form.skillsText} />
              <div className="form-text">Separate skills with commas. New skills are created automatically.</div>
            </div>
          </div>
        </Section>

        <Section
          actions={<button className="btn btn-sm btn-outline-primary" onClick={() => addRow('experiences', emptyExperience)} type="button">Add experience</button>}
          description="Most recent first."
          title="Work experience"
        >
          {form.experiences.length === 0 && <p className="small text-secondary mb-0">No work experience added.</p>}
          {form.experiences.map((experience, index) => (
            <div className="admin-repeat-row" key={`experience-${index}`}>
              <div className="d-flex justify-content-end mb-2">
                <button className="btn btn-sm btn-outline-danger" onClick={() => removeRow('experiences', index)} type="button">Remove</button>
              </div>
              <div className="row g-2">
                <div className="col-md-4"><label className="form-label small">Company</label><input className="form-control" onChange={(event) => updateRow('experiences', index, 'company_name', event.target.value)} value={experience.company_name} /></div>
                <div className="col-md-4"><label className="form-label small">Job title</label><input className="form-control" onChange={(event) => updateRow('experiences', index, 'job_title', event.target.value)} value={experience.job_title} /></div>
                <div className="col-md-4"><label className="form-label small">Employment type</label><SearchableSelect onChange={(event) => updateRow('experiences', index, 'employment_type_id', event.target.value)} options={employmentTypes.map((type) => ({ value: type.id, label: type.name }))} placeholder="Not set" value={experience.employment_type_id ?? ''} /></div>
                <div className="col-md-4"><label className="form-label small">Location</label><input className="form-control" onChange={(event) => updateRow('experiences', index, 'location', event.target.value)} value={experience.location ?? ''} /></div>
                <div className="col-md-4"><label className="form-label small">Start date</label><input className="form-control" onChange={(event) => updateRow('experiences', index, 'start_date', event.target.value)} type="date" value={experience.start_date ?? ''} /></div>
                <div className="col-md-4"><label className="form-label small">End date</label><input className="form-control" disabled={experience.is_current} onChange={(event) => updateRow('experiences', index, 'end_date', event.target.value)} type="date" value={experience.end_date ?? ''} /></div>
                <div className="col-12"><label className="form-label small">Description</label><textarea className="form-control" onChange={(event) => updateRow('experiences', index, 'description', event.target.value)} rows="2" value={experience.description ?? ''} /></div>
                <div className="col-12"><div className="form-check"><input checked={experience.is_current} className="form-check-input" id={`exp-current-${index}`} onChange={(event) => updateRow('experiences', index, 'is_current', event.target.checked)} type="checkbox" /><label className="form-check-label small" htmlFor={`exp-current-${index}`}>I currently work here</label></div></div>
              </div>
            </div>
          ))}
        </Section>

        <Section
          actions={<button className="btn btn-sm btn-outline-primary" onClick={() => addRow('educations', emptyEducation)} type="button">Add education</button>}
          title="Education"
        >
          {form.educations.length === 0 && <p className="small text-secondary mb-0">No education added.</p>}
          {form.educations.map((education, index) => (
            <div className="admin-repeat-row" key={`education-${index}`}>
              <div className="d-flex justify-content-end mb-2"><button className="btn btn-sm btn-outline-danger" onClick={() => removeRow('educations', index)} type="button">Remove</button></div>
              <div className="row g-2">
                <div className="col-md-4"><label className="form-label small">Institution</label><input className="form-control" onChange={(event) => updateRow('educations', index, 'institution', event.target.value)} value={education.institution} /></div>
                <div className="col-md-4"><label className="form-label small">Qualification</label><input className="form-control" onChange={(event) => updateRow('educations', index, 'qualification', event.target.value)} value={education.qualification} /></div>
                <div className="col-md-4"><label className="form-label small">Field of study</label><input className="form-control" onChange={(event) => updateRow('educations', index, 'field_of_study', event.target.value)} value={education.field_of_study ?? ''} /></div>
                <div className="col-md-4"><label className="form-label small">Start date</label><input className="form-control" onChange={(event) => updateRow('educations', index, 'start_date', event.target.value)} type="date" value={education.start_date ?? ''} /></div>
                <div className="col-md-4"><label className="form-label small">End date</label><input className="form-control" disabled={education.is_current} onChange={(event) => updateRow('educations', index, 'end_date', event.target.value)} type="date" value={education.end_date ?? ''} /></div>
                <div className="col-md-4"><label className="form-label small">Grade</label><input className="form-control" onChange={(event) => updateRow('educations', index, 'grade', event.target.value)} value={education.grade ?? ''} /></div>
                <div className="col-12"><div className="form-check"><input checked={education.is_current} className="form-check-input" id={`edu-current-${index}`} onChange={(event) => updateRow('educations', index, 'is_current', event.target.checked)} type="checkbox" /><label className="form-check-label small" htmlFor={`edu-current-${index}`}>Currently studying here</label></div></div>
              </div>
            </div>
          ))}
        </Section>

        <Section
          actions={<button className="btn btn-sm btn-outline-primary" onClick={() => addRow('certifications', emptyCertification)} type="button">Add certification</button>}
          title="Certifications"
        >
          {form.certifications.length === 0 && <p className="small text-secondary mb-0">No certifications added.</p>}
          {form.certifications.map((certification, index) => (
            <div className="admin-repeat-row" key={`certification-${index}`}>
              <div className="d-flex justify-content-end mb-2"><button className="btn btn-sm btn-outline-danger" onClick={() => removeRow('certifications', index)} type="button">Remove</button></div>
              <div className="row g-2">
                <div className="col-md-4"><label className="form-label small">Name</label><input className="form-control" onChange={(event) => updateRow('certifications', index, 'name', event.target.value)} value={certification.name} /></div>
                <div className="col-md-4"><label className="form-label small">Issuer</label><input className="form-control" onChange={(event) => updateRow('certifications', index, 'issuing_organization', event.target.value)} value={certification.issuing_organization ?? ''} /></div>
                <div className="col-md-4"><label className="form-label small">Credential ID</label><input className="form-control" onChange={(event) => updateRow('certifications', index, 'credential_id', event.target.value)} value={certification.credential_id ?? ''} /></div>
                <div className="col-md-4"><label className="form-label small">Issue date</label><input className="form-control" onChange={(event) => updateRow('certifications', index, 'issue_date', event.target.value)} type="date" value={certification.issue_date ?? ''} /></div>
                <div className="col-md-4"><label className="form-label small">Expiry date</label><input className="form-control" onChange={(event) => updateRow('certifications', index, 'expiry_date', event.target.value)} type="date" value={certification.expiry_date ?? ''} /></div>
                <div className="col-md-4"><label className="form-label small">Credential URL</label><input className="form-control" onChange={(event) => updateRow('certifications', index, 'credential_url', event.target.value)} value={certification.credential_url ?? ''} /></div>
              </div>
            </div>
          ))}
        </Section>

        <Section
          actions={<button className="btn btn-sm btn-outline-primary" onClick={() => addRow('languages', emptyLanguage)} type="button">Add language</button>}
          title="Languages"
        >
          {form.languages.length === 0 && <p className="small text-secondary mb-0">No languages added.</p>}
          {form.languages.map((language, index) => (
            <div className="row g-2 align-items-end mb-2" key={`language-${index}`}>
              <div className="col-md-5"><label className="form-label small">Language</label><input className="form-control" onChange={(event) => updateRow('languages', index, 'language', event.target.value)} value={language.language} /></div>
              <div className="col-md-5"><label className="form-label small">Proficiency</label><select className="form-select" onChange={(event) => updateRow('languages', index, 'proficiency', event.target.value)} value={language.proficiency}><option value="basic">Basic</option><option value="conversational">Conversational</option><option value="professional">Professional</option><option value="fluent">Fluent</option><option value="native">Native</option></select></div>
              <div className="col-md-2 d-grid"><button className="btn btn-outline-danger" onClick={() => removeRow('languages', index)} type="button">Remove</button></div>
            </div>
          ))}
        </Section>

        <Section description="Used to match the candidate with suitable vacancies." title="Job preferences">
          <div className="row g-3">
            <div className="col-md-4"><label className="form-label">Preferred category</label><SearchableSelect onChange={(event) => updatePreference('job_category_id', event.target.value)} options={categories.map((category) => ({ value: category.id, label: category.name }))} placeholder="Any" value={form.preferences.job_category_id ?? ''} /></div>
            <div className="col-md-4"><label className="form-label">Preferred employment type</label><SearchableSelect onChange={(event) => updatePreference('employment_type_id', event.target.value)} options={employmentTypes.map((type) => ({ value: type.id, label: type.name }))} placeholder="Any" value={form.preferences.employment_type_id ?? ''} /></div>
            <div className="col-md-4"><label className="form-label">Preferred location</label><input className="form-control" onChange={(event) => updatePreference('preferred_location', event.target.value)} value={form.preferences.preferred_location ?? ''} /></div>
            <div className="col-md-6"><label className="form-label">Other locations</label><input className="form-control" onChange={(event) => updatePreference('preferred_locations', event.target.value)} placeholder="Dubai, Abu Dhabi" value={form.preferences.preferred_locations ?? ''} /></div>
            <div className="col-md-6"><label className="form-label">Preferred category IDs</label><input className="form-control" onChange={(event) => updatePreference('preferred_job_category_ids', event.target.value)} placeholder="1, 3, 5" value={form.preferences.preferred_job_category_ids ?? ''} /></div>
            <div className="col-md-4"><label className="form-label">Minimum salary</label><input className="form-control" min="0" onChange={(event) => updatePreference('minimum_salary', event.target.value)} type="number" value={form.preferences.minimum_salary ?? ''} /></div>
            <div className="col-md-2"><label className="form-label">Currency</label><input className="form-control" maxLength="3" onChange={(event) => updatePreference('salary_currency', event.target.value.toUpperCase())} value={form.preferences.salary_currency ?? 'USD'} /></div>
            <div className="col-md-3"><label className="form-label">Period</label><select className="form-select" onChange={(event) => updatePreference('salary_period', event.target.value)} value={form.preferences.salary_period ?? 'year'}><option value="year">Per year</option><option value="month">Per month</option><option value="hour">Per hour</option></select></div>
            <div className="col-md-3"><label className="form-label">Availability</label><select className="form-select" onChange={(event) => updatePreference('availability', event.target.value)} value={form.preferences.availability ?? ''}><option value="">Not set</option><option value="immediately">Immediately</option><option value="2_weeks">2 weeks</option><option value="1_month">1 month</option><option value="2_months">2 months</option><option value="3_months">3 months</option><option value="flexible">Flexible</option></select></div>
            <div className="col-12"><div className="form-check"><input checked={Boolean(form.preferences.is_open_to_relocate)} className="form-check-input" id="relocate" onChange={(event) => updatePreference('is_open_to_relocate', event.target.checked)} type="checkbox" /><label className="form-check-label" htmlFor="relocate">Open to relocating</label></div></div>
          </div>
        </Section>

        <div className="d-flex justify-content-end gap-2 mt-3">
          <Link className="btn btn-outline-secondary" to={isEdit ? `/admin/candidates/${id}` : '/admin/candidates'}>Cancel</Link>
          <button className="btn btn-primary" disabled={saving} type="submit">{saving ? 'Saving...' : isEdit ? 'Save changes' : 'Create candidate'}</button>
        </div>
      </form>
    </div>
  )
}

export default AdminCandidateForm
