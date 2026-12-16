export type Tone = 'neutral' | 'navy' | 'acid' | 'success' | 'warning' | 'danger' | 'violet'

/** Fondo + texto + borde para badges y etiquetas. */
export const toneBadge: Record<Tone, string> = {
  neutral: 'bg-surface-muted text-ink-700 border-border',
  navy: 'bg-navy-50 text-navy-800 border-navy-200',
  acid: 'bg-acid-100 text-acid-800 border-acid-300',
  success: 'bg-success-bg text-success-text border-success-border',
  warning: 'bg-warning-bg text-warning-text border-warning-border',
  danger: 'bg-danger-bg text-danger-text border-danger-border',
  violet: 'bg-violet-50 text-violet-700 border-violet-200',
}

/** Fondo suave para tiles de icono. */
export const toneTile: Record<Tone, string> = {
  neutral: 'bg-surface-muted text-ink-600',
  navy: 'bg-navy-100 text-navy-800',
  acid: 'bg-acid-200 text-navy-950',
  success: 'bg-success-bg text-success-text',
  warning: 'bg-warning-bg text-warning-text',
  danger: 'bg-danger-bg text-danger-text',
  violet: 'bg-violet-100 text-violet-700',
}

/** Relleno animado de barras de progreso. */
export const toneBar: Record<Tone, string> = {
  neutral: 'bg-ink-400',
  navy: 'bg-gradient-to-r from-navy-800 via-navy-600 to-navy-400',
  acid: 'bg-gradient-to-r from-acid-500 to-acid-300',
  success: 'bg-gradient-to-r from-emerald-600 to-teal-400',
  warning: 'bg-gradient-to-r from-amber-500 to-orange-400',
  danger: 'bg-gradient-to-r from-rose-600 to-rose-400',
  violet: 'bg-gradient-to-r from-violet-600 to-fuchsia-500',
}

/** Color de trazo para anillos de progreso SVG. */
export const toneStroke: Record<Tone, string> = {
  neutral: 'stroke-ink-400',
  navy: 'stroke-navy-600',
  acid: 'stroke-acid-500',
  success: 'stroke-emerald-500',
  warning: 'stroke-amber-500',
  danger: 'stroke-rose-500',
  violet: 'stroke-violet-600',
}
