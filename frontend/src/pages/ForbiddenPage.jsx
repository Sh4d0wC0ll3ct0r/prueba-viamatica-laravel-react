import { Link } from 'react-router-dom'

export function ForbiddenPage({ mensaje = 'No tiene permisos para acceder a esta sección.' }) {
  return (
    <section className="estado-pagina" aria-labelledby="t403">
      <p className="estado-pagina__codigo" aria-hidden="true">403</p>
      <h1 id="t403">Acceso denegado</h1>
      <p>{mensaje}</p>
      <Link className="btn btn--primario" to="/bienvenida">Ir al inicio</Link>
    </section>
  )
}
