import axios from 'axios'

const TOKEN_KEY = 'gu.token'

/**
 * Almacenamiento del token Bearer. Se usa localStorage para que la sesion sobreviva a
 * recargas y pestañas (con sesion unica por usuario, perder el token obligaria a esperar
 * a que expire). Riesgo: accesible ante XSS -> mitigado con expiracion corta en servidor,
 * revocacion, React (escapado por defecto) y sin HTML dinamico. Ver README.
 */
export const tokenStore = {
  get: () => {
    try { return localStorage.getItem(TOKEN_KEY) } catch { return null }
  },
  set: (t) => {
    try { localStorage.setItem(TOKEN_KEY, t) } catch { /* modo privado */ }
  },
  clear: () => {
    try { localStorage.removeItem(TOKEN_KEY) } catch { /* modo privado */ }
  },
}

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api/v1',
  headers: { Accept: 'application/json' },
  timeout: 60000,
})

api.interceptors.request.use((config) => {
  const token = tokenStore.get()
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

/** Evento global para que AuthContext reaccione a sesiones expiradas/revocadas. */
export const SESSION_EVENT = 'gu:session-ended'

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status
    const code = error.response?.data?.code
    const esLogin = error.config?.url?.includes('/auth/login')
    if (status === 401 && !esLogin && tokenStore.get()) {
      tokenStore.clear()
      window.dispatchEvent(new CustomEvent(SESSION_EVENT, { detail: { code } }))
    }
    return Promise.reject(error)
  },
)

/** Normaliza cualquier error a { message, code, errors, status } (contrato de la API). */
export function parseApiError(error) {
  if (!error?.response) {
    return { message: 'No se pudo conectar con el servidor. Verifique su conexión.', code: 'NETWORK_ERROR', errors: {}, status: 0 }
  }
  const { data, status } = error.response
  return {
    message: data?.message ?? 'Ocurrió un error inesperado.',
    code: data?.code ?? 'UNKNOWN',
    errors: data?.errors ?? {},
    status,
  }
}
