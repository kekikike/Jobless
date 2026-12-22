import api from '@/services/api'
import type { FuentePortal, OfertaLaboral, RegistroError } from '@/types/models'

export interface FuentePayload {
  nombre?: string
  url_base?: string
  conector?: string | null
  activa?: boolean
  frecuencia_minutos?: number
}

export interface TareaIngestaItem {
  id_tarea: number
  id_fuente: number | null
  fuente: string
  estado: string
  ofertas_extraidas: number
  ofertas_nuevas: number
  fecha_inicio: string | null
  fecha_fin: string | null
}

export async function listarFuentes(): Promise<FuentePortal[]> {
  const { data } = await api.get<{ data: FuentePortal[] }>('/fuentes')
  return data.data
}

export async function crearFuente(payload: FuentePayload): Promise<FuentePortal> {
  const { data } = await api.post<{ data: FuentePortal }>('/fuentes', payload)
  return data.data
}

export async function actualizarFuente(id: number, payload: FuentePayload): Promise<FuentePortal> {
  const { data } = await api.put<{ data: FuentePortal }>(`/fuentes/${id}`, payload)
  return data.data
}

export async function eliminarFuente(id: number): Promise<void> {
  await api.delete(`/fuentes/${id}`)
}

export async function ingerirUrl(payload: {
  url: string
  id_fuente?: number | null
  usar_ia?: boolean
}): Promise<{ estado: string; message: string; data: OfertaLaboral }> {
  const { data } = await api.post<{ estado: string; message: string; data: OfertaLaboral }>(
    '/ingesta/url',
    payload,
  )
  return data
}

export async function ejecutarFuentes(idFuente?: number): Promise<{
  fuentes: number
  procesadas: number
  extraidas: number
  creadas: number
  duplicadas: number
  errores: number
}> {
  const { data } = await api.post<{
    data: {
      fuentes: number
      procesadas: number
      extraidas: number
      creadas: number
      duplicadas: number
      errores: number
    }
  }>('/ingesta/ejecutar', idFuente ? { id_fuente: idFuente } : {})
  return data.data
}

export async function listarErrores(): Promise<RegistroError[]> {
  const { data } = await api.get<{ data: RegistroError[] }>('/monitoreo/errores')
  return data.data
}

export async function resolverError(id: number): Promise<RegistroError> {
  const { data } = await api.patch<{ data: RegistroError }>(`/monitoreo/errores/${id}/resolver`)
  return data.data
}

export async function listarTareas(): Promise<TareaIngestaItem[]> {
  const { data } = await api.get<{ data: TareaIngestaItem[] }>('/monitoreo/tareas')
  return data.data
}
