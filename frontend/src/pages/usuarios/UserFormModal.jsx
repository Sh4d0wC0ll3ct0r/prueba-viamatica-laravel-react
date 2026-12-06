import { useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { usuariosApi } from '../../api/endpoints'
import { parseApiError } from '../../api/client'
import { useAuth } from '../../auth/useAuth'
import { Alert } from '../../components/ui/Alert'
import { Button } from '../../components/ui/Button'
import { FormField } from '../../components/ui/FormField'
import { Modal } from '../../components/ui/Modal'
import { erroresDeApi, reglas, validar } from '../../utils/validators'

const vacio = {
  nombres: '', apellidos: '', identificacion: '', fecha_nacimiento: '',
  user_name: '', password: '', password_confirmation: '', current_password: '', status: 'ACTIVO',
}

function desdeUsuario(u) {
  if (!u) return vacio
  return {
    ...vacio,
    nombres: u.persona?.nombres ?? '',
    apellidos: u.persona?.apellidos ?? '',
    identificacion: u.persona?.identificacion ?? '',
    fecha_nacimiento: u.persona?.fecha_nacimiento ?? '',
    user_name: u.user_name,
    status: u.status === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO',
  }
}

/**
 * Formulario de alta/edicion. Los campos visibles dependen de los permisos que el
 * servidor calcula para el usuario objetivo (permisos.editar_administrativo).
 */
export function UserFormModal({ abierto, usuario, onCerrar }) {
  const { usuario: actor, actualizarUsuario } = useAuth()
  const queryClient = useQueryClient()
  const esEdicion = !!usuario
  const esPropio = esEdicion && usuario.id === actor?.id
  const administrativo = !esEdicion || usuario.permisos?.editar_administrativo
  const [valores, setValores] = useState(() => desdeUsuario(usuario))
  const [errores, setErrores] = useState({})
  const [errorGeneral, setErrorGeneral] = useState(null)

  const mutacion = useMutation({
    mutationFn: (payload) => (esEdicion ? usuariosApi.actualizar(usuario.id, payload) : usuariosApi.crear(payload)),
    onSuccess: (u) => {
      queryClient.invalidateQueries({ queryKey: ['usuarios'] })
      if (u.id === actor?.id) actualizarUsuario((prev) => ({ ...prev, ...u }))
      onCerrar(esEdicion ? 'Usuario actualizado correctamente.' : `Usuario creado. Correo asignado: ${u.mail}`)
    },
    onError: (ex) => {
      const e = parseApiError(ex)
      setErrores(erroresDeApi(e.errors))
      setErrorGeneral(e.message)
    },
  })

  const cambiar = (e) => setValores((v) => ({ ...v, [e.target.name]: e.target.value }))

  const enviar = (e) => {
    e.preventDefault()
    setErrorGeneral(null)
    const cambiaClave = !esEdicion || valores.password !== ''
    const esquema = {
      nombres: reglas.nombre,
      apellidos: reglas.nombre,
      fecha_nacimiento: reglas.fechaNacimiento,
      user_name: reglas.userName,
      ...(administrativo && { identificacion: reglas.identificacion }),
      ...(cambiaClave && {
        password: reglas.password,
        password_confirmation: (v, t) => (v === t.password ? null : 'Las contraseñas no coinciden.'),
      }),
      ...(cambiaClave && esPropio && { current_password: (v) => reglas.requerido(v, 'Ingrese su contraseña actual.') }),
    }
    const errs = validar(valores, esquema)
    setErrores(errs)
    if (Object.keys(errs).length) return

    const persona = {
      nombres: valores.nombres, apellidos: valores.apellidos, fecha_nacimiento: valores.fecha_nacimiento,
      ...(administrativo && { identificacion: valores.identificacion }),
    }
    const payload = { user_name: valores.user_name, persona }
    if (cambiaClave) {
      payload.password = valores.password
      payload.password_confirmation = valores.password_confirmation
      if (esPropio) payload.current_password = valores.current_password
    }
    if (esEdicion && administrativo) payload.status = valores.status
    mutacion.mutate(payload)
  }

  return (
    <Modal abierto={abierto} titulo={esEdicion ? `Editar ${usuario.user_name}` : 'Nuevo usuario'} onCerrar={() => onCerrar()} ancho="lg">
      {errorGeneral && <Alert tipo="error">{errorGeneral}</Alert>}
      <form onSubmit={enviar} noValidate>
        <fieldset className="fieldset">
          <legend>Datos personales</legend>
          <div className="grid grid--2">
            <FormField label="Nombres" name="nombres" required value={valores.nombres} onChange={cambiar} error={errores.nombres} maxLength={60} />
            <FormField label="Apellidos" name="apellidos" required value={valores.apellidos} onChange={cambiar} error={errores.apellidos} maxLength={60}
              ayuda={!esEdicion ? 'Se usan para generar el correo: inicial + primer apellido + inicial del segundo.' : undefined} />
            <FormField label="Identificación" name="identificacion" required inputMode="numeric" maxLength={10}
              value={valores.identificacion} onChange={cambiar} error={errores.identificacion}
              disabled={!administrativo} ayuda={!administrativo ? 'Solo un administrador puede modificarla.' : undefined} />
            <FormField label="Fecha de nacimiento" name="fecha_nacimiento" type="date" required
              value={valores.fecha_nacimiento} onChange={cambiar} error={errores.fecha_nacimiento} />
          </div>
        </fieldset>

        <fieldset className="fieldset">
          <legend>Cuenta</legend>
          <div className="grid grid--2">
            <FormField label="Nombre de usuario" name="user_name" required autoComplete="off" maxLength={20}
              value={valores.user_name} onChange={cambiar} error={errores.user_name}
              ayuda="8-20 caracteres alfanuméricos, con una mayúscula y un número." />
            {esEdicion && administrativo && (
              <FormField as="select" label="Estado" name="status" value={valores.status} onChange={cambiar} error={errores.status}>
                <option value="ACTIVO">Activo</option>
                <option value="INACTIVO">Inactivo</option>
              </FormField>
            )}
            <FormField label={esEdicion ? 'Nueva contraseña (opcional)' : 'Contraseña'} name="password" type="password"
              autoComplete="new-password" required={!esEdicion} value={valores.password} onChange={cambiar} error={errores.password}
              ayuda="Mínimo 8 caracteres, una mayúscula, un carácter especial y sin espacios." />
            <FormField label="Confirmar contraseña" name="password_confirmation" type="password" autoComplete="new-password"
              required={!esEdicion} value={valores.password_confirmation} onChange={cambiar} error={errores.password_confirmation} />
            {esPropio && valores.password && (
              <FormField label="Contraseña actual" name="current_password" type="password" autoComplete="current-password" required
                value={valores.current_password} onChange={cambiar} error={errores.current_password} />
            )}
          </div>
        </fieldset>

        <div className="form-actions">
          <Button variante="secundario" onClick={() => onCerrar()}>Cancelar</Button>
          <Button type="submit" cargando={mutacion.isPending}>{esEdicion ? 'Guardar cambios' : 'Crear usuario'}</Button>
        </div>
      </form>
    </Modal>
  )
}
