import { formatNumero } from '../../utils/format'

export function StatCard({ etiqueta, valor, detalle, tono }) {
  return (
    <article className={`stat ${tono ? `stat--${tono}` : ''}`}>
      <h3 className="stat__etiqueta">{etiqueta}</h3>
      <p className="stat__valor">{formatNumero(valor)}</p>
      {detalle && <p className="stat__detalle">{detalle}</p>}
    </article>
  )
}
