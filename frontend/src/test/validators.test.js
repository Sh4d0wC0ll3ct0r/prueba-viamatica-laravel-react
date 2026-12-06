import { describe, expect, it } from 'vitest'
import { erroresDeApi, reglas, validar } from '../utils/validators'

describe('reglas de validación (espejo del backend)', () => {
  it('userName', () => {
    expect(reglas.userName('JPerez2026')).toBeNull()
    expect(reglas.userName('jperez2026')).not.toBeNull()
    expect(reglas.userName('JPerezLoor')).not.toBeNull()
    expect(reglas.userName('JP1')).not.toBeNull()
  })

  it('password', () => {
    expect(reglas.password('Clave#2026')).toBeNull()
    expect(reglas.password('clave#2026')).toMatch(/mayúscula/)
    expect(reglas.password('Clave 2026#')).toMatch(/sin espacios/)
    expect(reglas.password('Clave2026')).toMatch(/especial/)
  })

  it('identificación', () => {
    expect(reglas.identificacion('1203574901')).toBeNull()
    expect(reglas.identificacion('1111234567')).toMatch(/cuatro/)
    expect(reglas.identificacion('12345')).toMatch(/10 dígitos/)
  })

  it('validar y mapear errores de la API', () => {
    expect(validar({ a: '' }, { a: (v) => reglas.requerido(v, 'A obligatorio.') })).toEqual({ a: 'A obligatorio.' })
    expect(erroresDeApi({ 'persona.nombres': ['Mal'], user_name: ['Usado'] })).toEqual({ nombres: 'Mal', user_name: 'Usado' })
  })
})
