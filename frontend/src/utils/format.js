const fecha = new Intl.DateTimeFormat('es-EC', { dateStyle: 'medium' })
const fechaHora = new Intl.DateTimeFormat('es-EC', { dateStyle: 'medium', timeStyle: 'short' })
const numero = new Intl.NumberFormat('es-EC')

export const formatFecha = (v) => (v ? fecha.format(new Date(v.length === 10 ? `${v}T00:00:00` : v)) : '—')
export const formatFechaHora = (v) => (v ? fechaHora.format(new Date(v)) : '—')
export const formatNumero = (n) => numero.format(n ?? 0)

export const ESTADOS = {
  ACTIVO: { etiqueta: 'Activo', tono: 'ok' },
  BLOQUEADO: { etiqueta: 'Bloqueado', tono: 'critico' },
  INACTIVO: { etiqueta: 'Inactivo', tono: 'neutro' },
}

export const MOTIVOS_CIERRE = { LOGOUT: 'Cierre manual', EXPIRADA: 'Expirada', REVOCADA: 'Revocada' }
