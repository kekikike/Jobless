import api from '@/services/api'
import type { ModalidadOferta } from '@/types/models'

export interface ChatbotOfertaSugerida {
  id_oferta: number
  titulo: string
  empresa: string
  modalidad: ModalidadOferta
  salario: string | null
  afinidad: number
  coincidentes: string[]
  faltantes: string[]
}

export interface ChatbotRespuesta {
  respuesta: string
  intencion: string
  ofertas: ChatbotOfertaSugerida[]
  sugerencias: string[]
}

export async function enviarMensajeChatbot(mensaje: string): Promise<ChatbotRespuesta> {
  const { data } = await api.post<{ data: ChatbotRespuesta }>('/chatbot/mensaje', { mensaje })
  return data.data
}
