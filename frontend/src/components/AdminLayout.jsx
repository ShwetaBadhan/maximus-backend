import { useMemo, useState } from 'react'
import { Link, NavLink, Outlet, useLocation } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'

function NavIcon({ name }) {
  const paths = {
    dashboard: 'M3 3h7v7H3V3zm11 0h7v4h-7V3zM3 14h7v7H3v-7zm11-4h7v11h-7V10z',
    companies: 'M3 21h18M5 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16M15 9h4a2 2 0 0 1 2 2v10M8 7h4M8 11h4M8 15h4',
    jobs: 'M9 5V3h6v2h4a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h4zm2 0h2V4h-2v1z',
    candidates: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm-7 8a7 7 0 0 1 14 0H5z',
    applications: 'M6 2h9l5 5v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zm8 1v5h5M8 13h8M8 17h5',
    interviews: 'M8 2v3M16 2v3M3 9h18M5 4h14a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z',
    lookups: 'M4 6h16M4 12h16M4 18h10',
    users: 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm7 10v-1a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v1h14zm2-9a3 3 0 1 0 0-6m3 9v1h2v-1a4 4 0 0 0-3-3.87',
    roles: 'M12 2l8 4v6c0 5-3.4 8.6-8 10-4.6-1.4-8-5-8-10V6l8-4zm0 5v6l3 2',
    permissions: 'M7 11V8a5 5 0 0 1 10 0v3m-9 0h8a2 2 0 0 1 2 2v7H6v-7a2 2 0 0 1 2-2z',
    cms: 'M4 4h16v16H4V4zm4 4h8M8 12h8M8 16h5',
    communications: 'M3 5h18v14H3V5zm0 0 9 7 9-7',
    email_logs: 'M4 4h16v16H4V4zm3 4h10M7 12h10M7 16h6',
    reports: 'M4 20V10m5 10V4m5 16v-7m5 7V7',
    settings: 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm7-3a7 7 0 0 0-.1-1l2-1.6-2-3.4-2.4 1a7 7 0 0 0-1.8-1L14 3h-4l-.4 2.6a7 7 0 0 0-1.8 1l-2.4-1-2 3.4L3.1 11a7 7 0 0 0 0 2l-2 1.6 2 3.4 2.4-1a7 7 0 0 0 1.8 1L10 21h4l.4-2.6a7 7 0 0 0 1.8-1l2.4 1 2-3.4-2.1-1.6c.1-.3.1-.7.1-1z',
  }

  return (
    <svg aria-hidden="true" className="admin-nav-icon" fill="none" viewBox="0 0 24 24">
      <path d={paths[name] ?? paths.dashboard} stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.7" />
    </svg>
  )
}

const NAV_GROUPS = [
  {
    label: 'Overview',
    items: [{ to: '/admin/dashboard', label: 'Dashboard', icon: 'dashboard', permissions: ['dashboard.view'] }],
  },
  {
    label: 'Recruitment',
    items: [
      { to: '/admin/companies', label: 'Companies', icon: 'companies', permissions: ['companies.view', 'companies.create', 'companies.edit'] },
      { to: '/admin/jobs', label: 'Jobs', icon: 'jobs', permissions: ['jobs.view', 'jobs.manage'] },
      { to: '/admin/candidates', label: 'Candidates', icon: 'candidates', permissions: ['candidates.view', 'candidates.manage'] },
      { to: '/admin/applications', label: 'Applications', icon: 'applications', permissions: ['applications.view', 'applications.manage'] },
      { to: '/admin/interviews', label: 'Interviews', icon: 'interviews', permissions: ['interviews.view', 'interviews.manage'] },
      { to: '/admin/lookups', label: 'Lookups', icon: 'lookups', permissions: ['jobs.view', 'jobs.manage'] },
    ],
  },
  {
    label: 'People & Access',
    items: [
      { to: '/admin/users', label: 'Users', icon: 'users', permissions: ['users.view', 'admins.manage'] },
      { to: '/admin/roles', label: 'Roles', icon: 'roles', permissions: ['roles.view', 'admins.manage'] },
      { to: '/admin/permissions', label: 'Permissions', icon: 'permissions', permissions: ['permissions.view', 'admins.manage'] },
    ],
  },
  {
    label: 'Content',
    items: [
      { to: '/admin/cms', label: 'Content', icon: 'cms', permissions: ['cms.view', 'cms.manage'] },
      { to: '/admin/communications', label: 'Communications', icon: 'communications', permissions: ['communications.view', 'communications.send'] },
      { to: '/admin/email-templates', label: 'Email Templates', icon: 'communications', permissions: ['email_templates.view', 'email_templates.manage'] },
      { to: '/admin/email-logs', label: 'Email Logs', icon: 'email_logs', permissions: ['email_logs.view'] },
    ],
  },
  {
    label: 'Insights',
    items: [{ to: '/admin/reports', label: 'Reports', icon: 'reports', permissions: ['reports.view'] }],
  },
  {
    label: 'System',
    items: [
      { to: '/admin/settings', label: 'Settings', icon: 'settings', permissions: ['settings.view', 'settings.manage'] },
      { to: '/admin/audit-logs', label: 'Audit Logs', icon: 'reports', permissions: ['settings.view', 'settings.manage'] },
    ],
  },
]

function AdminLayout() {
  const { user, logout, hasPermission } = useAuth()
  const location = useLocation()
  const [sidebarOpen, setSidebarOpen] = useState(false)

  const visibleGroups = useMemo(
    () =>
      NAV_GROUPS.map((group) => ({
        ...group,
        items: group.items.filter((item) => hasPermission(item.permissions)),
      })).filter((group) => group.items.length > 0),
    [hasPermission],
  )

  const activeItem = visibleGroups.flatMap((group) => group.items).find((item) =>
    location.pathname.startsWith(item.to),
  )

  const initials = (user?.name ?? 'A')
    .split(' ')
    .map((part) => part[0])
    .join('')
    .slice(0, 2)
    .toUpperCase()

  const handleLogout = async () => {
    await logout()
    window.location.replace(new URL('login', document.baseURI).href)
  }

  return (
    <div className="admin-shell">
      {sidebarOpen && <button className="admin-sidebar-backdrop" onClick={() => setSidebarOpen(false)} type="button" aria-label="Close menu" />}

      <aside className={`admin-sidebar ${sidebarOpen ? 'is-open' : ''}`}>
        <div className="admin-sidebar-brand">
          <Link className="d-flex align-items-center gap-2 text-white text-decoration-none" to="/admin/dashboard">
            <span className="brand-mark">M</span>
            <span>
              <span className="d-block fw-bold lh-1">Maximus</span>
              <span className="small text-white-50">Recruitment Console</span>
            </span>
          </Link>
          <button className="btn btn-sm btn-outline-light d-lg-none" onClick={() => setSidebarOpen(false)} type="button">
            Close
          </button>
        </div>

        <nav className="admin-sidebar-nav">
          {visibleGroups.map((group) => (
            <div className="admin-nav-group" key={group.label}>
              <div className="admin-nav-heading">{group.label}</div>
              {group.items.map((item) => (
                <NavLink className="admin-nav-link" key={item.to} onClick={() => setSidebarOpen(false)} to={item.to}>
                  <NavIcon name={item.icon} />
                  <span>{item.label}</span>
                </NavLink>
              ))}
            </div>
          ))}
        </nav>

        <div className="admin-sidebar-footer">
          <Link className="btn btn-outline-light btn-sm" to="/home">
            View public site
          </Link>
          <button className="btn btn-outline-light btn-sm" onClick={handleLogout} type="button">
            Sign out
          </button>
        </div>
      </aside>

      <div className="admin-main">
        <header className="admin-topbar">
          <div className="d-flex align-items-center gap-3">
            <button className="btn btn-outline-secondary btn-sm d-lg-none" onClick={() => setSidebarOpen(true)} type="button">
              Menu
            </button>
            <div>
              <div className="admin-eyebrow">Administration</div>
              <div className="fw-semibold">{activeItem?.label ?? 'Dashboard'}</div>
            </div>
          </div>

          <div className="d-flex align-items-center gap-3">
            <div className="text-end d-none d-sm-block">
              <div className="fw-semibold small">{user?.name}</div>
              <div className="small text-secondary">{user?.email}</div>
            </div>
            <div className="admin-avatar" title={user?.name}>
              {initials}
            </div>
          </div>
        </header>

        <main className="admin-content">
          <Outlet />
        </main>
      </div>
    </div>
  )
}

export default AdminLayout
