import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { perfilService, type ActualizarPerfilPayload } from '@/services/perfilService'
import { enlaceService, type EnlacePayload } from '@/services/enlaceService'
import { formacionService, type FormacionPayload } from '@/services/formacionService'
import { experienciaService, type ExperienciaPayload } from '@/services/experienciaService'
import { habilidadService } from '@/services/habilidadService'
import { idiomaService } from '@/services/idiomaService'
import type {
  EnlaceProfesional,
  Experiencia,
  Formacion,
  Habilidad,
  HabilidadSyncItem,
  Idioma,
  IdiomaSyncItem,
  Perfil,
} from '@/types/models'

export interface CriterioCompletitud {
  clave: string
  etiqueta: string
  completo: boolean
}

export const usePerfilStore = defineStore('perfil', () => {
  const perfil = ref<Perfil | null>(null)
  const catalogoHabilidades = ref<Habilidad[]>([])
  const catalogoIdiomas = ref<Idioma[]>([])
  const loading = ref(false)
  const loadingCatalogo = ref(false)
  const loadingCatalogoIdiomas = ref(false)

  const enlaces = computed<EnlaceProfesional[]>(() => perfil.value?.enlaces ?? [])
  const formaciones = computed<Formacion[]>(() => perfil.value?.formaciones ?? [])
  const experiencias = computed<Experiencia[]>(() => perfil.value?.experiencias ?? [])
  const habilidades = computed<Habilidad[]>(() => perfil.value?.habilidades ?? [])
  const idiomas = computed<Idioma[]>(() => perfil.value?.idiomas ?? [])

  const criteriosCompletitud = computed<CriterioCompletitud[]>(() => {
    const actual = perfil.value
    return [
      {
        clave: 'datos_basicos',
        etiqueta: 'Titular, resumen y ubicación',
        completo: Boolean(
          actual?.titular?.trim() && actual?.resumen?.trim() && actual?.ubicacion?.trim(),
        ),
      },
      {
        clave: 'enlaces',
        etiqueta: 'Al menos un enlace profesional',
        completo: (actual?.enlaces?.length ?? 0) > 0,
      },
      {
        clave: 'formaciones',
        etiqueta: 'Formación académica registrada',
        completo: (actual?.formaciones?.length ?? 0) > 0,
      },
      {
        clave: 'experiencias',
        etiqueta: 'Experiencia laboral registrada',
        completo: (actual?.experiencias?.length ?? 0) > 0,
      },
      {
        clave: 'habilidades',
        etiqueta: 'Habilidades técnicas cargadas',
        completo: (actual?.habilidades?.length ?? 0) > 0,
      },
    ]
  })

  const porcentajeCompletitud = computed<number>(() => {
    const total = criteriosCompletitud.value.length
    if (total === 0) return 0
    const completos = criteriosCompletitud.value.filter((item) => item.completo).length
    return Math.round((completos / total) * 100)
  })

  function limpiar(): void {
    perfil.value = null
    catalogoHabilidades.value = []
    catalogoIdiomas.value = []
  }

  async function cargarPerfil(): Promise<Perfil> {
    loading.value = true
    try {
      const data = await perfilService.obtener()
      perfil.value = data
      return data
    } finally {
      loading.value = false
    }
  }

  async function actualizarDatosBasicos(payload: ActualizarPerfilPayload): Promise<Perfil> {
    const data = await perfilService.actualizar(payload)
    perfil.value = data
    return data
  }

  async function crearEnlace(payload: EnlacePayload): Promise<EnlaceProfesional> {
    const nuevo = await enlaceService.crear(payload)
    if (perfil.value) {
      perfil.value = {
        ...perfil.value,
        enlaces: [...(perfil.value.enlaces ?? []), nuevo],
      }
    }
    return nuevo
  }

  async function actualizarEnlace(id: number, payload: EnlacePayload): Promise<EnlaceProfesional> {
    const actualizado = await enlaceService.actualizar(id, payload)
    if (perfil.value) {
      perfil.value = {
        ...perfil.value,
        enlaces: (perfil.value.enlaces ?? []).map((item) =>
          item.id_enlace === id ? actualizado : item,
        ),
      }
    }
    return actualizado
  }

  async function eliminarEnlace(id: number): Promise<void> {
    await enlaceService.eliminar(id)
    if (perfil.value) {
      perfil.value = {
        ...perfil.value,
        enlaces: (perfil.value.enlaces ?? []).filter((item) => item.id_enlace !== id),
      }
    }
  }

  async function crearFormacion(payload: FormacionPayload): Promise<Formacion> {
    const nueva = await formacionService.crear(payload)
    if (perfil.value) {
      const lista = [nueva, ...(perfil.value.formaciones ?? [])].sort((a, b) =>
        b.fecha_inicio.localeCompare(a.fecha_inicio),
      )
      perfil.value = { ...perfil.value, formaciones: lista }
    }
    return nueva
  }

  async function actualizarFormacion(id: number, payload: FormacionPayload): Promise<Formacion> {
    const actualizada = await formacionService.actualizar(id, payload)
    if (perfil.value) {
      const lista = (perfil.value.formaciones ?? [])
        .map((item) => (item.id_formacion === id ? actualizada : item))
        .sort((a, b) => b.fecha_inicio.localeCompare(a.fecha_inicio))
      perfil.value = { ...perfil.value, formaciones: lista }
    }
    return actualizada
  }

  async function eliminarFormacion(id: number): Promise<void> {
    await formacionService.eliminar(id)
    if (perfil.value) {
      perfil.value = {
        ...perfil.value,
        formaciones: (perfil.value.formaciones ?? []).filter((item) => item.id_formacion !== id),
      }
    }
  }

  async function crearExperiencia(payload: ExperienciaPayload): Promise<Experiencia> {
    const nueva = await experienciaService.crear(payload)
    if (perfil.value) {
      const lista = [nueva, ...(perfil.value.experiencias ?? [])].sort((a, b) =>
        b.fecha_inicio.localeCompare(a.fecha_inicio),
      )
      perfil.value = { ...perfil.value, experiencias: lista }
    }
    return nueva
  }

  async function actualizarExperiencia(
    id: number,
    payload: ExperienciaPayload,
  ): Promise<Experiencia> {
    const actualizada = await experienciaService.actualizar(id, payload)
    if (perfil.value) {
      const lista = (perfil.value.experiencias ?? [])
        .map((item) => (item.id_experiencia === id ? actualizada : item))
        .sort((a, b) => b.fecha_inicio.localeCompare(a.fecha_inicio))
      perfil.value = { ...perfil.value, experiencias: lista }
    }
    return actualizada
  }

  async function eliminarExperiencia(id: number): Promise<void> {
    await experienciaService.eliminar(id)
    if (perfil.value) {
      perfil.value = {
        ...perfil.value,
        experiencias: (perfil.value.experiencias ?? []).filter(
          (item) => item.id_experiencia !== id,
        ),
      }
    }
  }

  async function cargarCatalogoHabilidades(buscar = ''): Promise<Habilidad[]> {
    loadingCatalogo.value = true
    try {
      const lista = await habilidadService.buscarCatalogo(buscar)
      catalogoHabilidades.value = lista
      return lista
    } finally {
      loadingCatalogo.value = false
    }
  }

  async function sincronizarHabilidades(items: HabilidadSyncItem[]): Promise<Perfil> {
    const actualizado = await habilidadService.sincronizarPerfil(items)
    perfil.value = actualizado
    return actualizado
  }

  async function cargarCatalogoIdiomas(buscar = ''): Promise<Idioma[]> {
    loadingCatalogoIdiomas.value = true
    try {
      const lista = await idiomaService.buscarCatalogo(buscar)
      catalogoIdiomas.value = lista
      return lista
    } finally {
      loadingCatalogoIdiomas.value = false
    }
  }

  async function sincronizarIdiomas(items: IdiomaSyncItem[]): Promise<Perfil> {
    const actualizado = await idiomaService.sincronizarPerfil(items)
    perfil.value = actualizado
    return actualizado
  }

  return {
    perfil,
    catalogoHabilidades,
    catalogoIdiomas,
    loading,
    loadingCatalogo,
    loadingCatalogoIdiomas,
    enlaces,
    formaciones,
    experiencias,
    habilidades,
    idiomas,
    criteriosCompletitud,
    porcentajeCompletitud,
    limpiar,
    cargarPerfil,
    actualizarDatosBasicos,
    crearEnlace,
    actualizarEnlace,
    eliminarEnlace,
    crearFormacion,
    actualizarFormacion,
    eliminarFormacion,
    crearExperiencia,
    actualizarExperiencia,
    eliminarExperiencia,
    cargarCatalogoHabilidades,
    sincronizarHabilidades,
    cargarCatalogoIdiomas,
    sincronizarIdiomas,
  }
})
