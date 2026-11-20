import { lazy, Suspense } from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import Layout from './components/Layout'
import ProtectedRoute from './components/ProtectedRoute'
import PermissionRoute from './components/admin/PermissionRoute'
import ApplicationDetail from './pages/ApplicationDetail'
import Dashboard from './pages/Dashboard'
import ForgotPassword from './pages/ForgotPassword'
import Home from './pages/Home'
import JobDetail from './pages/JobDetail'
import Jobs from './pages/Jobs'
import Login from './pages/Login'
import MyApplications from './pages/MyApplications'
import NotFound from './pages/NotFound'
import Register from './pages/Register'
import ResetPassword from './pages/ResetPassword'
import VerifyEmail from './pages/VerifyEmail'

const AdminLayout = lazy(() => import('./components/AdminLayout'))
const AdminRoute = lazy(() => import('./components/AdminRoute'))
const AdminApplicationDetail = lazy(() => import('./pages/Admin/AdminApplicationDetail'))
const AdminApplicationForm = lazy(() => import('./pages/Admin/AdminApplicationForm'))
const AdminApplications = lazy(() => import('./pages/Admin/AdminApplications'))
const AdminAuditLogs = lazy(() => import('./pages/Admin/AdminAuditLogs'))
const AdminCandidateDetail = lazy(() => import('./pages/Admin/AdminCandidateDetail'))
const AdminCandidateForm = lazy(() => import('./pages/Admin/AdminCandidateForm'))
const AdminCandidates = lazy(() => import('./pages/Admin/AdminCandidates'))
const AdminCompanies = lazy(() => import('./pages/Admin/AdminCompanies'))
const AdminCompanyDetail = lazy(() => import('./pages/Admin/AdminCompanyDetail'))
const AdminCompanyForm = lazy(() => import('./pages/Admin/AdminCompanyForm'))
const AdminCms = lazy(() => import('./pages/Admin/AdminCms'))
const AdminCommunications = lazy(() => import('./pages/Admin/AdminCommunications'))
const AdminDashboard = lazy(() => import('./pages/Admin/AdminDashboard'))
const AdminEmailLogs = lazy(() => import('./pages/Admin/AdminEmailLogs'))
const AdminEmailTemplateForm = lazy(() => import('./pages/Admin/AdminEmailTemplateForm'))
const AdminEmailTemplates = lazy(() => import('./pages/Admin/AdminEmailTemplates'))
const AdminInterviewForm = lazy(() => import('./pages/Admin/AdminInterviewForm'))
const AdminInterviewImport = lazy(() => import('./pages/Admin/AdminInterviewImport'))
const AdminInterviews = lazy(() => import('./pages/Admin/AdminInterviews'))
const AdminJobForm = lazy(() => import('./pages/Admin/AdminJobForm'))
const AdminJobs = lazy(() => import('./pages/Admin/AdminJobs'))
const AdminLookups = lazy(() => import('./pages/Admin/AdminLookups'))
const AdminPermissions = lazy(() => import('./pages/Admin/AdminPermissions'))
const AdminReports = lazy(() => import('./pages/Admin/AdminReports'))
const AdminRoles = lazy(() => import('./pages/Admin/AdminRoles'))
const AdminSettings = lazy(() => import('./pages/Admin/AdminSettings'))
const AdminUsers = lazy(() => import('./pages/Admin/AdminUsers'))

function allow(permission, element) {
  return <PermissionRoute permission={permission}>{element}</PermissionRoute>
}

function AdminLoading() {
  return (
    <div className="d-flex justify-content-center align-items-center min-vh-100">
      <div className="spinner-border text-primary" role="status">
        <span className="visually-hidden">Loading...</span>
      </div>
    </div>
  )
}

function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<Home />} />
        <Route path="home" element={<Home />} />
        <Route path="jobs" element={<Jobs />} />
        <Route path="jobs/:slug" element={<JobDetail />} />
        <Route path="login" element={<Login />} />
        <Route path="register" element={<Register />} />
        <Route path="forgot-password" element={<ForgotPassword />} />
        <Route path="reset-password" element={<ResetPassword />} />
        <Route path="verify-email" element={<VerifyEmail />} />

        <Route element={<ProtectedRoute />}>
          <Route path="dashboard" element={<Dashboard />} />
          <Route path="applications" element={<MyApplications />} />
          <Route path="applications/:id" element={<ApplicationDetail />} />
        </Route>

        <Route path="*" element={<NotFound />} />
      </Route>

      <Route
        element={
          <Suspense fallback={<AdminLoading />}>
            <AdminRoute />
          </Suspense>
        }
      >
        <Route
          element={
            <Suspense fallback={<AdminLoading />}>
              <AdminLayout />
            </Suspense>
          }
          path="admin"
        >
          <Route index element={<Navigate replace to="/admin/dashboard" />} />
          <Route path="dashboard" element={allow('dashboard.view', <AdminDashboard />)} />

          <Route path="companies" element={allow('companies.view', <AdminCompanies />)} />
          <Route path="companies/create" element={allow('companies.create', <AdminCompanyForm />)} />
          <Route path="companies/:id" element={allow('companies.view', <AdminCompanyDetail />)} />
          <Route path="companies/:id/edit" element={allow('companies.edit', <AdminCompanyForm />)} />

          <Route path="jobs" element={allow('jobs.view', <AdminJobs />)} />
          <Route path="jobs/create" element={allow('jobs.create', <AdminJobForm />)} />
          <Route path="jobs/:id/edit" element={allow('jobs.edit', <AdminJobForm />)} />
          <Route path="lookups" element={allow('jobs.edit', <AdminLookups />)} />

          <Route path="candidates" element={allow('candidates.view', <AdminCandidates />)} />
          <Route path="candidates/create" element={allow('candidates.create', <AdminCandidateForm />)} />
          <Route path="candidates/:id" element={allow('candidates.view', <AdminCandidateDetail />)} />
          <Route path="candidates/:id/edit" element={allow('candidates.edit', <AdminCandidateForm />)} />

          <Route path="applications" element={allow('applications.view', <AdminApplications />)} />
          <Route path="applications/create" element={allow('applications.create', <AdminApplicationForm />)} />
          <Route path="applications/:id" element={allow('applications.view', <AdminApplicationDetail />)} />

          <Route path="interviews" element={allow('interviews.view', <AdminInterviews />)} />
          <Route path="interviews/create" element={allow('interviews.create', <AdminInterviewForm />)} />
          <Route path="interviews/import" element={allow(['interviews.import', 'interviews.bulk', 'interviews.create', 'interviews.manage'], <AdminInterviewImport />)} />
          <Route path="interviews/:id/edit" element={allow('interviews.edit', <AdminInterviewForm />)} />

          <Route path="users" element={allow('users.view', <AdminUsers />)} />
          <Route path="roles" element={allow('roles.view', <AdminRoles />)} />
          <Route path="permissions" element={allow('permissions.view', <AdminPermissions />)} />

          <Route path="cms" element={allow('cms.view', <AdminCms />)} />
          <Route path="communications" element={allow('communications.view', <AdminCommunications />)} />
          <Route path="email-logs" element={allow('email_logs.view', <AdminEmailLogs />)} />
          <Route path="email-templates" element={allow('email_templates.view', <AdminEmailTemplates />)} />
          <Route path="email-templates/create" element={allow('email_templates.create', <AdminEmailTemplateForm />)} />
          <Route path="email-templates/:id/edit" element={allow('email_templates.edit', <AdminEmailTemplateForm />)} />

          <Route path="reports" element={allow('reports.view', <AdminReports />)} />
          <Route path="settings" element={allow('settings.view', <AdminSettings />)} />
          <Route path="audit-logs" element={allow('settings.view', <AdminAuditLogs />)} />
        </Route>
      </Route>
    </Routes>
  )
}

export default App
