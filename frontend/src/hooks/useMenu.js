import { useQuery } from '@tanstack/react-query'
import { panelApi } from '../api/endpoints'
import { useAuth } from '../auth/useAuth'

/** Menu dinamico cargado desde la BD segun los roles del usuario. */
export function useMenu() {
  const { estado } = useAuth()
  return useQuery({
    queryKey: ['menu'],
    queryFn: panelApi.menu,
    enabled: estado === 'autenticado',
    staleTime: 5 * 60_000,
  })
}
