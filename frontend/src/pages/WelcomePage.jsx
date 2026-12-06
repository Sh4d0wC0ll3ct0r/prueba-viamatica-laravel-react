import { useQuery } from '@tanstack/react-query'
import { panelApi } from '../api/endpoints'
import { parseApiError } from '../api/client'
import { Alert } from '../components/ui/Alert'
import { PageHeader } from '../components/ui/PageHeader'
import { Spinner } from '../components/ui/Spinner'
import { formatFechaHora, MOTIVOS_CIERRE } from '../utils/format'

export function WelcomePage() {
  const { data, isLoading, error, refetch } = useQuery({ queryKey: ['bienvenida'], queryFn: panelApi.bienvenida })

  if (isLoading) return <Spinner etiqueta="Cargando información…" />
  if (error) return <Alert tipo="error">{parseApiError(error).message} <button type="button" className="link-btn" onClick={() => refetch()}>Reintentar</button></Alert>

  const { usuario, sesion_actual: actual, ultima_sesion: ultima, intentos_fallidos: intentos } = data

  return (
    <>
      <PageHeader titulo={`Bienvenido, ${usuario.nombre_completo}`} descripcion={usuario.roles.join(', ')} />

      {intentos.antes_de_este_ingreso > 0 && (
        <Alert tipo="aviso" titulo="Atención">
          Se registraron {intentos.antes_de_este_ingreso} intento(s) fallido(s) antes de este ingreso.
          Si no fue usted, cambie su contraseña.
        </Alert>
      )}

      <div className="grid grid--3">
        <article className="card">
          <h2 className="card__titulo">Mis datos</h2>
          <dl className="dl">
            <dt>Usuario</dt><dd>{usuario.user_name}</dd>
            <dt>Correo</dt><dd>{usuario.mail}</dd>
            <dt>Identificación</dt><dd>{usuario.identificacion}</dd>
          </dl>
        </article>

        <article className="card">
          <h2 className="card__titulo">Sesiones</h2>
          <dl className="dl">
            <dt>Sesión actual desde</dt><dd>{formatFechaHora(actual.fecha_ingreso)}</dd>
            <dt>Expira (máximo)</dt><dd>{formatFechaHora(actual.expira_en)}</dd>
            <dt>Última sesión</dt>
            <dd>{ultima ? `${formatFechaHora(ultima.fecha_ingreso)} · ${MOTIVOS_CIERRE[ultima.motivo_cierre] ?? 'Abierta'}` : 'Este es su primer ingreso'}</dd>
          </dl>
        </article>

        <article className="card">
          <h2 className="card__titulo">Intentos fallidos</h2>
          <dl className="dl">
            <dt>Antes de este ingreso</dt><dd>{intentos.antes_de_este_ingreso}</dd>
            <dt>Últimos 30 días</dt><dd>{intentos.ultimos_30_dias}</dd>
            <dt>Último intento fallido</dt><dd>{formatFechaHora(intentos.ultimo_intento_fallido)}</dd>
          </dl>
        </article>
      </div>
    </>
  )
}
