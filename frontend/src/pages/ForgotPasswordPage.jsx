import { useState } from 'react'
import { Link } from 'react-router-dom'
import { authApi } from '../api/endpoints'
import { parseApiError } from '../api/client'
import { Alert } from '../components/ui/Alert'
import { Button } from '../components/ui/Button'
import { FormField } from '../components/ui/FormField'
import { reglas } from '../utils/validators'

export function ForgotPasswordPage() {
  const [email, setEmail] = useState('')
  const [error, setError] = useState(null)
  const [mensaje, setMensaje] = useState(null)
  const [enviando, setEnviando] = useState(false)

  const enviar = async (e) => {
    e.preventDefault()
    const err = reglas.email(email)
    setError(err)
    if (err) return
    setEnviando(true)
    try {
      const r = await authApi.recuperar(email.trim())
      setMensaje(r.message) // mismo mensaje exista o no la cuenta
    } catch (ex) {
      setError(parseApiError(ex).message)
    } finally {
      setEnviando(false)
    }
  }

  return (
    <div className="auth-page">
      <section className="auth-card" aria-labelledby="titulo-recuperar">
        <h1 id="titulo-recuperar">Recuperar contraseña</h1>
        <p className="auth-card__sub">Le enviaremos un enlace de un solo uso y vigencia limitada.</p>
        {mensaje ? (
          <Alert tipo="exito">{mensaje}</Alert>
        ) : (
          <form onSubmit={enviar} noValidate>
            <FormField label="Correo institucional" type="email" name="email" autoComplete="email" required
              value={email} onChange={(e) => setEmail(e.target.value)} error={error} maxLength={120} autoFocus />
            <Button type="submit" cargando={enviando} className="btn--bloque">Enviar enlace</Button>
          </form>
        )}
        <p className="auth-card__link"><Link to="/login">Volver al inicio de sesión</Link></p>
      </section>
    </div>
  )
}
