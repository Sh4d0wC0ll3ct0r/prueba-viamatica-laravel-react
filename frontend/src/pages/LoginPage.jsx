import { useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../auth/useAuth'
import { parseApiError } from '../api/client'
import { Alert } from '../components/ui/Alert'
import { Button } from '../components/ui/Button'
import { FormField } from '../components/ui/FormField'
import { reglas, validar } from '../utils/validators'

export function LoginPage() {
  const { login, avisoCierre, limpiarAviso } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [valores, setValores] = useState({ login: '', password: '' })
  const [errores, setErrores] = useState({})
  const [errorGeneral, setErrorGeneral] = useState(null)
  const [enviando, setEnviando] = useState(false)

  const cambiar = (e) => setValores((v) => ({ ...v, [e.target.name]: e.target.value }))

  const enviar = async (e) => {
    e.preventDefault()
    const errs = validar(valores, {
      login: (v) => reglas.requerido(v, 'Ingrese su correo o nombre de usuario.'),
      password: (v) => reglas.requerido(v, 'Ingrese su contraseña.'),
    })
    setErrores(errs)
    setErrorGeneral(null)
    if (Object.keys(errs).length) return

    setEnviando(true)
    try {
      await login(valores.login.trim(), valores.password)
      navigate(location.state?.desde ?? '/bienvenida', { replace: true })
    } catch (err) {
      const e2 = parseApiError(err)
      setErrorGeneral(e2)
      setValores((v) => ({ ...v, password: '' }))
    } finally {
      setEnviando(false)
    }
  }

  return (
    <div className="auth-page">
      <section className="auth-card" aria-labelledby="titulo-login">
        <h1 id="titulo-login">Iniciar sesión</h1>
        <p className="auth-card__sub">Ingrese con su correo institucional o nombre de usuario.</p>

        {avisoCierre && <Alert tipo="aviso" onCerrar={limpiarAviso}>{avisoCierre}</Alert>}
        {errorGeneral && (
          <Alert tipo="error" titulo={errorGeneral.code === 'SESSION_ALREADY_ACTIVE' ? 'Sesión activa' : undefined}>
            {errorGeneral.message}
          </Alert>
        )}

        <form onSubmit={enviar} noValidate>
          <FormField label="Correo o usuario" name="login" autoComplete="username" required
            value={valores.login} onChange={cambiar} error={errores.login} maxLength={120} autoFocus />
          <FormField label="Contraseña" name="password" type="password" autoComplete="current-password" required
            value={valores.password} onChange={cambiar} error={errores.password} maxLength={128} />
          <Button type="submit" cargando={enviando} className="btn--bloque">Ingresar</Button>
        </form>
        <p className="auth-card__link"><Link to="/recuperar">¿Olvidó su contraseña?</Link></p>
      </section>
    </div>
  )
}
