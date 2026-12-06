export function Button({ variante = 'primario', cargando = false, children, className = '', tamano, ...props }) {
  return (
    <button
      type="button"
      className={['btn', `btn--${variante}`, tamano && `btn--${tamano}`, className].filter(Boolean).join(' ')}
      disabled={cargando || props.disabled}
      aria-busy={cargando || undefined}
      {...props}
    >
      {cargando && <span className="spinner spinner--sm" aria-hidden="true" />}
      {children}
    </button>
  )
}
