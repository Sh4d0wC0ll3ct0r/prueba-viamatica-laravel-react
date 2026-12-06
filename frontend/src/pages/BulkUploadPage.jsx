import { useRef, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { cargasApi } from '../api/endpoints'
import { parseApiError } from '../api/client'
import { Alert } from '../components/ui/Alert'
import { Button } from '../components/ui/Button'
import { EmptyState } from '../components/ui/EmptyState'
import { PageHeader } from '../components/ui/PageHeader'
import { Spinner } from '../components/ui/Spinner'
import { StatCard } from '../components/ui/StatCard'
import { formatFechaHora } from '../utils/format'

const MAX_MB = 5
const FILTROS = { TODOS: 'Todas', ERROR: 'Errores', DUPLICADO: 'Duplicados', CREADO: 'Creadas' }

export function BulkUploadPage() {
  const queryClient = useQueryClient()
  const inputRef = useRef(null)
  const [archivo, setArchivo] = useState(null)
  const [errorArchivo, setErrorArchivo] = useState(null)
  const [filtro, setFiltro] = useState('TODOS')

  const historial = useQuery({ queryKey: ['cargas'], queryFn: cargasApi.listar })

  const subir = useMutation({
    mutationFn: cargasApi.subir,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['cargas'] })
      queryClient.invalidateQueries({ queryKey: ['usuarios'] })
      setArchivo(null)
      if (inputRef.current) inputRef.current.value = ''
    },
  })

  const elegir = (e) => {
    const f = e.target.files?.[0] ?? null
    setErrorArchivo(null)
    subir.reset()
    if (f && !/\.(csv|xlsx)$/i.test(f.name)) {
      setErrorArchivo('Solo se permiten archivos .csv o .xlsx.')
      return setArchivo(null)
    }
    if (f && f.size > MAX_MB * 1024 * 1024) {
      setErrorArchivo(`El archivo supera ${MAX_MB} MB.`)
      return setArchivo(null)
    }
    setArchivo(f)
  }

  const descargarPlantilla = async () => {
    const blob = await cargasApi.plantilla()
    const url = URL.createObjectURL(blob)
    const a = Object.assign(document.createElement('a'), { href: url, download: 'plantilla_usuarios.csv' })
    a.click()
    URL.revokeObjectURL(url)
  }

  const resultado = subir.data
  const filas = (resultado?.detalle ?? []).filter((d) => filtro === 'TODOS' || d.estado === filtro)

  return (
    <>
      <PageHeader
        titulo="Carga masiva de usuarios"
        descripcion="Importe usuarios comunes desde CSV o XLSX. Las filas se validan individualmente; reprocesar un archivo no duplica cuentas."
        acciones={<Button variante="secundario" onClick={descargarPlantilla}>Descargar plantilla</Button>}
      />

      <section className="card" aria-labelledby="t-subir">
        <h2 id="t-subir" className="card__titulo">Subir archivo</h2>
        <p className="texto-sec">
          Columnas: <code>identificacion, nombres, apellidos, fecha_nacimiento, user_name</code> y opcional <code>password</code>.
          Si la contraseña se omite, el usuario la define con “¿Olvidó su contraseña?”.
        </p>
        <form className="upload" onSubmit={(e) => { e.preventDefault(); if (archivo) subir.mutate(archivo) }}>
          <label className="upload__zona">
            <input ref={inputRef} type="file" accept=".csv,.xlsx" onChange={elegir} aria-describedby="upload-ayuda" />
            <span id="upload-ayuda">{archivo ? `${archivo.name} (${(archivo.size / 1024).toFixed(1)} KB)` : `Seleccione un archivo .csv o .xlsx (máx. ${MAX_MB} MB)`}</span>
          </label>
          <Button type="submit" cargando={subir.isPending} disabled={!archivo}>Procesar</Button>
        </form>
        {errorArchivo && <Alert tipo="error">{errorArchivo}</Alert>}
        {subir.isError && <Alert tipo="error">{parseApiError(subir.error).message}</Alert>}
        {subir.isPending && <Spinner etiqueta="Validando y guardando filas…" />}
      </section>

      {resultado && (
        <section className="card" aria-labelledby="t-resultado">
          <h2 id="t-resultado" className="card__titulo">Resultado: {resultado.nombre_archivo}</h2>
          <div className="grid grid--4">
            <StatCard etiqueta="Filas procesadas" valor={resultado.total_filas} />
            <StatCard etiqueta="Creadas" valor={resultado.creados} tono="ok" />
            <StatCard etiqueta="Duplicadas (omitidas)" valor={resultado.duplicados} tono="aviso" />
            <StatCard etiqueta="Con errores" valor={resultado.errores} tono="critico" />
          </div>

          <div className="segmentado" role="group" aria-label="Filtrar filas">
            {Object.entries(FILTROS).map(([k, t]) => (
              <button key={k} type="button" className={`segmentado__op ${filtro === k ? 'segmentado__op--activo' : ''}`} aria-pressed={filtro === k} onClick={() => setFiltro(k)}>{t}</button>
            ))}
          </div>

          {filas.length === 0 ? <EmptyState titulo="No hay filas en esta categoría" /> : (
            <div className="tabla-wrap">
              <table className="tabla tabla--responsive">
                <caption className="sr-only">Detalle por fila</caption>
                <thead><tr><th scope="col">Fila</th><th scope="col">Identificación</th><th scope="col">Estado</th><th scope="col">Detalle</th></tr></thead>
                <tbody>
                  {filas.map((d) => (
                    <tr key={d.fila}>
                      <td data-label="Fila">{d.fila}</td>
                      <td data-label="Identificación">{d.identificacion || '—'}</td>
                      <td data-label="Estado"><span className={`badge badge--${d.estado === 'CREADO' ? 'ok' : d.estado === 'ERROR' ? 'critico' : 'aviso'}`}>{d.estado}</span></td>
                      <td data-label="Detalle">{d.mail ? `Correo: ${d.mail}` : <ul className="lista-errores">{d.mensajes?.map((m) => <li key={m}>{m}</li>)}</ul>}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </section>
      )}

      <section className="card" aria-labelledby="t-historial">
        <h2 id="t-historial" className="card__titulo">Historial de cargas</h2>
        {historial.isLoading ? <Spinner /> : historial.isError ? <Alert tipo="error">{parseApiError(historial.error).message}</Alert> :
          historial.data.data.length === 0 ? <EmptyState titulo="Aún no hay cargas" /> : (
            <div className="tabla-wrap">
              <table className="tabla tabla--responsive">
                <thead><tr><th scope="col">Fecha</th><th scope="col">Archivo</th><th scope="col">Por</th><th scope="col">Filas</th><th scope="col">Creadas</th><th scope="col">Duplicadas</th><th scope="col">Errores</th></tr></thead>
                <tbody>
                  {historial.data.data.map((c) => (
                    <tr key={c.id}>
                      <td data-label="Fecha">{formatFechaHora(c.created_at)}</td>
                      <td data-label="Archivo">{c.nombre_archivo}</td>
                      <td data-label="Por">{c.usuario}</td>
                      <td data-label="Filas">{c.total_filas}</td>
                      <td data-label="Creadas">{c.creados}</td>
                      <td data-label="Duplicadas">{c.duplicados}</td>
                      <td data-label="Errores">{c.errores}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
      </section>
    </>
  )
}
