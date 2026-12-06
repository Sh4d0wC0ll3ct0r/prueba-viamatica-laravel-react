import { useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { authApi } from '../api/endpoints'
import { parseApiError } from '../api/client'
import { Alert } from '../components/ui/Alert'
import { Button } from '../components/ui/Button'
import { FormField } from '../components/ui/FormField'
import { erroresDeApi, reglas, validar } from '../utils/validators'

export function ResetPasswordPage() {
  const [params] = useSearchParams()
  const token = params.get('token') ?? ''
  const email = params.get('email') ?? ''
  const [valores, setValores] = useState({ password: '', password_confirmation: '' })
  const [errores, setErrores] = useState({})
  const [estado, setEstado] = useState({ tipo: null, mensaje: null })
  const [enviando, setEnviando] = useState(false)

  if (!token || !email) {
    return (
      <div className="auth-page"><section className="auth-card">
        <Alert tipo="error">El enlace de recuperación es inválido.</Alert>
        <p className="auth-card__link"><Link to="/recuperar">Solicitar un nuevo enlace</Link></p>
      </section></div>
    )
  }

  const enviar = async (e) => {
    e.preventDefault()
    const errs = validar(valores, {
      password: reglas.password,
      password_confirmation: (v, t) => (v === t.password ? null : 'Las contraseñas no coinciden.'),
    })
    setErrores(errs)
    if (Object.keys(errs).length) return
    setEnviando(true)
    try {
      const r = await authApi.restablecer({ email, token, ...valores })
      setEstado({ tipo: 'exito', mensaje: r.message })
    } catch (ex) {
      const err = parseApiError(ex)
      setErrores(erroresDeApi(err.errors))
      setEstado({ tipo: 'error', mensaje: err.message })
    } finally {
      setEnviando(false)
    }
  }

  return (
    <div className="auth-page">
      <section className="auth-card" aria-labelledby="titulo-restablecer">
        <h1 id="titulo-restablecer">Nueva contraseña</h1>
        <p className="auth-card__sub">Cuenta: <strong>{email}</strong></p>
        {estado.mensaje && <Alert tipo={estado.tipo}>{estado.mensaje}</Alert>}
        {estado.tipo !== 'exito' && (
          <form onSubmit={enviar} noValidate>
            <FormField label="Nueva contraseña" type="password" name="password" autoComplete="new-password" required
              value={valores.password} onChange={(e) => setValores((v) => ({ ...v, password: e.target.value }))}
              error={errores.password} ayuda="Mínimo 8 caracteres, una mayúscula, un carácter especial y sin espacios." />
            <FormField label="Confirmar contraseña" type="password" name="password_confirmation" autoComplete="new-password" required
              value={valores.password_confirmation} onChange={(e) => setValores((v) => ({ ...v, password_confirmation: e.target.value }))}
              error={errores.password_confirmation} />
            <Button type="submit" cargando={enviando} className="btn--bloque">Guardar contraseña</Button>
          </form>
        )}
        <p className="auth-card__link"><Link to="/login">Ir al inicio de sesión</Link></p>
      </section>
    </div>
  )
}
