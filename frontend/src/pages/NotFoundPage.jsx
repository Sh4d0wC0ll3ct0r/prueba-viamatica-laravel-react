import { Link } from 'react-router-dom'

export function NotFoundPage() {
  return (
    <section className="estado-pagina" aria-labelledby="t404">
      <p className="estado-pagina__codigo" aria-hidden="true">404</p>
      <h1 id="t404">Página no encontrada</h1>
      <Link className="btn btn--primario" to="/">Volver</Link>
    </section>
  )
}
