import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import JobCard from '../components/JobCard'
import { useAuth } from '../context/AuthContext'
import api from '../lib/api'

const steps = [
  {
    title: 'Create your profile',
    body: 'Tell us about your experience, skills and the roles you are looking for.',
  },
  {
    title: 'Discover opportunities',
    body: 'Browse curated roles from trusted employers and save the ones you like.',
  },
  {
    title: 'Apply with confidence',
    body: 'Submit your CV and cover letter in a few clicks, then track every application.',
  },
]

function Home() {
  const { isAuthenticated } = useAuth()
  const navigate = useNavigate()

  const [search, setSearch] = useState({ keyword: '', location: '' })
  const [latestJobs, setLatestJobs] = useState([])

  useEffect(() => {
    let active = true

    api
      .get('/jobs?per_page=3&sort=latest')
      .then((response) => {
        if (active) {
          setLatestJobs(response.data.data)
        }
      })
      .catch(() => {
        if (active) {
          setLatestJobs([])
        }
      })

    return () => {
      active = false
    }
  }, [])

  const handleSearch = (event) => {
    event.preventDefault()

    const params = new URLSearchParams()

    if (search.keyword.trim() !== '') {
      params.set('keyword', search.keyword.trim())
    }

    if (search.location.trim() !== '') {
      params.set('location', search.location.trim())
    }

    navigate(`/jobs${params.toString() ? `?${params.toString()}` : ''}`)
  }

  return (
    <>
      <section className="hero py-5">
        <div className="container py-5">
          <div className="row align-items-center g-5">
            <div className="col-lg-7">
              <span className="badge text-bg-light text-dark mb-3 px-3 py-2 fw-semibold">
                Careers built around you
              </span>
              <h1 className="display-5 fw-bold mb-3">
                Find work that <span className="text-accent">moves you forward</span>
              </h1>
              <p className="lead mb-4">
                Maximus brings together ambitious candidates and trusted employers. Build your profile,
                explore hand-picked roles and apply with confidence.
              </p>

              <form className="bg-white rounded-3 p-2 shadow-sm mb-4" onSubmit={handleSearch}>
                <div className="row g-2">
                  <div className="col-md-5">
                    <label className="visually-hidden" htmlFor="home-keyword">
                      Keyword
                    </label>
                    <input
                      className="form-control border-0"
                      id="home-keyword"
                      onChange={(event) => setSearch((current) => ({ ...current, keyword: event.target.value }))}
                      placeholder="Job title or skill"
                      type="search"
                      value={search.keyword}
                    />
                  </div>
                  <div className="col-md-4">
                    <label className="visually-hidden" htmlFor="home-location">
                      Location
                    </label>
                    <input
                      className="form-control border-0"
                      id="home-location"
                      onChange={(event) => setSearch((current) => ({ ...current, location: event.target.value }))}
                      placeholder="City or country"
                      type="text"
                      value={search.location}
                    />
                  </div>
                  <div className="col-md-3 d-grid">
                    <button className="btn btn-primary" type="submit">
                      Search jobs
                    </button>
                  </div>
                </div>
              </form>

              <div className="d-flex flex-wrap gap-3">
                <Link className="btn btn-accent px-4" to="/jobs">
                  Browse all jobs
                </Link>
                {isAuthenticated ? (
                  <Link className="btn btn-outline-light px-4" to="/dashboard">
                    Go to dashboard
                  </Link>
                ) : (
                  <Link className="btn btn-outline-light px-4" to="/register">
                    Create account
                  </Link>
                )}
              </div>
            </div>
            <div className="col-lg-5">
              <div className="bg-white text-dark rounded-4 shadow-lg p-4">
                <h2 className="h5 fw-bold mb-3">Why Maximus?</h2>
                <ul className="list-unstyled d-grid gap-3 mb-0">
                  <li className="d-flex gap-3">
                    <span className="step-badge">1</span>
                    <span>Verified employers and genuine opportunities.</span>
                  </li>
                  <li className="d-flex gap-3">
                    <span className="step-badge">2</span>
                    <span>One profile, unlimited applications.</span>
                  </li>
                  <li className="d-flex gap-3">
                    <span className="step-badge">3</span>
                    <span>Real-time application updates.</span>
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </section>

      {latestJobs.length > 0 && (
        <section className="py-5">
          <div className="container">
            <div className="d-flex justify-content-between align-items-end mb-4">
              <div>
                <h2 className="fw-bold mb-1">Latest opportunities</h2>
                <p className="text-secondary mb-0">Fresh roles added by our recruitment team.</p>
              </div>
              <Link className="btn btn-outline-primary" to="/jobs">
                View all
              </Link>
            </div>
            <div className="row g-4">
              {latestJobs.map((job) => (
                <div className="col-md-6 col-lg-4" key={job.id}>
                  <JobCard job={job} />
                </div>
              ))}
            </div>
          </div>
        </section>
      )}

      <section className="py-5 bg-brand-soft">
        <div className="container py-4">
          <div className="text-center mb-5">
            <h2 className="fw-bold">How it works</h2>
            <p className="text-secondary mb-0">Three simple steps from first visit to first interview.</p>
          </div>
          <div className="row g-4">
            {steps.map((step, index) => (
              <div className="col-md-4" key={step.title}>
                <div className="card h-100 border-0 shadow-sm">
                  <div className="card-body p-4">
                    <span className="step-badge mb-3">{index + 1}</span>
                    <h3 className="h5 fw-semibold">{step.title}</h3>
                    <p className="text-secondary mb-0">{step.body}</p>
                  </div>
                </div>
              </div>
            ))}
          </div>
        </div>
      </section>
    </>
  )
}

export default Home
