import type {
  EnfasisCarta,
  IdiomaCarta,
  IdiomaOferta,
  LongitudCarta,
  ParametrosCartaIA,
  TonoCarta,
} from '@/types/models'

export const ETIQUETA_TONO: Record<TonoCarta, string> = {
  profesional: 'Profesional',
  cercano: 'Cercano',
  directo: 'Directo',
}

export const ETIQUETA_IDIOMA: Record<IdiomaCarta, string> = {
  auto: 'Idioma auto',
  es: 'Español',
  en: 'Inglés',
}

export const ETIQUETA_LONGITUD: Record<LongitudCarta, string> = {
  corta: 'Corta',
  media: 'Media',
}

export const ETIQUETA_ENFASIS: Record<EnfasisCarta, string> = {
  equilibrado: 'Equilibrado',
  tecnico: 'Técnico',
  proyectos: 'Proyectos',
  liderazgo: 'Liderazgo',
}

export const ETIQUETA_IDIOMA_OFERTA: Record<IdiomaOferta, string> = {
  es: 'Español',
  en: 'Inglés',
  otro: 'Otro idioma',
}

export function contarPalabras(texto: string): number {
  const coincidencias = texto.match(/[\p{L}\p{N}]+(?:['’\-][\p{L}\p{N}]+)*/gu)
  return coincidencias?.length ?? 0
}

export function etiquetasParametrosCarta(
  parametros: ParametrosCartaIA | null | undefined,
): string[] {
  if (!parametros) return []
  const etiquetas: string[] = []
  if (parametros.tono) etiquetas.push(`Tono ${ETIQUETA_TONO[parametros.tono] ?? parametros.tono}`)
  if (parametros.idioma) {
    etiquetas.push(
      parametros.idioma === 'auto'
        ? ETIQUETA_IDIOMA.auto
        : (ETIQUETA_IDIOMA[parametros.idioma] ?? parametros.idioma),
    )
  }
  if (parametros.longitud) etiquetas.push(`Longitud ${ETIQUETA_LONGITUD[parametros.longitud] ?? parametros.longitud}`)
  if (parametros.enfasis) etiquetas.push(`Enfoque ${ETIQUETA_ENFASIS[parametros.enfasis] ?? parametros.enfasis}`)
  return etiquetas
}

export function formatearFechaCarta(valor: string | null | undefined): string {
  if (!valor) return ''
  const fecha = new Date(valor)
  if (Number.isNaN(fecha.getTime())) return ''
  return fecha.toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric' })
}

export function normalizarTexto(valor: string): string {
  return valor
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .trim()
}

export function slugArchivo(valor: string): string {
  return valor
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-zA-Z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
}
