export function EmptyState({ titulo = 'Sin resultados', children }) {
  return (
    <div className="empty" role="status">
      <span className="empty__icono" aria-hidden="true">∅</span>
      <p className="empty__titulo">{titulo}</p>
      {children && <div className="empty__texto">{children}</div>}
    </div>
  )
}
