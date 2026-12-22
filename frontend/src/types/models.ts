export type TipoHabilidad =
  'lenguaje' | 'framework' | 'base_de_datos' | 'herramienta' | 'cloud' | 'otro'

export type NivelHabilidad = 'basico' | 'intermedio' | 'avanzado'

export type NivelIdioma = 'basico' | 'intermedio' | 'avanzado' | 'nativo'

export interface Rol {
  id_rol: number
  nombre: string
}

export interface EnlaceProfesional {
  id_enlace: number
  id_perfil: number
  tipo: string
  url: string
}

export interface Formacion {
  id_formacion: number
  id_perfil: number
  institucion: string
  titulo: string
  fecha_inicio: string
  fecha_fin: string | null
}

export interface Experiencia {
  id_experiencia: number
  id_perfil: number
  empresa: string
  cargo: string
  descripcion: string | null
  fecha_inicio: string
  fecha_fin: string | null
}

export interface Habilidad {
  id_habilidad: number
  nombre: string
  tipo: TipoHabilidad
  nivel?: NivelHabilidad
  anios_experiencia?: number
}

export interface HabilidadSyncItem {
  id_habilidad: number
  nivel: NivelHabilidad
  anios_experiencia: number
}

export interface Idioma {
  id_idioma: number
  nombre: string
  nivel?: NivelIdioma
}

export interface IdiomaSyncItem {
  id_idioma: number
  nivel: NivelIdioma
}

export interface Perfil {
  id_perfil: number
  id_usuario: number
  titular: string | null
  resumen: string | null
  ubicacion: string | null
  created_at: string | null
  updated_at: string | null
  enlaces?: EnlaceProfesional[]
  formaciones?: Formacion[]
  experiencias?: Experiencia[]
  habilidades?: Habilidad[]
  idiomas?: Idioma[]
  proyectos?: ProyectoPortafolio[]
}

export interface ProyectoPortafolio {
  id_proyecto: number
  id_usuario: number
  nombre: string
  titulo: string
  descripcion: string
  tecnologias: string[]
  url: string | null
  created_at: string | null
}

export type TipoFuente = 'bolsa_local' | 'remoto' | 'freelance'
export type ModalidadOferta = 'remoto' | 'local' | 'hibrido' | 'freelance'
export type IdiomaOferta = 'es' | 'en' | 'otro'
export type EstadoPostulacion = 'postulado' | 'en_revision' | 'entrevista' | 'oferta' | 'cerrado'

export interface FuentePortal {
  id_fuente: number
  id_usuario: number | null
  es_base: boolean
  puede_editar: boolean
  puede_eliminar: boolean
  nombre: string
  url_base: string
  url?: string
  conector?: string | null
  activa: boolean
  frecuencia_minutos: number
  ofertas_count?: number
  created_at: string | null
}

export interface OfertaLaboral {
  id_oferta: number
  id_fuente: number | null
  titulo: string
  empresa: string
  descripcion: string
  idioma: IdiomaOferta
  requisitos: string | null
  salario: string | null
  modalidad: ModalidadOferta
  ubicacion: string | null
  url_origen: string | null
  fecha_publicacion: string | null
  vigente: boolean
  skills_extraidas: boolean
  fuente?: FuentePortal | null
  habilidades?: Habilidad[]
  created_at: string | null
}

export interface FacetaTecnologia {
  id_habilidad: number
  nombre: string
  tipo: TipoHabilidad
  total_ofertas: number
}

export interface FacetaModalidad {
  modalidad: string
  total: number
}

export interface FacetaIdioma {
  idioma: IdiomaOferta
  total: number
}

export interface ProyectoSugerido {
  id_proyecto: number
  titulo: string
  url: string | null
  coincidencias: number
  tecnologias_relevantes: string[]
}

export interface AnalisisAfinidad {
  id_analisis: number
  id_usuario: number
  id_oferta: number
  porcentaje_afinidad: number
  habilidades_coincidentes: string[]
  habilidades_faltantes: string[]
  proyectos_sugeridos: ProyectoSugerido[]
  resumen_ia: string | null
  usado_llm: boolean
  updated_at: string | null
}

export type TonoCarta = 'profesional' | 'cercano' | 'directo'
export type IdiomaCarta = 'auto' | 'es' | 'en'
export type LongitudCarta = 'corta' | 'media'
export type EnfasisCarta = 'equilibrado' | 'tecnico' | 'proyectos' | 'liderazgo'
export type AccionRefinamientoCarta =
  | 'regenerar'
  | 'acortar'
  | 'ampliar'
  | 'mas_tecnica'
  | 'mas_cercana'
  | 'mas_directa'

export interface ParametrosCartaIA {
  tono: TonoCarta
  idioma: IdiomaCarta
  longitud: LongitudCarta
  enfasis: EnfasisCarta
  id_proyecto?: number | null
}

export interface BorradorCarta {
  titulo: string
  contenido: string
  generada_con_ia: boolean
  parametros_ia: ParametrosCartaIA
  advertencia: string | null
}

export interface CartaPresentacion {
  id_carta: number
  id_usuario: number
  id_oferta: number | null
  titulo: string
  contenido: string
  generada_con_ia: boolean
  parametros_ia?: ParametrosCartaIA | null
  oferta?: OfertaLaboral | null
  fecha_generacion?: string | null
  fecha_edicion?: string | null
  created_at: string | null
  updated_at: string | null
}

export interface Postulacion {
  id_postulacion: number
  id_usuario: number
  id_oferta: number
  id_carta: number | null
  estado: EstadoPostulacion
  orden: number
  notas: string | null
  fecha_postulacion: string | null
  oferta?: OfertaLaboral | null
  carta?: CartaPresentacion | null
  historial?: {
    id_historial: number
    etapa: string | null
    fecha_cambio: string | null
  }[]
  updated_at: string | null
}

export type TableroKanban = Record<EstadoPostulacion, Postulacion[]>

export interface RegistroError {
  id_error: number
  id_fuente: number | null
  modulo: 'ingesta' | 'ia' | 'sistema'
  mensaje: string
  contexto: Record<string, unknown> | null
  intentos: number
  resuelto: boolean
  fuente?: FuentePortal | null
  created_at: string | null
}

export interface DashboardResumen {
  mercado: {
    total_ofertas_vigentes: number
    top_tecnologias: {
      id_habilidad: number
      nombre: string
      tipo: string
      total_ofertas: number
      porcentaje: number
    }[]
    modalidades: {
      modalidad: ModalidadOferta
      total: number
      porcentaje: number
    }[]
  }
  personal: {
    total_postulaciones: number
    en_proceso: number
    ofertas_recibidas: number
    tasa_entrevista: number
    por_estado: Record<EstadoPostulacion, number>
  }
}

export interface Usuario {
  id_usuario: number
  id_rol: number
  nombre_usuario: string
  nombre: string
  apellido: string
  email: string
  activo: boolean
  created_at: string | null
  updated_at: string | null
  rol?: Rol
  perfil?: Perfil
}

export interface AuthResponse {
  usuario: Usuario
  token: string
  token_type: string
}

export type ValidationErrors = Record<string, string[]>
