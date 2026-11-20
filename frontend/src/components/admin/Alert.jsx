export default function Alert({ variant = 'info', children, onClose, className = '' }) {
  if (!children) return null

  return (
    <div className={`alert alert-${variant} alert-dismissible ${className}`} role="alert">
      {children}
      {onClose && <button className="btn-close" onClick={onClose} type="button" aria-label="Close" />}
    </div>
  )
}
