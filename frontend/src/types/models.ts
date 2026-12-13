export type TipoHabilidad =
  | 'lenguaje'
  | 'framework'
  | 'base_de_datos'
  | 'herramienta'
  | 'cloud'
  | 'otro'

export type NivelHabilidad = 'basico' | 'intermedio' | 'avanzado'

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
