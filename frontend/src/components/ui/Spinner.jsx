export function Spinner({ etiqueta = 'Cargando…', pantallaCompleta = false }) {
  return (
    <div className={pantallaCompleta ? 'spinner-wrap spinner-wrap--full' : 'spinner-wrap'} role="status" aria-live="polite">
      <span className="spinner" aria-hidden="true" />
      <span>{etiqueta}</span>
    </div>
  )
}
