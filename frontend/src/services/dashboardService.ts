import api from '@/services/api'
import type { DashboardResumen } from '@/types/models'

export async function obtenerDashboard(dias?: number): Promise<DashboardResumen> {
  const { data } = await api.get<{ data: DashboardResumen }>('/dashboard', {
    params: dias ? { dias } : undefined,
  })
  return data.data
}
