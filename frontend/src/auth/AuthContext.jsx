import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import { SESSION_EVENT, tokenStore } from '../api/client'
import { authApi } from '../api/endpoints'
import { AuthContext } from './context'


const MENSAJES_CIERRE = {
  SESSION_EXPIRED: 'Su sesión expiró por inactividad o tiempo máximo. Inicie sesión nuevamente.',
  SESSION_REVOKED: 'Su sesión fue cerrada por un administrador o por un cambio de contraseña.',
  UNAUTHENTICATED: 'Su sesión ya no es válida. Inicie sesión nuevamente.',
  IDLE: 'Su sesión se cerró por inactividad.',
}

const ACTIVIDAD = ['mousedown', 'keydown', 'touchstart', 'scroll']

export function AuthProvider({ children }) {
  const queryClient = useQueryClient()
  const [usuario, setUsuario] = useState(null)
  const [estado, setEstado] = useState(tokenStore.get() ? 'verificando' : 'anonimo')
  const [avisoCierre, setAvisoCierre] = useState(null)
  const [inactividadMin, setInactividadMin] = useState(30)
  const ultimaActividad = useRef(0)

  const terminarLocal = useCallback((motivo) => {
    tokenStore.clear()
    queryClient.clear()
    setUsuario(null)
    setEstado('anonimo')
    if (motivo) setAvisoCierre(MENSAJES_CIERRE[motivo] ?? MENSAJES_CIERRE.UNAUTHENTICATED)
  }, [queryClient])

  // Restaura la sesion al recargar: valida el token contra el servidor.
  useEffect(() => {
    if (estado !== 'verificando') return
    authApi.me()
      .then(({ data }) => {
        setUsuario(data.usuario)
        setInactividadMin(data.inactividad_minutos)
        setEstado('autenticado')
      })
      .catch(() => terminarLocal(null))
  }, [estado, terminarLocal])

  // El interceptor HTTP avisa cuando el servidor responde 401 (expirada/revocada).
  useEffect(() => {
    const onFin = (e) => terminarLocal(e.detail?.code ?? 'UNAUTHENTICATED')
    window.addEventListener(SESSION_EVENT, onFin)
    return () => window.removeEventListener(SESSION_EVENT, onFin)
  }, [terminarLocal])

  // Temporizador de inactividad en cliente, alineado con la expiracion del servidor.
  useEffect(() => {
    if (estado !== 'autenticado') return undefined
    const marcar = () => { ultimaActividad.current = Date.now() }
    marcar()
    ACTIVIDAD.forEach((ev) => window.addEventListener(ev, marcar, { passive: true }))
    const id = setInterval(() => {
      if (Date.now() - ultimaActividad.current > inactividadMin * 60_000) {
        authApi.logout().catch(() => {})
        terminarLocal('IDLE')
      }
    }, 30_000)
    return () => {
      ACTIVIDAD.forEach((ev) => window.removeEventListener(ev, marcar))
      clearInterval(id)
    }
  }, [estado, inactividadMin, terminarLocal])

  const login = useCallback(async (identificador, password) => {
    const { data } = await authApi.login(identificador, password)
    tokenStore.set(data.token)
    ultimaActividad.current = Date.now()
    setInactividadMin(data.inactividad_minutos)
    setUsuario(data.usuario)
    setAvisoCierre(null)
    setEstado('autenticado')
    return data.usuario
  }, [])

  const logout = useCallback(async () => {
    try { await authApi.logout() } finally { terminarLocal(null) }
  }, [terminarLocal])

  const value = useMemo(() => ({
    usuario,
    estado,
    esAdmin: usuario?.roles?.includes('Administrador') ?? false,
    avisoCierre,
    limpiarAviso: () => setAvisoCierre(null),
    actualizarUsuario: setUsuario,
    login,
    logout,
  }), [usuario, estado, avisoCierre, login, logout])

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
