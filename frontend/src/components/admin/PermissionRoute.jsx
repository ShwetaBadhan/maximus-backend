import { Navigate } from 'react-router-dom'
import { useAuth } from '../../context/AuthContext'

const FALLBACKS = [
  ['dashboard.view', '/admin/dashboard'],
  [['companies.view', 'companies.create', 'companies.edit'], '/admin/companies'],
  [['jobs.view', 'jobs.manage'], '/admin/jobs'],
  [['candidates.view', 'candidates.manage'], '/admin/candidates'],
  [['applications.view', 'applications.manage'], '/admin/applications'],
  [['interviews.view', 'interviews.manage'], '/admin/interviews'],
  [['users.view', 'admins.manage'], '/admin/users'],
  [['roles.view', 'admins.manage'], '/admin/roles'],
  [['permissions.view', 'admins.manage'], '/admin/permissions'],
  [['cms.view', 'cms.manage'], '/admin/cms'],
  [['communications.view', 'communications.send'], '/admin/communications'],
  [['email_templates.view', 'email_templates.manage'], '/admin/email-templates'],
  ['email_logs.view', '/admin/email-logs'],
  ['reports.view', '/admin/reports'],
  [['settings.view', 'settings.manage'], '/admin/settings'],
]

export default function PermissionRoute({ permission, children }) {
  const { hasPermission } = useAuth()

  if (!hasPermission(permission)) {
    const fallback = FALLBACKS.find(([granted]) => hasPermission(granted))?.[1] ?? '/home'
    return <Navigate replace to={fallback} />
  }

  return children
}
