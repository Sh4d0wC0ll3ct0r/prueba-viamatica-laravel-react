import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { useAuth } from './useAuth'
import { useMenu } from '../hooks/useMenu'
import { Spinner } from '../components/ui/Spinner'
import { ForbiddenPage } from '../pages/ForbiddenPage'

/** Exige sesion. Muestra un cargador mientras se valida el token guardado. */
export function ProtectedRoute() {
  const { estado } = useAuth()
  const location = useLocation()

  if (estado === 'verificando') return <Spinner pantallaCompleta etiqueta="Verificando sesión…" />
  if (estado !== 'autenticado') return <Navigate to="/login" replace state={{ desde: location.pathname }} />
  return <Outlet />
}

/**
 * Exige que la ruta exista en el menu del usuario (cargado de la BD segun su rol).
 * Es solo UX: el servidor vuelve a autorizar cada peticion.
 */
export function RequireMenuOption({ ruta, children }) {
  const { data: menu, isLoading, isError } = useMenu()
  if (isLoading) return <Spinner etiqueta="Cargando permisos…" />
  if (isError) return <ForbiddenPage mensaje="No se pudieron cargar los permisos." />
  if (!menu?.some((o) => o.ruta === ruta)) return <ForbiddenPage />
  return children
}

/** Rutas publicas (login, recuperacion): si ya hay sesion se redirige al inicio. */
export function PublicOnlyRoute() {
  const { estado } = useAuth()
  if (estado === 'verificando') return <Spinner pantallaCompleta etiqueta="Verificando sesión…" />
  if (estado === 'autenticado') return <Navigate to="/bienvenida" replace />
  return <Outlet />
}
