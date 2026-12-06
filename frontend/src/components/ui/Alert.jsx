const ICONOS = { error: '⚠', exito: '✓', info: 'ℹ', aviso: '!' }

/** Mensaje accesible: role="alert" para errores, "status" para el resto. */
export function Alert({ tipo = 'info', titulo, children, onCerrar }) {
  return (
    <div className={`alert alert--${tipo}`} role={tipo === 'error' ? 'alert' : 'status'}>
      <span className="alert__icono" aria-hidden="true">{ICONOS[tipo]}</span>
      <div className="alert__cuerpo">
        {titulo && <strong>{titulo}</strong>}
        <div>{children}</div>
      </div>
      {onCerrar && (
        <button type="button" className="alert__cerrar" onClick={onCerrar} aria-label="Cerrar mensaje">×</button>
      )}
    </div>
  )
}
