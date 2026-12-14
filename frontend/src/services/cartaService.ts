import api from '@/services/api'
import type { CartaPresentacion } from '@/types/models'

export async function listarCartas(): Promise<CartaPresentacion[]> {
  const { data } = await api.get<{ data: CartaPresentacion[] }>('/cartas')
  return data.data
}

export async function generarCartaIA(
  idOferta: number,
  tono: 'profesional' | 'cercano' | 'directo' = 'profesional',
): Promise<{ message: string; data: CartaPresentacion }> {
  const { data } = await api.post<{ message: string; data: CartaPresentacion }>(
    '/cartas/generar',
    { id_oferta: idOferta, tono },
  )
  return data
}

export async function crearCarta(payload: {
  titulo: string
  contenido: string
  id_oferta?: number | null
}): Promise<CartaPresentacion> {
  const { data } = await api.post<{ data: CartaPresentacion }>('/cartas', payload)
  return data.data
}

export async function actualizarCarta(
  id: number,
  payload: { titulo: string; contenido: string; id_oferta?: number | null },
): Promise<CartaPresentacion> {
  const { data } = await api.put<{ data: CartaPresentacion }>(`/cartas/${id}`, payload)
  return data.data
}

export async function eliminarCarta(id: number): Promise<void> {
  await api.delete(`/cartas/${id}`)
}
