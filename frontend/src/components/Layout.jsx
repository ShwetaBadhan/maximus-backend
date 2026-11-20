import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'

function Layout() {
  const { user, isAuthenticated, logout } = useAuth()
  const navigate = useNavigate()

  const handleLogout = async () => {
    await logout()
    navigate('/login')
  }

  return (
    <div className="d-flex flex-column min-vh-100">
      <nav className="navbar navbar-expand-lg bg-white border-bottom py-3">
        <div className="container">
          <Link className="navbar-brand d-flex align-items-center gap-2 fw-bold" to="/home">
            <span className="brand-mark">M</span>
            <span>Maximus</span>
          </Link>

          <div className="d-flex align-items-center gap-3">
            <NavLink
              className={({ isActive }) =>
                `text-decoration-none fw-medium ${isActive ? 'text-primary-brand' : 'text-secondary'}`
              }
              to="/home"
              end
            >
              Home
            </NavLink>

            <NavLink
              className={({ isActive }) =>
                `text-decoration-none fw-medium ${isActive ? 'text-primary-brand' : 'text-secondary'}`
              }
              to="/jobs"
            >
              Find jobs
            </NavLink>

            {isAuthenticated ? (
              <>
                <NavLink
                  className={({ isActive }) =>
                    `text-decoration-none fw-medium ${isActive ? 'text-primary-brand' : 'text-secondary'}`
                  }
                  to="/applications"
                >
                  My applications
                </NavLink>
                <NavLink
                  className={({ isActive }) =>
                    `text-decoration-none fw-medium ${isActive ? 'text-primary-brand' : 'text-secondary'}`
                  }
                  to="/dashboard"
                >
                  Dashboard
                </NavLink>
                <span className="text-secondary d-none d-md-inline small">{user?.name}</span>
                <button className="btn btn-outline-secondary btn-sm" type="button" onClick={handleLogout}>
                  Sign out
                </button>
              </>
            ) : (
              <>
                <NavLink className="text-decoration-none fw-medium text-secondary" to="/login">
                  Sign in
                </NavLink>
                <Link className="btn btn-primary btn-sm px-3" to="/register">
                  Create account
                </Link>
              </>
            )}
          </div>
        </div>
      </nav>

      <main className="flex-grow-1">
        <Outlet />
      </main>

      <footer className="site-footer py-4 mt-auto">
        <div className="container d-flex flex-column flex-md-row justify-content-between gap-3">
          <div>
            <div className="fw-semibold text-white mb-1">Maximus</div>
            <div className="small">Connecting talent with opportunity.</div>
          </div>
          <div className="d-flex gap-4 small align-items-center">
            <Link to="/home">Home</Link>
            <Link to="/login">Sign in</Link>
            <Link to="/register">Create account</Link>
          </div>
        </div>
      </footer>
    </div>
  )
}

export default Layout
