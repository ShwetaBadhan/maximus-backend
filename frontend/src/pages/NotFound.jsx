import { Link } from 'react-router-dom'

function NotFound() {
  return (
    <div className="auth-shell">
      <div className="text-center">
        <p className="display-1 fw-bold text-primary-brand mb-0">404</p>
        <h1 className="h3 fw-bold mb-2">Page not found</h1>
        <p className="text-secondary mb-4">The page you are looking for does not exist or has moved.</p>
        <Link className="btn btn-primary px-4" to="/home">
          Back to home
        </Link>
      </div>
    </div>
  )
}

export default NotFound
