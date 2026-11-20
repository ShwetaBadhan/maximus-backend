import { useEffect, useRef, useState } from 'react'

function SearchableSelect({
  options = [],
  value,
  onChange,
  name,
  id,
  placeholder = '',
  searchPlaceholder = 'Search...',
  disabled = false,
  required = false,
  className = '',
  isInvalid = false,
}) {
  const [open, setOpen] = useState(false)
  const [query, setQuery] = useState('')
  const [activeIndex, setActiveIndex] = useState(0)
  const [dropUp, setDropUp] = useState(false)
  const containerRef = useRef(null)
  const searchRef = useRef(null)
  const activeOptionRef = useRef(null)

  const stringValue = value === null || value === undefined ? '' : String(value)
  const selectedOption = options.find((option) => String(option.value) === stringValue)
  const hasSelection = stringValue !== '' && Boolean(selectedOption)
  const displayLabel = hasSelection ? selectedOption.label : placeholder
  const allOptions = hasSelection ? options : [{ value: '', label: placeholder || 'Select...' }, ...options]
  const normalizedQuery = query.trim().toLowerCase()
  const filteredOptions = normalizedQuery
    ? allOptions.filter((option) => String(option.label ?? '').toLowerCase().includes(normalizedQuery))
    : allOptions

  useEffect(() => {
    if (!open) return undefined

    searchRef.current?.focus()

    const handleOutside = (event) => {
      if (containerRef.current && !containerRef.current.contains(event.target)) {
        setOpen(false)
      }
    }

    document.addEventListener('mousedown', handleOutside)
    return () => document.removeEventListener('mousedown', handleOutside)
  }, [open])

  useEffect(() => {
    if (!open) return undefined

    const handleEscape = (event) => {
      if (event.key === 'Escape') setOpen(false)
    }

    document.addEventListener('keydown', handleEscape)
    return () => document.removeEventListener('keydown', handleEscape)
  }, [open])

  useEffect(() => {
    if (open && activeOptionRef.current) {
      activeOptionRef.current.scrollIntoView({ block: 'nearest' })
    }
  }, [activeIndex, open])

  const selectOption = (option) => {
    onChange({ target: { name, value: String(option.value) } })
    setQuery('')
    setActiveIndex(0)
    setOpen(false)
  }

  const toggleOpen = () => {
    if (disabled) return

    const rect = containerRef.current?.getBoundingClientRect()
    setDropUp(Boolean(rect && window.innerHeight - rect.bottom < 300 && rect.top > 300))
    setQuery('')
    setActiveIndex(0)
    setOpen((current) => !current)
  }

  const handleSearchKeyDown = (event) => {
    if (event.key === 'ArrowDown') {
      event.preventDefault()
      setActiveIndex((current) => Math.min(current + 1, filteredOptions.length - 1))
    } else if (event.key === 'ArrowUp') {
      event.preventDefault()
      setActiveIndex((current) => Math.max(current - 1, 0))
    } else if (event.key === 'Enter') {
      event.preventDefault()
      const option = filteredOptions[activeIndex]
      if (option) selectOption(option)
    }
  }

  return (
    <div className={`dropdown admin-searchable-select ${dropUp ? 'dropup' : ''} ${className}`.trim()} ref={containerRef}>
      {name && <input name={name} required={required} type="hidden" value={stringValue} />}
      <button
        aria-expanded={open}
        aria-haspopup="listbox"
        aria-required={required || undefined}
        className={`form-select admin-searchable-select-control ${isInvalid ? 'is-invalid' : ''}`.trim()}
        disabled={disabled}
        id={id}
        onClick={toggleOpen}
        type="button"
      >
        {displayLabel || '\u00a0'}
      </button>
      {open && (
        <div className="dropdown-menu admin-searchable-select-menu show w-100">
          <div className="p-2 border-bottom">
            <input
              className="form-control form-control-sm"
              onChange={(event) => {
                setQuery(event.target.value)
                setActiveIndex(0)
              }}
              onKeyDown={handleSearchKeyDown}
              placeholder={searchPlaceholder}
              ref={searchRef}
              type="text"
              value={query}
            />
          </div>
          <ul className="list-unstyled mb-0 admin-searchable-select-options" role="listbox">
            {filteredOptions.length === 0 ? (
              <li className="dropdown-item-text small text-secondary">No matches found</li>
            ) : (
              filteredOptions.map((option, index) => (
                <li key={String(option.value)} role="presentation">
                  <button
                    aria-selected={String(option.value) === stringValue}
                    className={`dropdown-item ${index === activeIndex ? 'active' : ''} ${String(option.value) === stringValue ? 'is-selected' : ''}`.trim()}
                    onClick={() => selectOption(option)}
                    onMouseEnter={() => setActiveIndex(index)}
                    ref={index === activeIndex ? activeOptionRef : null}
                    role="option"
                    type="button"
                  >
                    {option.label}
                  </button>
                </li>
              ))
            )}
          </ul>
        </div>
      )}
    </div>
  )
}

export default SearchableSelect
