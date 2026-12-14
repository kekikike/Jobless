import api from '@/services/api'
import type { ProyectoPortafolio } from '@/types/models'

export interface ProyectoPayload {
  titulo: string
  descripcion: string
  tecnologias: string[]
  url?: string | null
  repositorio_url?: string | null
}

export async function listarProyectos(): Promise<ProyectoPortafolio[]> {
  const { data } = await api.get<{ data: ProyectoPortafolio[] }>('/perfil/proyectos')
  return data.data
}

export async function crearProyecto(payload: ProyectoPayload): Promise<ProyectoPortafolio> {
  const { data } = await api.post<{ data: ProyectoPortafolio }>('/perfil/proyectos', payload)
  return data.data
}

export async function actualizarProyecto(
  id: number,
  payload: ProyectoPayload,
): Promise<ProyectoPortafolio> {
  const { data } = await api.put<{ data: ProyectoPortafolio }>(`/perfil/proyectos/${id}`, payload)
  return data.data
}

export async function eliminarProyecto(id: number): Promise<void> {
  await api.delete(`/perfil/proyectos/${id}`)
}
