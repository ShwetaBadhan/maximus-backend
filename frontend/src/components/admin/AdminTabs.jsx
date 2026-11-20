export default function AdminTabs({ tabs, active, onChange }) {
  return (
    <ul className="nav nav-pills admin-tabs gap-1 flex-wrap mb-4">
      {tabs.map((tab) => (
        <li className="nav-item" key={tab.key}>
          <button
            className={`nav-link ${active === tab.key ? 'active' : ''}`}
            onClick={() => onChange(tab.key)}
            type="button"
          >
            {tab.label}
            {tab.count !== undefined && <span className="badge text-bg-light ms-2">{tab.count}</span>}
          </button>
        </li>
      ))}
    </ul>
  )
}
