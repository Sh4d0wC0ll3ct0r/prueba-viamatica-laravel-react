import { useState } from 'react'
import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { panelApi } from '../api/endpoints'
import { parseApiError } from '../api/client'
import { Alert } from '../components/ui/Alert'
import { DailyBarChart } from '../components/ui/DailyBarChart'
import { EmptyState } from '../components/ui/EmptyState'
import { PageHeader } from '../components/ui/PageHeader'
import { Spinner } from '../components/ui/Spinner'
import { StatCard } from '../components/ui/StatCard'
import { StatusBadge } from '../components/ui/StatusBadge'

const PERIODOS = [7, 14, 30]

export function DashboardPage() {
  const [dias, setDias] = useState(7)
  const { data, isLoading, error, isFetching, refetch } = useQuery({
    queryKey: ['dashboard', dias],
    queryFn: () => panelApi.dashboard(dias),
    placeholderData: keepPreviousData,
    refetchInterval: 60_000,
  })

  return (
    <>
      <PageHeader
        titulo="Dashboard"
        descripcion="Indicadores calculados en el servidor."
        acciones={
          <div className="segmentado" role="group" aria-label="Periodo">
            {PERIODOS.map((p) => (
              <button key={p} type="button" className={`segmentado__op ${dias === p ? 'segmentado__op--activo' : ''}`} aria-pressed={dias === p} onClick={() => setDias(p)}>{p} días</button>
            ))}
          </div>
        }
      />

      {isLoading ? <Spinner etiqueta="Calculando indicadores…" /> : error ? (
        <Alert tipo="error">{parseApiError(error).message} <button type="button" className="link-btn" onClick={() => refetch()}>Reintentar</button></Alert>
      ) : (
        <div aria-busy={isFetching}>
          <h2 className="seccion-titulo">Cuentas</h2>
          <div className="grid grid--4">
            <StatCard etiqueta="Total de cuentas" valor={data.cuentas.total} detalle={`${data.cuentas.eliminadas} eliminadas`} />
            <StatCard etiqueta="Activas" valor={data.cuentas.activas} tono="ok" />
            <StatCard etiqueta="Bloqueadas" valor={data.cuentas.bloqueadas} tono="critico" />
            <StatCard etiqueta="Inactivas" valor={data.cuentas.inactivas} />
          </div>

          <h2 className="seccion-titulo">Sesiones e intentos (últimos {data.periodo_dias} días)</h2>
          <div className="grid grid--4">
            <StatCard etiqueta="Sesiones activas ahora" valor={data.sesiones.activas} tono="ok" />
            <StatCard etiqueta="Sesiones iniciadas" valor={data.sesiones.iniciadas_periodo} detalle={`${data.sesiones.expiradas_periodo} expiradas · ${data.sesiones.revocadas_periodo} revocadas`} />
            <StatCard etiqueta="Intentos fallidos" valor={data.intentos.fallidos_periodo} detalle={`${data.intentos.fallidos_hoy} hoy`} tono="aviso" />
            <StatCard etiqueta="Bloqueos automáticos" valor={data.intentos.bloqueos_periodo} tono="critico" />
          </div>

          <div className="grid grid--dash">
            <section className="card" aria-labelledby="t-serie">
              <h2 id="t-serie" className="card__titulo">Accesos por día</h2>
              <DailyBarChart datos={data.serie_diaria} />
            </section>
            <section className="card" aria-labelledby="t-top">
              <h2 id="t-top" className="card__titulo">Más intentos fallidos</h2>
              {data.top_fallidos.length === 0 ? <EmptyState titulo="Sin intentos fallidos en el periodo" /> : (
                <table className="tabla">
                  <thead><tr><th scope="col">Usuario</th><th scope="col">Estado</th><th scope="col" className="num">Fallidos</th></tr></thead>
                  <tbody>
                    {data.top_fallidos.map((u) => (
                      <tr key={u.id}><td>{u.user_name}</td><td><StatusBadge status={u.status} /></td><td className="num">{u.fallidos}</td></tr>
                    ))}
                  </tbody>
                </table>
              )}
            </section>
          </div>
        </div>
      )}
    </>
  )
}
