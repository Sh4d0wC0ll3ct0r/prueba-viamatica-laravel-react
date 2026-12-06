import { useState } from 'react'
import { NavLink, Outlet } from 'react-router-dom'
import { useAuth } from '../../auth/useAuth'
import { useMenu } from '../../hooks/useMenu'
import { Spinner } from '../ui/Spinner'

const ICONOS = { home: '⌂', chart: '▤', users: '☰', upload: '⇪' }

export function AppLayout() {
  const { usuario, logout } = useAuth()
  const { data: menu, isLoading, isError } = useMenu()
  const [abierto, setAbierto] = useState(false)
  const [saliendo, setSaliendo] = useState(false)

  const salir = async () => {
    setSaliendo(true)
    await logout()
  }

  return (
    <div className="layout">
      <a href="#contenido" className="skip-link">Saltar al contenido</a>
      <header className="topbar">
        <button
          type="button"
          className="topbar__menu-btn"
          aria-expanded={abierto}
          aria-controls="nav-principal"
          onClick={() => setAbierto((v) => !v)}
        >
          <span aria-hidden="true">☰</span><span className="sr-only">Menú</span>
        </button>
        <span className="topbar__marca">Gestión de Usuarios</span>
        <div className="topbar__usuario">
          <span className="topbar__nombre" title={usuario?.mail}>{usuario?.user_name}</span>
          <button type="button" className="btn btn--secundario btn--sm" onClick={salir} disabled={saliendo}>
            {saliendo ? 'Saliendo…' : 'Cerrar sesión'}
          </button>
        </div>
      </header>

      <nav id="nav-principal" className={`sidebar ${abierto ? 'sidebar--abierto' : ''}`} aria-label="Navegación principal">
        {isLoading && <Spinner etiqueta="Cargando menú…" />}
        {isError && <p className="sidebar__error">No se pudo cargar el menú.</p>}
        <ul>
          {menu?.map((op) => (
            <li key={op.id}>
              <NavLink to={op.ruta} onClick={() => setAbierto(false)} className={({ isActive }) => `nav-link ${isActive ? 'nav-link--activo' : ''}`}>
                <span className="nav-link__icono" aria-hidden="true">{ICONOS[op.icono] ?? '•'}</span>
                {op.nombre}
              </NavLink>
            </li>
          ))}
        </ul>
      </nav>

      <main id="contenido" className="contenido" tabIndex={-1}>
        <Outlet />
      </main>
    </div>
  )
}
