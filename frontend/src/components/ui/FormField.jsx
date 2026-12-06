import { useId } from 'react'

/** Campo con etiqueta, ayuda y error asociados por aria-describedby. */
export function FormField({ label, error, ayuda, as = 'input', children, className = '', ...props }) {
  const id = useId()
  const idError = `${id}-error`
  const idAyuda = `${id}-ayuda`
  const Control = as
  const describedBy = [error && idError, ayuda && idAyuda].filter(Boolean).join(' ') || undefined

  return (
    <div className={`field ${error ? 'field--error' : ''} ${className}`}>
      <label htmlFor={id} className="field__label">
        {label}
        {props.required && <span className="field__req" aria-hidden="true"> *</span>}
      </label>
      <Control id={id} className="field__control" aria-invalid={!!error} aria-describedby={describedBy} {...props}>
        {children}
      </Control>
      {ayuda && !error && <p id={idAyuda} className="field__ayuda">{ayuda}</p>}
      {error && <p id={idError} className="field__error">{error}</p>}
    </div>
  )
}
