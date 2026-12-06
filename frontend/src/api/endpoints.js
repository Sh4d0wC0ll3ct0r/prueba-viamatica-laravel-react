import { api } from './client'

const data = (r) => r.data

export const authApi = {
  login: (login, password) => api.post('/auth/login', { login, password }).then(data),
  logout: () => api.post('/auth/logout').then(data),
  me: () => api.get('/auth/me').then(data),
  recuperar: (email) => api.post('/auth/recuperar', { email }).then(data),
  restablecer: (payload) => api.post('/auth/restablecer', payload).then(data),
}

export const panelApi = {
  menu: () => api.get('/menu').then((r) => r.data.data),
  bienvenida: () => api.get('/bienvenida').then((r) => r.data.data),
  dashboard: (dias) => api.get('/dashboard', { params: { dias } }).then((r) => r.data.data),
}

export const usuariosApi = {
  listar: (params) => api.get('/usuarios', { params }).then(data),
  crear: (payload) => api.post('/usuarios', payload).then((r) => r.data.data),
  actualizar: (id, payload) => api.patch(`/usuarios/${id}`, payload).then((r) => r.data.data),
  eliminar: (id) => api.delete(`/usuarios/${id}`),
  restaurar: (id) => api.post(`/usuarios/${id}/restaurar`).then((r) => r.data.data),
  desbloquear: (id) => api.post(`/usuarios/${id}/desbloquear`).then((r) => r.data.data),
  revocarSesiones: (id) => api.post(`/usuarios/${id}/revocar-sesiones`).then(data),
}

export const cargasApi = {
  listar: () => api.get('/cargas-masivas').then(data),
  subir: (archivo) => {
    const form = new FormData()
    form.append('archivo', archivo)
    return api.post('/cargas-masivas', form).then((r) => r.data.data)
  },
  plantilla: () => api.get('/cargas-masivas/plantilla', { responseType: 'blob' }).then((r) => r.data),
}
