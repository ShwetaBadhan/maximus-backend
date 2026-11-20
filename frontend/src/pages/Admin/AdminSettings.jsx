import { useEffect, useRef, useState } from 'react'
import AdminTabs from '../../components/admin/AdminTabs'
import Alert from '../../components/admin/Alert'
import LoadingBlock from '../../components/admin/LoadingBlock'
import PageHeader from '../../components/admin/PageHeader'
import { useAuth } from '../../context/AuthContext'
import api, { getErrorMessage } from '../../lib/api'
import { storageUrl } from './cms/CmsShared'

function SettingsImage({ setting, value, onChange }) {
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
      const response = await api.post(`/admin/settings/upload/${setting.key}`, body)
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
      <label className="form-label">{setting.label}</label>
      <div className="d-flex align-items-center gap-3">
        {image ? <img alt="" className="rounded border object-fit-contain bg-light" height="64" src={image} width="96" /> : <div className="rounded border bg-light d-flex align-items-center justify-content-center text-secondary small" style={{ height: 64, width: 96 }}>No image</div>}
        <div>
          <button className="btn btn-sm btn-outline-secondary" disabled={uploading} onClick={() => inputRef.current?.click()} type="button">{uploading ? 'Uploading...' : value ? 'Replace image' : 'Upload image'}</button>
          {value && <button className="btn btn-sm btn-link text-danger" onClick={() => { onChange(''); setPreview('') }} type="button">Remove</button>}
          {error && <div className="small text-danger mt-1">{error}</div>}
        </div>
      </div>
      <input accept="image/*" className="d-none" onChange={upload} ref={inputRef} type="file" />
    </div>
  )
}

function AdminSettings() {
  const { hasPermission } = useAuth()
  const [groups, setGroups] = useState([])
  const [values, setValues] = useState({})
  const [active, setActive] = useState('general')
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')

  const canEdit = hasPermission('settings.edit')

  const load = () => {
    setLoading(true)
    setError('')
    api
      .get('/admin/settings')
      .then((response) => {
        const data = response.data.data ?? []
        setGroups(data)
        const nextValues = {}
        data.forEach((group) => {
          (group.settings ?? []).forEach((setting) => {
            nextValues[setting.key] = setting.value ?? ''
          })
        })
        setValues(nextValues)
        if (data.length > 0 && !data.some((group) => group.key === active)) setActive(data[0].key)
      })
      .catch((requestError) => setError(getErrorMessage(requestError)))
      .finally(() => setLoading(false))
  }

  useEffect(() => {
    load()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const update = (key, value) => setValues((current) => ({ ...current, [key]: value }))

  const save = async (event) => {
    event.preventDefault()
    setSaving(true)
    setError('')
    try {
      const response = await api.put('/admin/settings', { settings: values })
      const data = response.data.data ?? []
      setGroups(data)
      const nextValues = {}
      data.forEach((group) => {
        (group.settings ?? []).forEach((setting) => {
          nextValues[setting.key] = setting.value ?? ''
        })
      })
      setValues(nextValues)
      setNotice(response.data.message)
    } catch (requestError) {
      setError(getErrorMessage(requestError))
    } finally {
      setSaving(false)
    }
  }

  if (loading) return <LoadingBlock label="Loading site settings..." />

  const activeGroup = groups.find((group) => group.key === active)

  return (
    <div>
      <PageHeader
        actions={canEdit && <button className="btn btn-primary" disabled={saving} form="settings-form" type="submit">{saving ? 'Saving...' : 'Save settings'}</button>}
        eyebrow="Configuration"
        subtitle="Manage public site details, branding, email defaults, SEO and security."
        title="Settings"
      />

      <Alert variant="success" onClose={() => setNotice('')}>{notice}</Alert>
      <Alert variant="danger" onClose={() => setError('')}>{error}</Alert>

      <AdminTabs active={active} onChange={setActive} tabs={groups.map((group) => ({ key: group.key, label: group.label }))} />

      <form id="settings-form" onSubmit={save}>
        {activeGroup && (
          <div className="admin-page-card p-4">
            <h2 className="h5 fw-bold mb-1">{activeGroup.label}</h2>
            <p className="small text-secondary mb-4">Configure {activeGroup.label.toLowerCase()} settings for the portal.</p>
            <div className="row g-4">
              {(activeGroup.settings ?? []).map((setting) => (
                <div className={setting.type === 'text' ? 'col-12' : 'col-md-6'} key={setting.key}>
                  {setting.type === 'boolean' ? (
                    <div className="form-check form-switch pt-4">
                      <input checked={Boolean(values[setting.key])} className="form-check-input" disabled={!canEdit} id={`setting-${setting.key}`} onChange={(event) => update(setting.key, event.target.checked)} type="checkbox" />
                      <label className="form-check-label" htmlFor={`setting-${setting.key}`}>{setting.label}</label>
                    </div>
                  ) : setting.type === 'image' ? (
                    <SettingsImage onChange={(value) => update(setting.key, value)} setting={setting} value={values[setting.key] ?? ''} />
                  ) : setting.type === 'text' ? (
                    <>
                      <label className="form-label">{setting.label}</label>
                      <textarea className="form-control" disabled={!canEdit} onChange={(event) => update(setting.key, event.target.value)} rows="3" value={values[setting.key] ?? ''} />
                    </>
                  ) : (
                    <>
                      <label className="form-label">{setting.label}</label>
                      <input className="form-control" disabled={!canEdit} onChange={(event) => update(setting.key, event.target.value)} type={setting.key.includes('email') ? 'email' : setting.key.includes('url') ? 'url' : setting.key.includes('minutes') || setting.key.includes('length') || setting.key.includes('size') || setting.key.includes('hours') ? 'number' : 'text'} value={values[setting.key] ?? ''} />
                    </>
                  )}
                  {setting.updated_at && <div className="form-text">Last saved {new Date(setting.updated_at).toLocaleString()}</div>}
                </div>
              ))}
            </div>
          </div>
        )}
      </form>

      {canEdit && (
        <div className="d-flex justify-content-end mt-3">
          <button className="btn btn-primary" disabled={saving} form="settings-form" type="submit">{saving ? 'Saving...' : 'Save settings'}</button>
        </div>
      )}
    </div>
  )
}

export default AdminSettings
