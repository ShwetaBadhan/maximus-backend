import EmptyState from './EmptyState'
import LoadingBlock from './LoadingBlock'

export default function DataTable({
  columns,
  rows,
  loading = false,
  emptyTitle = 'No records found',
  emptyDescription,
  emptyAction,
  rowKey = (row) => row.id,
  footer,
}) {
  if (loading) {
    return <LoadingBlock />
  }

  if (!rows || rows.length === 0) {
    return <EmptyState action={emptyAction} description={emptyDescription} title={emptyTitle} />
  }

  return (
    <>
      <div className="table-responsive">
        <table className="table admin-table align-middle mb-0">
          <thead>
            <tr>
              {columns.map((column) => (
                <th className={column.className} key={column.key} scope="col">
                  {column.label}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => (
              <tr key={rowKey(row)}>
                {columns.map((column) => (
                  <td className={column.className} key={column.key}>
                    {column.render ? column.render(row) : row[column.key]}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {footer && <div className="border-top p-3">{footer}</div>}
    </>
  )
}
