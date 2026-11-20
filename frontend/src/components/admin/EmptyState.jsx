export default function EmptyState({ title = 'Nothing here yet', description, action }) {
  return (
    <div className="admin-empty-state">
      <div className="admin-empty-mark">M</div>
      <h2 className="h5 fw-semibold mb-1">{title}</h2>
      {description && <p className="text-secondary mb-3">{description}</p>}
      {action}
    </div>
  )
}
