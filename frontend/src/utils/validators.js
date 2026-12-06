/**
 * Validaciones de cliente: mismas reglas que el backend (App\Rules) para dar feedback
 * inmediato. El servidor sigue siendo la fuente de verdad.
 */
export const reglas = {
  userName: (v) =>
    /^(?=.*[A-Z])(?=.*\d)[A-Za-z0-9]{8,20}$/.test(v ?? '')
      ? null
      : 'Entre 8 y 20 caracteres alfanuméricos, con al menos una mayúscula y un número.',

  password: (v) => {
    const s = v ?? ''
    const faltas = []
    if (s.length < 8 || s.length > 64) faltas.push('entre 8 y 64 caracteres')
    if (!/[A-Z]/.test(s)) faltas.push('una mayúscula')
    if (!/[^A-Za-z0-9\s]/.test(s)) faltas.push('un carácter especial')
    if (/\s/.test(s)) faltas.push('sin espacios')
    return faltas.length ? `La contraseña requiere: ${faltas.join(', ')}.` : null
  },

  identificacion: (v) => {
    if (!/^\d{10}$/.test(v ?? '')) return 'Debe tener exactamente 10 dígitos numéricos.'
    if (/(\d)\1{3}/.test(v)) return 'No puede contener cuatro dígitos iguales consecutivos.'
    return null
  },

  email: (v) => (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v ?? '') ? null : 'Ingrese un correo válido.'),

  requerido: (v, mensaje = 'Este campo es obligatorio.') => ((v ?? '').toString().trim() ? null : mensaje),

  nombre: (v) => {
    const s = (v ?? '').trim()
    if (s.length < 2 || s.length > 60) return 'Entre 2 y 60 caracteres.'
    return /^[\p{L}\s'-]+$/u.test(s) ? null : 'Solo letras, espacios, apóstrofes o guiones.'
  },

  fechaNacimiento: (v) => {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(v ?? '')) return 'Seleccione una fecha válida.'
    const d = new Date(`${v}T00:00:00`)
    if (Number.isNaN(d.getTime()) || d >= new Date() || d <= new Date('1900-01-01T00:00:00')) return 'La fecha debe ser pasada y posterior a 1900.'
    return null
  },
}

/** Ejecuta un mapa { campo: fn } y devuelve solo los errores presentes. */
export function validar(valores, esquema) {
  const errores = {}
  for (const [campo, fn] of Object.entries(esquema)) {
    const e = fn(valores[campo], valores)
    if (e) errores[campo] = e
  }
  return errores
}

/** Convierte errores de Laravel ({ 'persona.nombres': [..] }) a { nombres: '..' }. */
export function erroresDeApi(errors = {}, mapa = {}) {
  const out = {}
  for (const [k, msgs] of Object.entries(errors)) {
    const campo = mapa[k] ?? k.replace(/^persona\./, '')
    out[campo] = Array.isArray(msgs) ? msgs[0] : String(msgs)
  }
  return out
}
