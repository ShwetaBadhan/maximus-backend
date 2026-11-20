import { useEffect, useMemo, useRef, useState } from 'react'

function MultiSelect({ id, options = [], value = [], onChange, placeholder = 'Select options', error = false }) {
  const [open, setOpen] = useState(false)
  const [search, setSearch] = useState('')
  const containerRef = useRef(null)
  const selected = useMemo(() => value.map(String), [value])
  const selectedOptions = options.filter((option) => selected.includes(String(option.value)))
  const filtered = options.filter((option) => option.label.toLowerCase().includes(search.toLowerCase()))

  useEffect(() => {
    const handleClick = (event) => {
      if (containerRef.current && !containerRef.current.contains(event.target)) {
        setOpen(false)
      }
    }

    document.addEventListener('mousedown', handleClick)
    return () => document.removeEventListener('mousedown', handleClick)
  }, [])

  const toggle = (optionValue) => {
    const key = String(optionValue)
    const next = selected.includes(key)
      ? value.filter((item) => String(item) !== key)
      : [...value, optionValue]
    onChange(next)
  }

  return (
    <div className="position-relative" ref={containerRef}>
      <button
        aria-expanded={open}
        className={`form-select d-flex flex-wrap align-items-center gap-1 text-start ${error ? 'is-invalid' : ''}`}
        id={id}
        onClick={() => setOpen((current) => !current)}
        style={{ minHeight: 38, height: 'auto' }}
        type="button"
      >
        {selectedOptions.length === 0 && <span className="text-secondary">{placeholder}</span>}
        {selectedOptions.map((option) => (
          <span className="badge text-bg-light border d-inline-flex align-items-center gap-1" key={option.value}>
            {option.label}
            <span
              aria-label={`Remove ${option.label}`}
              onClick={(event) => {
                event.stopPropagation()
                toggle(option.value)
              }}
              role="button"
              style={{ cursor: 'pointer' }}
              tabIndex={0}
            >
              &times;
            </span>
          </span>
        ))}
      </button>
      {open && (
        <div className="border rounded bg-white shadow-sm mt-1 position-absolute w-100" style={{ zIndex: 1050 }}>
          <div className="p-2 border-bottom">
            <input
              className="form-control form-control-sm"
              onChange={(event) => setSearch(event.target.value)}
              placeholder="Search..."
              value={search}
            />
          </div>
          <div style={{ maxHeight: 220, overflowY: 'auto' }}>
            {filtered.length === 0 && <div className="px-3 py-2 small text-secondary">No options found.</div>}
            {filtered.map((option) => (
              <label className="dropdown-item d-flex align-items-center gap-2 mb-0" key={option.value}>
                <input
                  checked={selected.includes(String(option.value))}
                  className="form-check-input mt-0"
                  onChange={() => toggle(option.value)}
                  type="checkbox"
                />
                <span>{option.label}</span>
              </label>
            ))}
          </div>
        </div>
      )}
    </div>
  )
}

export default MultiSelect
