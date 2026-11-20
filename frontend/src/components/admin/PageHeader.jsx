export default function PageHeader({ title, subtitle, actions, eyebrow }) {
  return (
    <div className="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
      <div>
        {eyebrow && <div className="admin-eyebrow mb-1">{eyebrow}</div>}
        <h1 className="h3 fw-bold mb-1">{title}</h1>
        {subtitle && <p className="text-secondary mb-0">{subtitle}</p>}
      </div>
      {actions && <div className="d-flex flex-wrap gap-2">{actions}</div>}
    </div>
  )
}
