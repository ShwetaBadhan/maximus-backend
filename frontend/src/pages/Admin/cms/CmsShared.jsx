import { useRef, useState } from 'react'
import api, { getErrorMessage } from '../../../lib/api'

export function storageUrl(path) {
  if (!path) return ''
  if (/^https?:\/\//i.test(path)) return path
  const root = (api.defaults.baseURL ?? '').replace(/\/api\/v1\/?$/, '')
  return `${root}/storage/${path.replace(/^\/+/, '')}`
}

export function CmsModal({ title, children, onClose, footer, size = '' }) {
  return (
    <div className="modal fade show d-block" role="dialog" style={{ backgroundColor: 'rgba(15, 23, 42, 0.55)' }}>
      <div className={`modal-dialog modal-dialog-centered modal-dialog-scrollable ${size}`}>
        <div className="modal-content">
          <div className="modal-header">
            <h2 className="modal-title h5">{title}</h2>
            <button className="btn-close" onClick={onClose} type="button" />
          </div>
          <div className="modal-body">{children}</div>
          {footer && <div className="modal-footer">{footer}</div>}
        </div>
      </div>
    </div>
  )
}

export function ImageField({ label = 'Image', value, onChange }) {
  const inputRef = useRef(null)
  const [preview, setPreview] = useState('')
  const [uploading, setUploading] = useState(false)
  const [error, setError] = useState('')

  const upload = async (event) => {
    const file = event.target.files?.[0]
    if (!file) return

    const body = new FormData()
    body.append('file', file)
    setUploading(true)
    setError('')
    try {
      const response = await api.post('/admin/cms/upload', body)
      onChange(response.data.data.path)
      setPreview(response.data.data.url)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setUploading(false)
      event.target.value = ''
    }
  }

  const image = preview || storageUrl(value)

  return (
    <div>
      <label className="form-label">{label}</label>
      <div className="d-flex align-items-center gap-3">
        {image ? (
          <img alt="" className="rounded border object-fit-cover" height="64" src={image} width="64" />
        ) : (
          <div className="rounded border bg-light d-flex align-items-center justify-content-center text-secondary" style={{ height: 64, width: 64 }}>No image</div>
        )}
        <div className="flex-grow-1">
          <div className="d-flex gap-2">
            <button className="btn btn-sm btn-outline-secondary" disabled={uploading} onClick={() => inputRef.current?.click()} type="button">
              {uploading ? 'Uploading...' : value ? 'Replace image' : 'Upload image'}
            </button>
            {value && <button className="btn btn-sm btn-outline-danger" onClick={() => { onChange(''); setPreview('') }} type="button">Remove</button>}
          </div>
          {value && <div className="small text-secondary mt-1 text-break">{value}</div>}
          {error && <div className="small text-danger mt-1">{error}</div>}
        </div>
      </div>
      <input accept="image/*" className="d-none" onChange={upload} ref={inputRef} type="file" />
    </div>
  )
}

export function Toggle({ label, checked, onChange }) {
  return (
    <div className="form-check form-switch">
      <input checked={Boolean(checked)} className="form-check-input" id={`toggle-${label.replace(/\s+/g, '-').toLowerCase()}`} onChange={(event) => onChange(event.target.checked)} type="checkbox" />
      <label className="form-check-label" htmlFor={`toggle-${label.replace(/\s+/g, '-').toLowerCase()}`}>{label}</label>
    </div>
  )
}
