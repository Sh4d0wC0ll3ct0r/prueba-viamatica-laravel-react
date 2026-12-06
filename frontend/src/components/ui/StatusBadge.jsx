import { ESTADOS } from '../../utils/format'

const ICONO = { ok: '●', critico: '■', neutro: '○' }

/** Estado con icono + texto (nunca solo color). */
export function StatusBadge({ status }) {
  const e = ESTADOS[status] ?? { etiqueta: status, tono: 'neutro' }
  return (
    <span className={`badge badge--${e.tono}`}>
      <span aria-hidden="true">{ICONO[e.tono]}</span> {e.etiqueta}
    </span>
  )
}
