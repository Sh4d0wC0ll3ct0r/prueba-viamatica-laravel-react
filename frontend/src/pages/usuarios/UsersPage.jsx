import { useState } from 'react'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { usuariosApi } from '../../api/endpoints'
import { parseApiError } from '../../api/client'
import { useAuth } from '../../auth/useAuth'
import { useDebounce } from '../../hooks/useDebounce'
import { Alert } from '../../components/ui/Alert'
import { Button } from '../../components/ui/Button'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { EmptyState } from '../../components/ui/EmptyState'
import { FormField } from '../../components/ui/FormField'
import { PageHeader } from '../../components/ui/PageHeader'
import { Pagination } from '../../components/ui/Pagination'
import { Spinner } from '../../components/ui/Spinner'
import { StatusBadge } from '../../components/ui/StatusBadge'
import { formatFechaHora } from '../../utils/format'
import { UserFormModal } from './UserFormModal'

const ORDENES = [
  ['-created_at', 'Más recientes'],
  ['created_at', 'Más antiguos'],
  ['apellidos', 'Apellidos (A-Z)'],
  ['-apellidos', 'Apellidos (Z-A)'],
  ['user_name', 'Usuario (A-Z)'],
  ['-last_login_at', 'Último ingreso'],
]

const ACCIONES = {
  eliminar: { titulo: 'Eliminar usuario', texto: (u) => `Se eliminará (de forma lógica) la cuenta ${u.user_name} y se cerrarán sus sesiones.`, boton: 'Eliminar', peligro: true, fn: (u) => usuariosApi.eliminar(u.id), ok: 'Usuario eliminado.' },
  restaurar: { titulo: 'Restaurar usuario', texto: (u) => `Se restaurará la cuenta ${u.user_name}.`, boton: 'Restaurar', fn: (u) => usuariosApi.restaurar(u.id), ok: 'Usuario restaurado.' },
  desbloquear: { titulo: 'Desbloquear cuenta', texto: (u) => `Se desbloqueará ${u.user_name} y se reiniciarán sus intentos fallidos.`, boton: 'Desbloquear', fn: (u) => usuariosApi.desbloquear(u.id), ok: 'Cuenta desbloqueada.' },
  revocar: { titulo: 'Cerrar sesión del usuario', texto: (u) => `Se revocará la sesión activa de ${u.user_name}.`, boton: 'Revocar', peligro: true, fn: (u) => usuariosApi.revocarSesiones(u.id), ok: 'Sesión revocada.' },
}

export function UsersPage() {
  const { esAdmin } = useAuth()
  const queryClient = useQueryClient()
  const [filtros, setFiltros] = useState({ buscar: '', status: '', rol: '', orden: '-created_at', por_pagina: 10, eliminados: false })
  const [pagina, setPagina] = useState(1)
  const [formulario, setFormulario] = useState(null) // null | { usuario?: {...} }
  const [confirmacion, setConfirmacion] = useState(null) // { accion, usuario }
  const [aviso, setAviso] = useState(null)
  const buscar = useDebounce(filtros.buscar)

  const params = {
    page: pagina, por_pagina: filtros.por_pagina, orden: filtros.orden,
    ...(buscar && { buscar }), ...(filtros.status && { status: filtros.status }),
    ...(filtros.rol && { rol: filtros.rol }), ...(filtros.eliminados && { eliminados: 1 }),
  }

  const { data, isLoading, isFetching, error, refetch } = useQuery({
    queryKey: ['usuarios', params],
    queryFn: () => usuariosApi.listar(params),
    placeholderData: keepPreviousData,
  })

  const accion = useMutation({
    mutationFn: ({ accion: a, usuario }) => ACCIONES[a].fn(usuario),
    onSuccess: (_, { accion: a }) => {
      setAviso({ tipo: 'exito', texto: ACCIONES[a].ok })
      setConfirmacion(null)
      queryClient.invalidateQueries({ queryKey: ['usuarios'] })
    },
    onError: (ex) => {
      setAviso({ tipo: 'error', texto: parseApiError(ex).message })
      setConfirmacion(null)
    },
  })

  const cambiarFiltro = (e) => {
    const { name, value, type, checked } = e.target
    setFiltros((f) => ({ ...f, [name]: type === 'checkbox' ? checked : value }))
    setPagina(1)
  }

  const usuarios = data?.data ?? []

  return (
    <>
      <PageHeader
        titulo={esAdmin ? 'Mantenimiento de usuarios' : 'Mi cuenta'}
        descripcion={esAdmin ? 'Administre las cuentas de usuarios comunes.' : 'Consulte y actualice sus datos permitidos.'}
        acciones={esAdmin && <Button onClick={() => setFormulario({})}>+ Nuevo usuario</Button>}
      />

      {aviso && <Alert tipo={aviso.tipo} onCerrar={() => setAviso(null)}>{aviso.texto}</Alert>}

      {esAdmin && (
        <form className="filtros" role="search" onSubmit={(e) => e.preventDefault()} aria-label="Filtros de usuarios">
          <FormField label="Buscar" name="buscar" type="search" placeholder="Nombre, correo, usuario o identificación"
            value={filtros.buscar} onChange={cambiarFiltro} maxLength={100} className="filtros__buscar" />
          <FormField as="select" label="Estado" name="status" value={filtros.status} onChange={cambiarFiltro}>
            <option value="">Todos</option>
            <option value="ACTIVO">Activo</option>
            <option value="BLOQUEADO">Bloqueado</option>
            <option value="INACTIVO">Inactivo</option>
          </FormField>
          <FormField as="select" label="Rol" name="rol" value={filtros.rol} onChange={cambiarFiltro}>
            <option value="">Todos</option>
            <option value="Administrador">Administrador</option>
            <option value="Usuario">Usuario</option>
          </FormField>
          <FormField as="select" label="Ordenar por" name="orden" value={filtros.orden} onChange={cambiarFiltro}>
            {ORDENES.map(([v, t]) => <option key={v} value={v}>{t}</option>)}
          </FormField>
          <FormField as="select" label="Por página" name="por_pagina" value={filtros.por_pagina} onChange={cambiarFiltro}>
            {[10, 25, 50].map((n) => <option key={n} value={n}>{n}</option>)}
          </FormField>
          <label className="check">
            <input type="checkbox" name="eliminados" checked={filtros.eliminados} onChange={cambiarFiltro} /> Ver eliminados
          </label>
        </form>
      )}

      {isLoading ? (
        <Spinner etiqueta="Cargando usuarios…" />
      ) : error ? (
        <Alert tipo="error">{parseApiError(error).message} <button type="button" className="link-btn" onClick={() => refetch()}>Reintentar</button></Alert>
      ) : usuarios.length === 0 ? (
        <EmptyState titulo="No se encontraron usuarios">Ajuste los filtros o cree un usuario nuevo.</EmptyState>
      ) : (
        <div className={`tabla-wrap ${isFetching ? 'tabla-wrap--cargando' : ''}`} aria-busy={isFetching}>
          <table className="tabla tabla--responsive">
            <caption className="sr-only">Listado de usuarios</caption>
            <thead>
              <tr>
                <th scope="col">Nombre</th>
                <th scope="col">Identificación</th>
                <th scope="col">Usuario / correo</th>
                <th scope="col">Rol</th>
                <th scope="col">Estado</th>
                <th scope="col">Último ingreso</th>
                <th scope="col"><span className="sr-only">Acciones</span></th>
              </tr>
            </thead>
            <tbody>
              {usuarios.map((u) => (
                <tr key={u.id}>
                  <td data-label="Nombre">{u.persona?.nombre_completo}</td>
                  <td data-label="Identificación">{u.persona?.identificacion}</td>
                  <td data-label="Usuario"><strong>{u.user_name}</strong><br /><span className="texto-sec">{u.mail}</span></td>
                  <td data-label="Rol">{u.roles?.join(', ')}</td>
                  <td data-label="Estado">
                    {u.deleted_at ? <span className="badge badge--neutro">Eliminado</span> : <StatusBadge status={u.status} />}
                    {u.session_active && <span className="badge badge--info" title="Sesión activa">en línea</span>}
                  </td>
                  <td data-label="Último ingreso">{formatFechaHora(u.last_login_at)}</td>
                  <td className="tabla__celda-acciones">
                    <div className="tabla__acciones">
                    {u.deleted_at ? (
                      u.permisos?.desbloquear && <Button variante="secundario" tamano="sm" onClick={() => setConfirmacion({ accion: 'restaurar', usuario: u })}>Restaurar</Button>
                    ) : (
                      <>
                        {u.permisos?.editar && <Button variante="secundario" tamano="sm" onClick={() => setFormulario({ usuario: u })}>Editar</Button>}
                        {u.permisos?.desbloquear && u.status === 'BLOQUEADO' && <Button variante="secundario" tamano="sm" onClick={() => setConfirmacion({ accion: 'desbloquear', usuario: u })}>Desbloquear</Button>}
                        {u.permisos?.revocar_sesiones && u.session_active && <Button variante="secundario" tamano="sm" onClick={() => setConfirmacion({ accion: 'revocar', usuario: u })}>Cerrar sesión</Button>}
                        {u.permisos?.eliminar && <Button variante="peligro-texto" tamano="sm" onClick={() => setConfirmacion({ accion: 'eliminar', usuario: u })}>Eliminar</Button>}
                      </>
                    )}
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <Pagination meta={data?.meta} onCambiar={setPagina} />

      {formulario && (
        <UserFormModal
          abierto
          usuario={formulario.usuario}
          onCerrar={(mensaje) => {
            setFormulario(null)
            if (mensaje) setAviso({ tipo: 'exito', texto: mensaje })
          }}
        />
      )}

      {confirmacion && (
        <ConfirmDialog
          abierto
          titulo={ACCIONES[confirmacion.accion].titulo}
          mensaje={ACCIONES[confirmacion.accion].texto(confirmacion.usuario)}
          textoConfirmar={ACCIONES[confirmacion.accion].boton}
          peligro={ACCIONES[confirmacion.accion].peligro}
          cargando={accion.isPending}
          onConfirmar={() => accion.mutate(confirmacion)}
          onCancelar={() => setConfirmacion(null)}
        />
      )}
    </>
  )
}
