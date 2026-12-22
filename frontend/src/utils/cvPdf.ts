import type { jsPDF } from 'jspdf'

export interface CvEstructurado {
  generado_en: string
  candidato: {
    nombre_completo: string
    nombre_usuario: string
    email: string
    titular: string | null
    ubicacion: string | null
    resumen: string | null
  }
  habilidades: Array<{
    nombre: string
    tipo: string
    nivel: string
    anios_experiencia: number
  }>
  idiomas?: Array<{
    nombre: string
    nivel: string
  }>
  experiencias: Array<{
    empresa: string
    cargo: string
    descripcion: string | null
    fecha_inicio: string | null
    fecha_fin: string | null
  }>
  formaciones: Array<{
    institucion: string
    titulo: string
    fecha_inicio: string | null
    fecha_fin: string | null
  }>
  proyectos: Array<{
    nombre: string
    descripcion: string | null
    url: string | null
    tecnologias: string[]
  }>
  enlaces: Array<{
    tipo: string
    url: string
  }>
}

type Color = readonly [number, number, number]

const NAVY: Color = [23, 29, 74]
const NAVY_700: Color = [52, 62, 142]
const NAVY_200: Color = [201, 207, 242]
const INK: Color = [58, 66, 92]
const INK_900: Color = [21, 26, 48]
const MUTED: Color = [102, 112, 144]
const SUBTLE: Color = [184, 191, 214]
const BORDER: Color = [226, 229, 240]
const ROW_BORDER: Color = [236, 238, 247]
const ACID: Color = [201, 241, 95]
const ACID_DOT: Color = [150, 200, 30]
const PANEL: Color = [242, 243, 252]
const WHITE: Color = [255, 255, 255]

const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic']

const ETIQUETA_TIPO: Record<string, string> = {
  lenguaje: 'Lenguaje',
  framework: 'Framework',
  base_de_datos: 'Base de datos',
  herramienta: 'Herramienta',
  cloud: 'Cloud',
  otro: 'Otro',
}

const ETIQUETA_NIVEL: Record<string, string> = {
  basico: 'Básico',
  intermedio: 'Intermedio',
  avanzado: 'Avanzado',
  nativo: 'Nativo',
}

function fechaCorta(fecha: string | null): string {
  if (!fecha) return ''
  const coincidencia = /^(\d{4})-(\d{2})/.exec(fecha)
  if (!coincidencia) return fecha
  const anio = coincidencia[1]
  const mes = Number(coincidencia[2])
  if (!anio || !mes) return fecha
  return `${MESES[mes - 1] ?? ''} ${anio}`.trim()
}

function rangoFechas(inicio: string | null, fin: string | null, textoActual = 'Actualidad'): string {
  const desde = inicio ? fechaCorta(inicio) : ''
  const hasta = fin ? fechaCorta(fin) : textoActual
  if (!desde && !fin) return ''
  if (!desde) return hasta
  return `${desde} — ${hasta}`
}

function formatearAnios(anios: number): string {
  if (!Number.isFinite(anios) || anios <= 0) return '0 años'
  const valor = Number.isInteger(anios) ? String(anios) : anios.toFixed(1).replace('.', ',')
  return `${valor} ${anios === 1 ? 'año' : 'años'}`
}

function limpiarTexto(texto: string | null | undefined): string {
  if (!texto) return ''
  return texto
    .replace(/\r\n/g, '\n')
    .replace(/[ \t]+/g, ' ')
    .replace(/\n{3,}/g, '\n\n')
    .trim()
}

function recortarTexto(doc: jsPDF, texto: string, anchoMax: number): string {
  if (anchoMax <= 0) return ''
  if (doc.getTextWidth(texto) <= anchoMax) return texto
  let corte = texto
  while (corte.length > 1 && doc.getTextWidth(`${corte}...`) > anchoMax) {
    corte = corte.slice(0, -1)
  }
  return `${corte.trimEnd()}...`
}

function esUrlValida(url: string | null | undefined): url is string {
  return Boolean(url && /^https?:\/\//i.test(url.trim()))
}

function dibujarCv(doc: jsPDF, data: CvEstructurado): void {
  const pageW = doc.internal.pageSize.getWidth()
  const pageH = doc.internal.pageSize.getHeight()
  const margenX = 16
  const contentW = pageW - margenX * 2
  const limiteInferior = pageH - 19

  const candidato = data.candidato
  const nombre = (candidato.nombre_completo || candidato.nombre_usuario || 'Profesional').trim()
  const titular = limpiarTexto(candidato.titular)
  const resumen = limpiarTexto(candidato.resumen)
  const contacto = [candidato.email, candidato.ubicacion, candidato.nombre_usuario ? `@${candidato.nombre_usuario}` : '']
    .map((parte) => (parte ?? '').trim())
    .filter(Boolean)
    .join('  ·  ')

  let y = 0

  doc.setProperties({
    title: `CV - ${nombre}`,
    subject: 'Hoja de vida profesional',
    author: nombre,
    creator: 'Jobless',
  })

  // Portada / cabecera de la primera página
  let tamNombre = 21
  doc.setFont('helvetica', 'bold')
  doc.setFontSize(tamNombre)
  while (tamNombre > 14 && doc.getTextWidth(nombre) > contentW) {
    tamNombre -= 0.5
    doc.setFontSize(tamNombre)
  }
  const lineasNombre = (doc.splitTextToSize(nombre, contentW) as string[]).slice(0, 2)
  const espacioNombre = tamNombre * 0.3528 * 1.12
  const primeraLineaNombre = 22.5
  const ultimaLineaNombre = primeraLineaNombre + (lineasNombre.length - 1) * espacioNombre

  doc.setFont('helvetica', 'normal')
  doc.setFontSize(10.2)
  const lineasTitular = titular ? (doc.splitTextToSize(titular, contentW) as string[]) : []
  const primeraLineaTitular = ultimaLineaNombre + (titular ? 7.3 : 0)
  const ultimaLineaTitular = primeraLineaTitular + Math.max(0, lineasTitular.length - 1) * 4.6

  doc.setFont('helvetica', 'normal')
  doc.setFontSize(8.3)
  const lineasContacto = contacto ? (doc.splitTextToSize(contacto, contentW) as string[]) : []
  const primeraLineaContacto = lineasContacto.length
    ? (titular ? ultimaLineaTitular : ultimaLineaNombre) + 5.9
    : 0
  const ultimaLineaContacto = primeraLineaContacto + Math.max(0, lineasContacto.length - 1) * 4

  const headerH = Math.max(
    42,
    (lineasContacto.length ? ultimaLineaContacto : titular ? ultimaLineaTitular : ultimaLineaNombre) + 6.8,
  )

  doc.setFillColor(NAVY[0], NAVY[1], NAVY[2])
  doc.rect(0, 0, pageW, headerH, 'F')
  doc.setFillColor(ACID[0], ACID[1], ACID[2])
  doc.rect(0, headerH, pageW, 1.25, 'F')

  // Kicker
  doc.setFillColor(ACID[0], ACID[1], ACID[2])
  doc.rect(margenX, 8.7, 2.4, 2.4, 'F')
  doc.setFont('helvetica', 'bold')
  doc.setFontSize(7.8)
  doc.setTextColor(ACID[0], ACID[1], ACID[2])
  doc.text('HOJA DE VIDA', margenX + 4.5, 10.7, { charSpace: 0.7 })

  // Nombre
  doc.setFont('helvetica', 'bold')
  doc.setFontSize(tamNombre)
  doc.setTextColor(WHITE[0], WHITE[1], WHITE[2])
  lineasNombre.forEach((linea, indice) => {
    doc.text(linea, margenX, primeraLineaNombre + indice * espacioNombre)
  })

  // Titular
  if (lineasTitular.length) {
    doc.setFont('helvetica', 'normal')
    doc.setFontSize(10.2)
    doc.setTextColor(NAVY_200[0], NAVY_200[1], NAVY_200[2])
    lineasTitular.forEach((linea, indice) => {
      doc.text(linea, margenX, primeraLineaTitular + indice * 4.6)
    })
  }

  // Contacto
  if (lineasContacto.length) {
    doc.setFont('helvetica', 'normal')
    doc.setFontSize(8.3)
    doc.setTextColor(SUBTLE[0], SUBTLE[1], SUBTLE[2])
    lineasContacto.forEach((linea, indice) => {
      doc.text(linea, margenX, primeraLineaContacto + indice * 4)
    })
  }

  y = headerH + 1.25 + 12

  function dibujarEncabezadoSecundario(): void {
    doc.setFont('helvetica', 'bold')
    doc.setFontSize(8.2)
    doc.setTextColor(NAVY[0], NAVY[1], NAVY[2])
    doc.text(recortarTexto(doc, nombre, contentW - 35), margenX, 11.5)

    doc.setFont('helvetica', 'normal')
    doc.setFontSize(7.8)
    doc.setTextColor(MUTED[0], MUTED[1], MUTED[2])
    doc.text('Hoja de vida', pageW - margenX, 11.5, { align: 'right' })

    doc.setDrawColor(BORDER[0], BORDER[1], BORDER[2])
    doc.setLineWidth(0.25)
    doc.line(margenX, 14.2, pageW - margenX, 14.2)
    y = 22
  }

  function nuevaPagina(): void {
    doc.addPage()
    dibujarEncabezadoSecundario()
  }

  function asegurar(alto: number): void {
    if (y + alto > limiteInferior) nuevaPagina()
  }

  function tituloSeccion(titulo: string, esPrimera = false): void {
    if (!esPrimera) {
      if (y + 25 > limiteInferior) {
        nuevaPagina()
      } else {
        y += 5.5
      }
    }

    doc.setFillColor(ACID_DOT[0], ACID_DOT[1], ACID_DOT[2])
    doc.rect(margenX, y - 3, 1.7, 3.6, 'F')
    doc.setFont('helvetica', 'bold')
    doc.setFontSize(9.2)
    doc.setTextColor(NAVY[0], NAVY[1], NAVY[2])
    doc.text(titulo.toUpperCase(), margenX + 4.4, y, { charSpace: 0.35 })

    doc.setDrawColor(BORDER[0], BORDER[1], BORDER[2])
    doc.setLineWidth(0.25)
    doc.line(margenX, y + 2.3, pageW - margenX, y + 2.3)
    y += 8
  }

  // 1. Resumen profesional
  if (resumen) {
    tituloSeccion('Perfil profesional', true)

    doc.setFont('helvetica', 'normal')
    doc.setFontSize(9)
    const lineasResumen = doc.splitTextToSize(resumen, contentW - 11) as string[]
    const lineH = 4.5
    const padY = 4.5
    const alturaPanel = lineasResumen.length * lineH + padY * 2 - 1.1

    if (alturaPanel <= limiteInferior - 24) {
      asegurar(alturaPanel)
      doc.setFillColor(PANEL[0], PANEL[1], PANEL[2])
      doc.roundedRect(margenX, y - 1, contentW, alturaPanel, 2.2, 2.2, 'F')
      doc.setFillColor(ACID_DOT[0], ACID_DOT[1], ACID_DOT[2])
      doc.rect(margenX, y - 1, 1.5, alturaPanel, 'F')

      doc.setFont('helvetica', 'normal')
      doc.setFontSize(9)
      doc.setTextColor(INK[0], INK[1], INK[2])
      lineasResumen.forEach((linea, indice) => {
        doc.text(linea, margenX + 5.5, y + padY + 2.2 + indice * lineH)
      })
      y += alturaPanel + 1
    } else {
      doc.setFont('helvetica', 'normal')
      doc.setFontSize(9)
      doc.setTextColor(INK[0], INK[1], INK[2])
      for (const linea of lineasResumen) {
        asegurar(lineH)
        doc.setFont('helvetica', 'normal')
        doc.setFontSize(9)
        doc.setTextColor(INK[0], INK[1], INK[2])
        doc.text(linea, margenX + 3, y)
        y += lineH
      }
    }
  }

  // 2. Experiencia laboral
  if (data.experiencias.length) {
    tituloSeccion('Experiencia laboral', !resumen)
    for (const experiencia of data.experiencias) {
      const rango = rangoFechas(experiencia.fecha_inicio, experiencia.fecha_fin)
      const descripcion = limpiarTexto(experiencia.descripcion)

      doc.setFont('helvetica', 'normal')
      doc.setFontSize(8.2)
      const anchoFecha = rango ? doc.getTextWidth(rango) : 0

      doc.setFont('helvetica', 'normal')
      doc.setFontSize(8.6)
      const lineasDescripcion = descripcion
        ? (doc.splitTextToSize(descripcion, contentW) as string[])
        : []

      asegurar(13)
      const cargo = experiencia.cargo?.trim() || 'Cargo'
      doc.setFont('helvetica', 'normal')
      doc.setFontSize(8.2)
      doc.setTextColor(MUTED[0], MUTED[1], MUTED[2])
      if (rango) {
        doc.text(rango, pageW - margenX, y, { align: 'right' })
      }

      doc.setFont('helvetica', 'bold')
      doc.setFontSize(9.7)
      doc.setTextColor(NAVY[0], NAVY[1], NAVY[2])
      doc.text(recortarTexto(doc, cargo, contentW - (anchoFecha ? anchoFecha + 7 : 0)), margenX, y)
      y += 4.4

      const empresa = experiencia.empresa?.trim()
      if (empresa) {
        doc.setFont('helvetica', 'bold')
        doc.setFontSize(8.8)
        doc.setTextColor(NAVY_700[0], NAVY_700[1], NAVY_700[2])
        doc.text(recortarTexto(doc, empresa, contentW), margenX, y)
        y += 4.3
      }

      doc.setFont('helvetica', 'normal')
      doc.setFontSize(8.6)
      doc.setTextColor(INK[0], INK[1], INK[2])
      for (const linea of lineasDescripcion) {
        if (y + 4.2 > limiteInferior) nuevaPagina()
        doc.setFont('helvetica', 'normal')
        doc.setFontSize(8.6)
        doc.setTextColor(INK[0], INK[1], INK[2])
        doc.text(linea, margenX, y)
        y += 4.15
      }
      y += 4.6
    }
  }

  // 3. Habilidades técnicas
  if (data.habilidades.length) {
    tituloSeccion('Habilidades técnicas', !resumen && !data.experiencias.length)
    const filaH = 5.7

    for (const habilidad of data.habilidades) {
      asegurar(filaH + 0.5)

      const tipo = ETIQUETA_TIPO[habilidad.tipo] ?? habilidad.tipo
      const nivel = ETIQUETA_NIVEL[habilidad.nivel] ?? habilidad.nivel
      const meta = `${tipo} · ${nivel} · ${formatearAnios(Number(habilidad.anios_experiencia))}`

      doc.setFillColor(ACID_DOT[0], ACID_DOT[1], ACID_DOT[2])
      doc.circle(margenX + 1.1, y - 1.1, 0.62, 'F')

      doc.setFont('helvetica', 'normal')
      doc.setFontSize(7.7)
      doc.setTextColor(MUTED[0], MUTED[1], MUTED[2])
      const metaTexto = recortarTexto(doc, meta, contentW - 38)
      doc.text(metaTexto, pageW - margenX, y, { align: 'right' })
      const anchoMeta = doc.getTextWidth(metaTexto)

      doc.setFont('helvetica', 'bold')
      doc.setFontSize(8.9)
      doc.setTextColor(INK_900[0], INK_900[1], INK_900[2])
      doc.text(
        recortarTexto(doc, habilidad.nombre, contentW - anchoMeta - 9),
        margenX + 3.8,
        y,
      )

      doc.setDrawColor(ROW_BORDER[0], ROW_BORDER[1], ROW_BORDER[2])
      doc.setLineWidth(0.2)
      doc.line(margenX, y + 1.9, pageW - margenX, y + 1.9)
      y += filaH
    }
    y -= 1.9
  }

  // 4. Proyectos
  if (data.proyectos.length) {
    tituloSeccion('Proyectos', !resumen && !data.experiencias.length && !data.habilidades.length)

    for (const proyecto of data.proyectos) {
      const descripcion = limpiarTexto(proyecto.descripcion)
      const url = esUrlValida(proyecto.url) ? proyecto.url.trim() : ''
      const tecnologias = proyecto.tecnologias.filter(Boolean)

      doc.setFont('helvetica', 'normal')
      doc.setFontSize(7.8)
      const urlTexto = url ? recortarTexto(doc, url, contentW * 0.48) : ''
      const anchoUrl = urlTexto ? doc.getTextWidth(urlTexto) : 0

      doc.setFont('helvetica', 'normal')
      doc.setFontSize(8.5)
      const lineasDescripcion = descripcion
        ? (doc.splitTextToSize(descripcion, contentW) as string[])
        : []
      const lineasTecnologias = tecnologias.length
        ? (doc.splitTextToSize(`Tecnologías: ${tecnologias.join(', ')}`, contentW) as string[])
        : []

      asegurar(13.5)
      if (urlTexto) {
        doc.setFont('helvetica', 'normal')
        doc.setFontSize(7.8)
        doc.setTextColor(MUTED[0], MUTED[1], MUTED[2])
        doc.textWithLink(urlTexto, pageW - margenX, y, { align: 'right', url })
      }

      doc.setFont('helvetica', 'bold')
      doc.setFontSize(9.5)
      doc.setTextColor(NAVY[0], NAVY[1], NAVY[2])
      doc.text(
        recortarTexto(doc, proyecto.nombre?.trim() || 'Proyecto', contentW - (anchoUrl ? anchoUrl + 7 : 0)),
        margenX,
        y,
      )
      y += 4.4

      for (const linea of lineasDescripcion) {
        if (y + 4.15 > limiteInferior) nuevaPagina()
        doc.setFont('helvetica', 'normal')
        doc.setFontSize(8.5)
        doc.setTextColor(INK[0], INK[1], INK[2])
        doc.text(linea, margenX, y)
        y += 4.1
      }

      for (const linea of lineasTecnologias) {
        if (y + 4.1 > limiteInferior) nuevaPagina()
        doc.setFont('helvetica', 'bold')
        doc.setFontSize(7.9)
        doc.setTextColor(NAVY_700[0], NAVY_700[1], NAVY_700[2])
        doc.text(linea, margenX, y)
        y += 4
      }
      y += 4.6
    }
  }

  // 5. Formación académica
  if (data.formaciones.length) {
    tituloSeccion(
      'Formación académica',
      !resumen && !data.experiencias.length && !data.habilidades.length && !data.proyectos.length,
    )

    for (const formacion of data.formaciones) {
      const rango = rangoFechas(formacion.fecha_inicio, formacion.fecha_fin)
      doc.setFont('helvetica', 'normal')
      doc.setFontSize(8.2)
      const anchoFecha = rango ? doc.getTextWidth(rango) : 0

      asegurar(12)
      if (rango) {
        doc.setFont('helvetica', 'normal')
        doc.setFontSize(8.2)
        doc.setTextColor(MUTED[0], MUTED[1], MUTED[2])
        doc.text(rango, pageW - margenX, y, { align: 'right' })
      }

      doc.setFont('helvetica', 'bold')
      doc.setFontSize(9.4)
      doc.setTextColor(NAVY[0], NAVY[1], NAVY[2])
      doc.text(
        recortarTexto(doc, formacion.titulo?.trim() || 'Formación', contentW - (anchoFecha ? anchoFecha + 7 : 0)),
        margenX,
        y,
      )
      y += 4.3

      if (formacion.institucion?.trim()) {
        doc.setFont('helvetica', 'normal')
        doc.setFontSize(8.8)
        doc.setTextColor(INK[0], INK[1], INK[2])
        doc.text(recortarTexto(doc, formacion.institucion.trim(), contentW), margenX, y)
        y += 4.2
      }
      y += 3.4
    }
  }

  // 6. Idiomas
  const idiomasLista = data.idiomas ?? []
  if (idiomasLista.length) {
    tituloSeccion(
      'Idiomas',
      !resumen &&
        !data.experiencias.length &&
        !data.habilidades.length &&
        !data.proyectos.length &&
        !data.formaciones.length,
    )

    const textoIdiomas = idiomasLista
      .map((item) => `${item.nombre} (${ETIQUETA_NIVEL[item.nivel] ?? item.nivel})`)
      .join(' · ')
    doc.setFont('helvetica', 'normal')
    doc.setFontSize(8.7)
    doc.setTextColor(INK[0], INK[1], INK[2])
    const lineasIdiomas = doc.splitTextToSize(textoIdiomas, contentW) as string[]
    for (const linea of lineasIdiomas) {
      if (y + 4.3 > limiteInferior) nuevaPagina()
      doc.text(linea, margenX, y)
      y += 4.3
    }
    y += 2.6
  }

  // 7. Enlaces
  if (data.enlaces.length) {
    tituloSeccion(
      'Enlaces',
      !resumen &&
        !data.experiencias.length &&
        !data.habilidades.length &&
        !data.proyectos.length &&
        !data.formaciones.length &&
        !idiomasLista.length,
    )

    for (const enlace of data.enlaces) {
      asegurar(5.5)
      const etiqueta = `${enlace.tipo?.trim() || 'Enlace'}:`
      doc.setFont('helvetica', 'bold')
      doc.setFontSize(8.6)
      doc.setTextColor(NAVY[0], NAVY[1], NAVY[2])
      doc.text(etiqueta, margenX, y)
      const anchoEtiqueta = doc.getTextWidth(etiqueta) + 2.2

      doc.setFont('helvetica', 'normal')
      doc.setFontSize(8.5)
      doc.setTextColor(INK[0], INK[1], INK[2])
      const urlVisible = recortarTexto(doc, enlace.url, contentW - anchoEtiqueta)
      if (esUrlValida(enlace.url)) {
        doc.textWithLink(urlVisible, margenX + anchoEtiqueta, y, { url: enlace.url.trim() })
      } else {
        doc.text(urlVisible, margenX + anchoEtiqueta, y)
      }
      y += 5.7
    }
  }

  // Pie de página
  const totalPaginas = doc.getNumberOfPages()
  const fechaGenerada = new Date(data.generado_en)
  const fechaTexto = Number.isNaN(fechaGenerada.getTime())
    ? ''
    : `${String(fechaGenerada.getDate()).padStart(2, '0')}/${String(fechaGenerada.getMonth() + 1).padStart(2, '0')}/${fechaGenerada.getFullYear()}`

  for (let pagina = 1; pagina <= totalPaginas; pagina += 1) {
    doc.setPage(pagina)
    doc.setDrawColor(BORDER[0], BORDER[1], BORDER[2])
    doc.setLineWidth(0.25)
    doc.line(margenX, pageH - 13.2, pageW - margenX, pageH - 13.2)

    doc.setFont('helvetica', 'normal')
    doc.setFontSize(7.5)
    doc.setTextColor(MUTED[0], MUTED[1], MUTED[2])
    doc.text(`Generado con Jobless${fechaTexto ? ` · ${fechaTexto}` : ''}`, margenX, pageH - 8.8)
    doc.text(`Página ${pagina} de ${totalPaginas}`, pageW - margenX, pageH - 8.8, {
      align: 'right',
    })
  }
}

export async function generarCvPdf(data: CvEstructurado): Promise<Blob> {
  const { jsPDF: JsPDF } = await import('jspdf')
  const doc = new JsPDF({ unit: 'mm', format: 'a4', compress: true })
  dibujarCv(doc, data)
  return doc.output('blob')
}

export function nombreArchivoCv(data: CvEstructurado): string {
  const base = (data.candidato.nombre_completo || data.candidato.nombre_usuario || 'Jobless')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-zA-Z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
  return `CV-${base || 'Jobless'}.pdf`
}
