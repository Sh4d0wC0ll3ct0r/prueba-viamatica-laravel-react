import { useEffect, useRef } from 'react'

/** Dialogo modal nativo (<dialog>): foco atrapado, Escape y backdrop accesibles. */
export function Modal({ abierto, titulo, onCerrar, children, ancho = 'md' }) {
  const ref = useRef(null)

  useEffect(() => {
    const d = ref.current
    if (!d) return
    if (abierto && !d.open) d.showModal?.()
    if (!abierto && d.open) d.close?.()
  }, [abierto])

  if (!abierto) return null

  return (
    <dialog
      ref={ref}
      className={`modal modal--${ancho}`}
      aria-labelledby="modal-titulo"
      onCancel={(e) => { e.preventDefault(); onCerrar() }}
    >
      <header className="modal__header">
        <h2 id="modal-titulo">{titulo}</h2>
        <button type="button" className="modal__cerrar" onClick={onCerrar} aria-label="Cerrar">×</button>
      </header>
      <div className="modal__body">{children}</div>
    </dialog>
  )
}
