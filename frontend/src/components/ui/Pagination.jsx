/** Paginacion basada en el "meta" de Laravel (current_page, last_page, total, from, to). */
export function Pagination({ meta, onCambiar }) {
  if (!meta || meta.total === 0) return null
  const { current_page: actual, last_page: ultima, from, to, total } = meta

  return (
    <nav className="pagination" aria-label="Paginación">
      <p className="pagination__info">
        Mostrando <strong>{from}</strong>–<strong>{to}</strong> de <strong>{total}</strong>
      </p>
      <div className="pagination__botones">
        <button type="button" className="btn btn--secundario btn--sm" onClick={() => onCambiar(1)} disabled={actual === 1} aria-label="Primera página">«</button>
        <button type="button" className="btn btn--secundario btn--sm" onClick={() => onCambiar(actual - 1)} disabled={actual === 1}>Anterior</button>
        <span className="pagination__actual" aria-current="page">Página {actual} de {ultima}</span>
        <button type="button" className="btn btn--secundario btn--sm" onClick={() => onCambiar(actual + 1)} disabled={actual === ultima}>Siguiente</button>
        <button type="button" className="btn btn--secundario btn--sm" onClick={() => onCambiar(ultima)} disabled={actual === ultima} aria-label="Última página">»</button>
      </div>
    </nav>
  )
}
