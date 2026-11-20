export default function ConfirmDialog({
  show,
  title = 'Are you sure?',
  message,
  confirmLabel = 'Confirm',
  cancelLabel = 'Cancel',
  variant = 'danger',
  busy = false,
  onConfirm,
  onCancel,
}) {
  if (!show) return null

  return (
    <>
      <div className="modal d-block" role="dialog" aria-modal="true">
        <div className="modal-dialog modal-dialog-centered">
          <div className="modal-content border-0 shadow">
            <div className="modal-header">
              <h2 className="modal-title h5">{title}</h2>
              <button className="btn-close" disabled={busy} onClick={onCancel} type="button" />
            </div>
            <div className="modal-body text-secondary">{message}</div>
            <div className="modal-footer">
              <button className="btn btn-outline-secondary" disabled={busy} onClick={onCancel} type="button">
                {cancelLabel}
              </button>
              <button className={`btn btn-${variant}`} disabled={busy} onClick={onConfirm} type="button">
                {busy && <span className="spinner-border spinner-border-sm me-2" />}
                {confirmLabel}
              </button>
            </div>
          </div>
        </div>
      </div>
      <div className="modal-backdrop show" />
    </>
  )
}
