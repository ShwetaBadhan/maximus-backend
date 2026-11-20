import { useCallback, useEffect, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import JobCard from '../components/JobCard'
import Pagination from '../components/Pagination'
import api, { getErrorMessage } from '../lib/api'

const filterKeys = [
  'keyword',
  'location',
  'job_category_id',
  'employment_type_id',
  'experience_level_id',
  'salary_min',
  'sort',
]

function formFromParams(params) {
  return filterKeys.reduce(
    (form, key) => ({ ...form, [key]: params.get(key) ?? '' }),
    { sort: params.get('sort') ?? 'latest' },
  )
}

function Jobs() {
  const [searchParams, setSearchParams] = useSearchParams()

  const [form, setForm] = useState(() => formFromParams(searchParams))
  const [jobs, setJobs] = useState([])
  const [meta, setMeta] = useState(null)
  const [facets, setFacets] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true

    api
      .get('/jobs/facets')
      .then((response) => {
        if (active) {
          setFacets(response.data.data)
        }
      })
      .catch(() => {
        if (active) {
          setFacets(null)
        }
      })

    return () => {
      active = false
    }
  }, [])

  useEffect(() => {
    setForm(formFromParams(searchParams))
  }, [searchParams])

  useEffect(() => {
    let active = true
    setLoading(true)
    setError('')

    api
      .get(`/jobs?${searchParams.toString()}`)
      .then((response) => {
        if (active) {
          setJobs(response.data.data)
          setMeta(response.data.meta)
        }
      })
      .catch((requestError) => {
        if (active) {
          setError(getErrorMessage(requestError))
          setJobs([])
          setMeta(null)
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
  }, [searchParams])

  const handleChange = (event) => {
    const { name, value } = event.target
    setForm((current) => ({ ...current, [name]: value }))
  }

  const handleSubmit = (event) => {
    event.preventDefault()

    const next = new URLSearchParams()

    filterKeys.forEach((key) => {
      const value = form[key]

      if (value !== '' && !(key === 'sort' && value === 'latest')) {
        next.set(key, value)
      }
    })

    setSearchParams(next)
  }

  const handlePageChange = useCallback(
    (page) => {
      if (!meta || page < 1 || page > meta.last_page) {
        return
      }

      const next = new URLSearchParams(searchParams)

      if (page === 1) {
        next.delete('page')
      } else {
        next.set('page', String(page))
      }

      setSearchParams(next)
      window.scrollTo({ top: 0, behavior: 'smooth' })
    },
    [meta, searchParams, setSearchParams],
  )

  const clearFilters = () => {
    setForm(formFromParams(new URLSearchParams()))
    setSearchParams(new URLSearchParams())
  }

  const hasFilters = filterKeys.some((key) => searchParams.has(key))

  return (
    <div className="bg-brand-soft py-5 min-vh-100">
      <div className="container py-3">
        <div className="mb-4">
          <h1 className="h2 fw-bold mb-1">Find your next role</h1>
          <p className="text-secondary mb-0">
            {meta ? `${meta.total} open ${meta.total === 1 ? 'position' : 'positions'}` : 'Search open positions'}
          </p>
        </div>

        <div className="row g-4">
          <aside className="col-lg-4 col-xl-3">
            <form className="card border-0 shadow-sm" onSubmit={handleSubmit}>
              <div className="card-body p-4">
                <div className="d-flex justify-content-between align-items-center mb-3">
                  <h2 className="h6 text-uppercase text-secondary fw-semibold mb-0">Filters</h2>
                  {hasFilters && (
                    <button className="btn btn-link btn-sm p-0" onClick={clearFilters} type="button">
                      Clear
                    </button>
                  )}
                </div>

                <div className="mb-3">
                  <label className="form-label fw-medium" htmlFor="keyword">
                    Keyword
                  </label>
                  <input
                    className="form-control"
                    id="keyword"
                    name="keyword"
                    onChange={handleChange}
                    placeholder="Job title or skill"
                    type="search"
                    value={form.keyword}
                  />
                </div>

                <div className="mb-3">
                  <label className="form-label fw-medium" htmlFor="location">
                    Location
                  </label>
                  <input
                    className="form-control"
                    id="location"
                    name="location"
                    onChange={handleChange}
                    placeholder="City or country"
                    type="text"
                    value={form.location}
                  />
                </div>

                <div className="mb-3">
                  <label className="form-label fw-medium" htmlFor="job_category_id">
                    Category
                  </label>
                  <select
                    className="form-select"
                    id="job_category_id"
                    name="job_category_id"
                    onChange={handleChange}
                    value={form.job_category_id}
                  >
                    <option value="">All categories</option>
                    {(facets?.job_categories ?? []).map((category) => (
                      <option key={category.id} value={category.id}>
                        {category.name} ({category.count})
                      </option>
                    ))}
                  </select>
                </div>

                <div className="mb-3">
                  <label className="form-label fw-medium" htmlFor="employment_type_id">
                    Employment type
                  </label>
                  <select
                    className="form-select"
                    id="employment_type_id"
                    name="employment_type_id"
                    onChange={handleChange}
                    value={form.employment_type_id}
                  >
                    <option value="">Any type</option>
                    {(facets?.employment_types ?? []).map((type) => (
                      <option key={type.id} value={type.id}>
                        {type.name} ({type.count})
                      </option>
                    ))}
                  </select>
                </div>

                <div className="mb-3">
                  <label className="form-label fw-medium" htmlFor="experience_level_id">
                    Experience level
                  </label>
                  <select
                    className="form-select"
                    id="experience_level_id"
                    name="experience_level_id"
                    onChange={handleChange}
                    value={form.experience_level_id}
                  >
                    <option value="">Any level</option>
                    {(facets?.experience_levels ?? []).map((level) => (
                      <option key={level.id} value={level.id}>
                        {level.name} ({level.count})
                      </option>
                    ))}
                  </select>
                </div>

                <div className="mb-3">
                  <label className="form-label fw-medium" htmlFor="salary_min">
                    Minimum salary
                  </label>
                  <input
                    className="form-control"
                    id="salary_min"
                    min="0"
                    name="salary_min"
                    onChange={handleChange}
                    placeholder="e.g. 5000"
                    type="number"
                    value={form.salary_min}
                  />
                </div>

                <div className="mb-4">
                  <label className="form-label fw-medium" htmlFor="sort">
                    Sort by
                  </label>
                  <select
                    className="form-select"
                    id="sort"
                    name="sort"
                    onChange={handleChange}
                    value={form.sort}
                  >
                    <option value="latest">Latest</option>
                    <option value="salary_high">Highest salary</option>
                    <option value="salary_low">Lowest salary</option>
                    <option value="deadline">Closing soon</option>
                  </select>
                </div>

                <button className="btn btn-primary w-100" type="submit">
                  Apply filters
                </button>
              </div>
            </form>
          </aside>

          <div className="col-lg-8 col-xl-9">
            {error && (
              <div className="alert alert-danger" role="alert">
                {error}
              </div>
            )}

            {loading ? (
              <div className="d-flex justify-content-center py-5">
                <div className="spinner-border text-primary" role="status">
                  <span className="visually-hidden">Loading jobs...</span>
                </div>
              </div>
            ) : jobs.length === 0 ? (
              <div className="card border-0 shadow-sm">
                <div className="card-body p-5 text-center">
                  <h2 className="h4 fw-semibold">No jobs match your filters</h2>
                  <p className="text-secondary mb-4">
                    Try a different keyword or widen your search to see more opportunities.
                  </p>
                  <button className="btn btn-outline-primary" onClick={clearFilters} type="button">
                    Clear filters
                  </button>
                </div>
              </div>
            ) : (
              <>
                <div className="row g-4">
                  {jobs.map((job) => (
                    <div className="col-md-6" key={job.id}>
                      <JobCard job={job} />
                    </div>
                  ))}
                </div>

                <Pagination meta={meta} onPageChange={handlePageChange} />
              </>
            )}
          </div>
        </div>
      </div>
    </div>
  )
}

export default Jobs
