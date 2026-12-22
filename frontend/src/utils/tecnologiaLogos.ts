import type { Component } from 'vue'
import {
  Boxes,
  Braces,
  Cloud,
  CodeXml,
  Cpu,
  Database,
  FlaskConical,
  Layers,
  ListChecks,
  Wrench,
} from 'lucide-vue-next'

const archivosLogo = import.meta.glob('../assets/tech/*.svg', {
  eager: true,
  query: '?url',
  import: 'default',
}) as Record<string, string>

const logoPorClave: Record<string, string> = {}
for (const [ruta, url] of Object.entries(archivosLogo)) {
  const clave = ruta.split('/').pop()?.replace(/\.svg$/i, '')
  if (clave && typeof url === 'string') {
    logoPorClave[clave] = url
  }
}

/** Alias normalizados que no coinciden directamente con el nombre del archivo SVG. */
const aliasTecnologias: Record<string, string> = {
  'net core': 'dotnetcore',
  'dotnet core': 'dotnetcore',
  net: 'dotnetcore',
  'amazon web services': 'aws',
  'microsoft azure': 'azure',
  'google cloud': 'googlecloud',
  'google cloud platform': 'googlecloud',
  gcp: 'googlecloud',
  expressjs: 'express',
  'tailwind css': 'tailwindcss',
  tailwind: 'tailwindcss',
  'sql server': 'sqlserver',
  'microsoft sql server': 'sqlserver',
  'oracle database': 'oracle',
  oracle: 'oracle',
  'spring boot': 'springboot',
  spring: 'springboot',
  'github actions': 'githubactions',
  'c#': 'csharp',
  csharp: 'csharp',
  golang: 'go',
  reactjs: 'react',
}

/** Iconos temáticos para conceptos que no tienen un logo de marca oficial. */
const iconosGenericos: Record<string, Component> = {
  'api rest': Braces,
  'arquitectura mvc': Layers,
  'pruebas unitarias': FlaskConical,
  scrum: ListChecks,
  sql: Database,
}

const iconoPorTipo: Record<string, Component> = {
  lenguaje: CodeXml,
  framework: Boxes,
  base_de_datos: Database,
  cloud: Cloud,
  herramienta: Wrench,
  otro: Cpu,
}

export function normalizarTecnologia(nombre: string): string {
  return nombre
    .trim()
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/\./g, '')
    .replace(/\s+/g, ' ')
}

export function obtenerLogoTecnologia(nombre: string): string | null {
  const clave = normalizarTecnologia(nombre)
  const claveLogo = aliasTecnologias[clave] ?? clave
  return logoPorClave[claveLogo] ?? null
}

export function obtenerIconoTecnologia(nombre: string, tipo = 'otro'): Component {
  const clave = normalizarTecnologia(nombre)
  return iconosGenericos[clave] ?? iconoPorTipo[tipo] ?? iconoPorTipo.otro ?? Cpu
}
