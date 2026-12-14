import api from '@/services/api'
import type { EstadoPostulacion, Postulacion, TableroKanban } from '@/types/models'

export async function obtenerKanban(): Promise<TableroKanban> {
  const { data } = await api.get<{ data: TableroKanban }>('/kanban')
  return data.data
}

export async function crearPostulacion(payload: {
  id_oferta: number
  id_carta?: number | null
  estado?: EstadoPostulacion
  notas?: string | null
}): Promise<Postulacion> {
  const { data } = await api.post<{ data: Postulacion }>('/postulaciones', payload)
  return data.data
}

export async function actualizarEstadoPostulacion(
  id: number,
  payload: {
    estado?: EstadoPostulacion
    orden?: number
    notas?: string | null
    id_carta?: number | null
  },
): Promise<Postulacion> {
  const { data } = await api.patch<{ data: Postulacion }>(`/postulaciones/${id}/estado`, payload)
  return data.data
}

export async function eliminarPostulacion(id: number): Promise<void> {
  await api.delete(`/postulaciones/${id}`)
}
