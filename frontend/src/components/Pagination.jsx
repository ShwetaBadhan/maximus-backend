function Pagination({ meta, onPageChange }) {
  if (!meta || meta.last_page <= 1) {
    return null
  }

  const pages = []
  const current = meta.current_page
  const last = meta.last_page

  for (let page = Math.max(1, current - 2); page <= Math.min(last, current + 2); page += 1) {
    pages.push(page)
  }

  return (
    <nav aria-label="Job results pages" className="d-flex justify-content-center mt-4">
      <ul className="pagination mb-0">
        <li className={`page-item ${current === 1 ? 'disabled' : ''}`}>
          <button className="page-link" onClick={() => onPageChange(current - 1)} type="button">
            Previous
          </button>
        </li>

        {pages[0] > 1 && (
          <li className="page-item">
            <button className="page-link" onClick={() => onPageChange(1)} type="button">
              1
            </button>
          </li>
        )}

        {pages[0] > 2 && <li className="page-item disabled"><span className="page-link">...</span></li>}

        {pages.map((page) => (
          <li className={`page-item ${page === current ? 'active' : ''}`} key={page}>
            <button className="page-link" onClick={() => onPageChange(page)} type="button">
              {page}
            </button>
          </li>
        ))}

        {pages[pages.length - 1] < last - 1 && (
          <li className="page-item disabled"><span className="page-link">...</span></li>
        )}

        {pages[pages.length - 1] < last && (
          <li className="page-item">
            <button className="page-link" onClick={() => onPageChange(last)} type="button">
              {last}
            </button>
          </li>
        )}

        <li className={`page-item ${current === last ? 'disabled' : ''}`}>
          <button className="page-link" onClick={() => onPageChange(current + 1)} type="button">
            Next
          </button>
        </li>
      </ul>
    </nav>
  )
}

export default Pagination
