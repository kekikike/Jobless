import api from '@/services/api'
import type {
  AccionRefinamientoCarta,
  BorradorCarta,
  CartaPresentacion,
  ParametrosCartaIA,
} from '@/types/models'

export interface GenerarBorradorCartaPayload extends Partial<ParametrosCartaIA> {
  id_oferta: number
}

export async function listarCartas(): Promise<CartaPresentacion[]> {
  const { data } = await api.get<{ data: CartaPresentacion[] }>('/cartas')
  return data.data
}

export async function generarCartaIA(
  idOferta: number,
  tono: 'profesional' | 'cercano' | 'directo' = 'profesional',
): Promise<{ message: string; data: CartaPresentacion }> {
  const { data } = await api.post<{ message: string; data: CartaPresentacion }>('/cartas/generar', {
    id_oferta: idOferta,
    tono,
  })
  return data
}

export async function generarBorradorCarta(
  payload: GenerarBorradorCartaPayload,
): Promise<{ message: string; data: BorradorCarta }> {
  const { data } = await api.post<{ message: string; data: BorradorCarta }>(
    '/cartas/borrador',
    payload,
  )
  return data
}

export async function refinarCartaIA(
  id: number,
  accion: AccionRefinamientoCarta,
): Promise<{ message: string; data: BorradorCarta }> {
  const { data } = await api.post<{ message: string; data: BorradorCarta }>(
    `/cartas/${id}/refinar`,
    { accion },
  )
  return data
}

export async function crearCarta(payload: {
  titulo: string
  contenido: string
  id_oferta?: number | null
  generada_con_ia?: boolean
  parametros_ia?: ParametrosCartaIA | null
}): Promise<CartaPresentacion> {
  const { data } = await api.post<{ data: CartaPresentacion }>('/cartas', payload)
  return data.data
}

export async function actualizarCarta(
  id: number,
  payload: {
    titulo: string
    contenido: string
    id_oferta?: number | null
    generada_con_ia?: boolean
    parametros_ia?: ParametrosCartaIA | null
  },
): Promise<CartaPresentacion> {
  const { data } = await api.put<{ data: CartaPresentacion }>(`/cartas/${id}`, payload)
  return data.data
}

export async function eliminarCarta(id: number): Promise<void> {
  await api.delete(`/cartas/${id}`)
}
