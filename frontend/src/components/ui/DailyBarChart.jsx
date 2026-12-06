import { useState } from 'react'
import { formatFecha, formatNumero } from '../../utils/format'

/**
 * Barras agrupadas por dia (exitosos vs fallidos). SVG propio, sin dependencias.
 * Paleta categorica validada (slots 1-2) via tokens CSS --serie-1 / --serie-2;
 * leyenda visible + tooltip por barra + tabla alternativa accesible.
 */
const SERIES = [
  { clave: 'exitosos', nombre: 'Ingresos exitosos', color: 'var(--serie-1)' },
  { clave: 'fallidos', nombre: 'Intentos fallidos', color: 'var(--serie-2)' },
]

export function DailyBarChart({ datos }) {
  const [hover, setHover] = useState(null)
  const W = 640
  const H = 240
  const M = { t: 12, r: 8, b: 28, l: 36 }
  const max = Math.max(1, ...datos.flatMap((d) => SERIES.map((s) => d[s.clave])))
  const paso = niceStep(max)
  const tope = Math.ceil(max / paso) * paso
  const ancho = (W - M.l - M.r) / datos.length
  const barra = Math.min(18, (ancho - 10) / 2)
  const y = (v) => M.t + (H - M.t - M.b) * (1 - v / tope)
  const ticks = Array.from({ length: tope / paso + 1 }, (_, i) => i * paso)

  return (
    <figure className="chart">
      <div className="chart__leyenda" aria-hidden="true">
        {SERIES.map((s) => <span key={s.clave}><i style={{ background: s.color }} />{s.nombre}</span>)}
      </div>
      <div className="chart__lienzo">
        <svg viewBox={`0 0 ${W} ${H}`} role="img" aria-label="Ingresos exitosos e intentos fallidos por día">
          {ticks.map((t) => (
            <g key={t}>
              <line x1={M.l} x2={W - M.r} y1={y(t)} y2={y(t)} className="chart__grid" />
              <text x={M.l - 6} y={y(t) + 4} textAnchor="end" className="chart__eje">{t}</text>
            </g>
          ))}
          {datos.map((d, i) => {
            const x0 = M.l + i * ancho + (ancho - barra * 2 - 2) / 2
            return (
              <g key={d.fecha}>
                {SERIES.map((s, j) => {
                  const v = d[s.clave]
                  const alto = Math.max(0, y(0) - y(v))
                  const x = x0 + j * (barra + 2)
                  return (
                    <g key={s.clave} onMouseEnter={() => setHover({ i, s, v, x })} onMouseLeave={() => setHover(null)}>
                      <rect x={x - 3} y={M.t} width={barra + 6} height={H - M.t - M.b} fill="transparent" />
                      {v > 0 && <path d={barraRedondeada(x, y(v), barra, alto)} fill={s.color} />}
                    </g>
                  )
                })}
                <text x={M.l + i * ancho + ancho / 2} y={H - 8} textAnchor="middle" className="chart__eje">{d.fecha.slice(5)}</text>
              </g>
            )
          })}
        </svg>
        {hover && (
          <div className="chart__tooltip" style={{ left: `${(hover.x / W) * 100}%` }} role="status">
            <strong>{formatFecha(datos[hover.i].fecha)}</strong>
            <span>{hover.s.nombre}: {formatNumero(hover.v)}</span>
          </div>
        )}
      </div>
      <details className="chart__tabla">
        <summary>Ver datos en tabla</summary>
        <table className="tabla">
          <thead><tr><th scope="col">Fecha</th>{SERIES.map((s) => <th key={s.clave} scope="col">{s.nombre}</th>)}</tr></thead>
          <tbody>{datos.map((d) => <tr key={d.fecha}><td>{formatFecha(d.fecha)}</td>{SERIES.map((s) => <td key={s.clave}>{d[s.clave]}</td>)}</tr>)}</tbody>
        </table>
      </details>
    </figure>
  )
}

function niceStep(max) {
  const bruto = max / 4
  const p = 10 ** Math.floor(Math.log10(bruto))
  return [1, 2, 5, 10].map((m) => m * p).find((s) => s >= bruto) ?? p * 10
}

/** Barra con extremo superior redondeado (4px) anclada a la linea base. */
function barraRedondeada(x, yTop, w, h) {
  const r = Math.min(4, w / 2, h)
  return `M${x},${yTop + h} V${yTop + r} Q${x},${yTop} ${x + r},${yTop} H${x + w - r} Q${x + w},${yTop} ${x + w},${yTop + r} V${yTop + h} Z`
}
