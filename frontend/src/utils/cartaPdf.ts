import type { jsPDF } from 'jspdf'
import { slugArchivo } from './cartas'

export interface CartaPdfData {
  titulo: string
  contenido: string
  empresa?: string | null
  puesto?: string | null
  fecha?: string | null
  autor?: string | null
}

type Color = readonly [number, number, number]

const NAVY: Color = [23, 29, 74]
const NAVY_200: Color = [201, 207, 242]
const INK: Color = [58, 66, 92]
const MUTED: Color = [102, 112, 144]
const BORDER: Color = [226, 229, 240]
const ACID: Color = [201, 241, 95]
const ACID_DOT: Color = [150, 200, 30]
const WHITE: Color = [255, 255, 255]

function limpiarTexto(texto: string | null | undefined): string {
  if (!texto) return ''
  return texto
    .replace(/\r\n/g, '\n')
    .replace(/\r/g, '\n')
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

function palabras(texto: string): number {
  return texto.trim().split(/\s+/).filter(Boolean).length
}

function formatearFecha(valor: string | null | undefined): string {
  if (!valor) return ''
  const fecha = new Date(valor)
  if (Number.isNaN(fecha.getTime())) return ''
  return fecha.toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric' })
}

function dibujarCarta(doc: jsPDF, data: CartaPdfData): void {
  const pageW = doc.internal.pageSize.getWidth()
  const pageH = doc.internal.pageSize.getHeight()
  const margenX = 18
  const contentW = pageW - margenX * 2
  const limiteInferior = pageH - 19
  const cuerpoTam = 10.2
  const cuerpoInterlinea = 5.35
  const separacionParrafo = 3.8

  const titulo = limpiarTexto(data.titulo) || 'Carta de presentación'
  const contenido = limpiarTexto(data.contenido)
  const fechaTexto = formatearFecha(data.fecha)
  const metaPartes = [data.puesto, data.empresa, fechaTexto]
    .map((parte) => (parte ?? '').trim())
    .filter(Boolean)

  let y = 0

  doc.setProperties({
    title: titulo,
    subject: 'Carta de presentación',
    author: (data.autor ?? '').trim() || 'Jobless',
    creator: 'Jobless',
  })

  // Cabecera de la primera página
  let tamTitulo = 17
  doc.setFont('helvetica', 'bold')
  doc.setFontSize(tamTitulo)
  let lineasTitulo = doc.splitTextToSize(titulo, contentW) as string[]
  while (lineasTitulo.length > 3 && tamTitulo > 11) {
    tamTitulo -= 0.8
    doc.setFontSize(tamTitulo)
    lineasTitulo = doc.splitTextToSize(titulo, contentW) as string[]
  }
  if (lineasTitulo.length > 3) {
    lineasTitulo = lineasTitulo.slice(0, 3)
    lineasTitulo[2] = recortarTexto(doc, `${lineasTitulo[2]}...`, contentW)
  }

  const primeraLineaTitulo = 22
  const pasoLineaTitulo = tamTitulo * 0.3528 * 1.16
  const ultimaLineaTitulo = primeraLineaTitulo + (lineasTitulo.length - 1) * pasoLineaTitulo

  doc.setFont('helvetica', 'normal')
  doc.setFontSize(8.5)
  const meta = metaPartes.join('  ·  ')
  const lineasMeta = meta ? (doc.splitTextToSize(meta, contentW) as string[]) : []
  const primeraLineaMeta = ultimaLineaTitulo + 6.6
  const ultimaLineaMeta = primeraLineaMeta + (lineasMeta.length - 1) * 4

  const headerH = Math.max(36, (lineasMeta.length ? ultimaLineaMeta : ultimaLineaTitulo) + 7)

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
  doc.text('CARTA DE PRESENTACIÓN', margenX + 4.5, 10.7, { charSpace: 0.7 })

  // Título
  doc.setFont('helvetica', 'bold')
  doc.setFontSize(tamTitulo)
  doc.setTextColor(WHITE[0], WHITE[1], WHITE[2])
  lineasTitulo.forEach((linea, indice) => {
    doc.text(linea, margenX, primeraLineaTitulo + indice * pasoLineaTitulo)
  })

  // Meta (puesto, empresa, fecha)
  if (lineasMeta.length) {
    doc.setFont('helvetica', 'normal')
    doc.setFontSize(8.5)
    doc.setTextColor(NAVY_200[0], NAVY_200[1], NAVY_200[2])
    lineasMeta.forEach((linea, indice) => {
      doc.text(linea, margenX, primeraLineaMeta + indice * 4)
    })
  }

  y = headerH + 1.25 + 14

  function dibujarEncabezadoSecundario(): void {
    doc.setFont('helvetica', 'bold')
    doc.setFontSize(8.2)
    doc.setTextColor(NAVY[0], NAVY[1], NAVY[2])
    doc.text(recortarTexto(doc, titulo, contentW - 42), margenX, 11.5)

    doc.setFont('helvetica', 'normal')
    doc.setFontSize(7.8)
    doc.setTextColor(MUTED[0], MUTED[1], MUTED[2])
    doc.text('Carta de presentación', pageW - margenX, 11.5, { align: 'right' })

    doc.setDrawColor(BORDER[0], BORDER[1], BORDER[2])
    doc.setLineWidth(0.25)
    doc.line(margenX, 14.2, pageW - margenX, 14.2)
    y = 23
  }

  function nuevaPagina(): void {
    doc.addPage()
    dibujarEncabezadoSecundario()
  }

  // Cuerpo: párrafos separados por línea en blanco
  const bloques = contenido
    ? contenido
        .split(/\n{2,}/)
        .map((bloque) => bloque.trim())
        .filter(Boolean)
    : []

  bloques.forEach((bloque, indiceBloque) => {
    const esUltimo = indiceBloque === bloques.length - 1
    const crudo = bloque
      .split('\n')
      .map((linea) => linea.trim())
      .filter(Boolean)
    const esFirma = esUltimo && crudo.length >= 2 && palabras(bloque) <= 18

    let lineasBloque: Array<{ texto: string; firma: boolean }> = []
    if (esFirma) {
      crudo.forEach((linea, indiceLinea) => {
        const esNombre = indiceLinea === crudo.length - 1
        doc.setFont('helvetica', esNombre ? 'bold' : 'normal')
        doc.setFontSize(esNombre ? 10.6 : cuerpoTam)
        const partes = doc.splitTextToSize(linea, contentW) as string[]
        partes.forEach((parte, i) => {
          lineasBloque.push({ texto: parte, firma: esNombre && i === partes.length - 1 })
        })
      })
    } else {
      doc.setFont('helvetica', 'normal')
      doc.setFontSize(cuerpoTam)
      lineasBloque = crudo.flatMap((linea) =>
        (doc.splitTextToSize(linea, contentW) as string[]).map((parte) => ({
          texto: parte,
          firma: false,
        })),
      )
    }

    if (indiceBloque > 0) {
      y += separacionParrafo
    }

    if (esFirma) {
      y += 1.6
    }

    lineasBloque.forEach((linea, indiceLinea) => {
      const esLineaFirma = linea.firma
      const alto = esLineaFirma ? cuerpoInterlinea + 0.4 : cuerpoInterlinea
      if (y + alto > limiteInferior) {
        nuevaPagina()
        if (indiceBloque > 0 && indiceLinea > 0) {
          // continua el párrafo en la nueva página sin sangría
        }
      }
      if (esLineaFirma) {
        doc.setFont('helvetica', 'bold')
        doc.setFontSize(10.6)
        doc.setTextColor(NAVY[0], NAVY[1], NAVY[2])
        y += 0.6
      } else if (esFirma) {
        doc.setFont('helvetica', 'normal')
        doc.setFontSize(cuerpoTam)
        doc.setTextColor(INK[0], INK[1], INK[2])
      } else {
        doc.setFont('helvetica', 'normal')
        doc.setFontSize(cuerpoTam)
        doc.setTextColor(INK[0], INK[1], INK[2])
      }
      doc.text(linea.texto, margenX, y)
      y += cuerpoInterlinea
    })
  })

  // Pie de página
  const totalPaginas = doc.getNumberOfPages()
  for (let pagina = 1; pagina <= totalPaginas; pagina += 1) {
    doc.setPage(pagina)
    doc.setDrawColor(BORDER[0], BORDER[1], BORDER[2])
    doc.setLineWidth(0.25)
    doc.line(margenX, pageH - 13.2, pageW - margenX, pageH - 13.2)

    doc.setFillColor(ACID_DOT[0], ACID_DOT[1], ACID_DOT[2])
    doc.circle(margenX + 0.9, pageH - 9.7, 0.6, 'F')

    doc.setFont('helvetica', 'normal')
    doc.setFontSize(7.5)
    doc.setTextColor(MUTED[0], MUTED[1], MUTED[2])
    doc.text(
      `Generado con Jobless${fechaTexto ? ` · ${fechaTexto}` : ''}`,
      margenX + 3,
      pageH - 8.8,
    )
    doc.text(`Página ${pagina} de ${totalPaginas}`, pageW - margenX, pageH - 8.8, {
      align: 'right',
    })
  }
}

export async function generarCartaPdf(data: CartaPdfData): Promise<Blob> {
  const { jsPDF: JsPDF } = await import('jspdf')
  const doc = new JsPDF({ unit: 'mm', format: 'a4', compress: true })
  dibujarCarta(doc, data)
  return doc.output('blob')
}

export function nombreArchivoCarta(data: Pick<CartaPdfData, 'titulo'>): string {
  const base = slugArchivo(data.titulo || 'Carta de presentacion').slice(0, 60).replace(/-+$/g, '')
  return `Carta-${base || 'presentacion'}.pdf`
}
