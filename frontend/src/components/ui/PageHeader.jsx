export function PageHeader({ titulo, descripcion, acciones }) {
  return (
    <header className="page-header">
      <div>
        <h1>{titulo}</h1>
        {descripcion && <p className="page-header__desc">{descripcion}</p>}
      </div>
      {acciones && <div className="page-header__acciones">{acciones}</div>}
    </header>
  )
}
