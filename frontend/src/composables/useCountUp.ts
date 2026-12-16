import { onBeforeUnmount, ref, watch } from 'vue'

const easeOutCubic = (t: number): number => 1 - Math.pow(1 - t, 3)

function prefiereMovimientoReducido(): boolean {
  return (
    typeof window !== 'undefined' &&
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches
  )
}

/**
 * Anima un número desde su valor actual hasta el objetivo.
 * Se usa en StatCard y AnimatedNumber para dar vida a las métricas.
 */
export function useCountUp(obtenerObjetivo: () => number, duracion = 900) {
  const valor = ref(0)
  let frame = 0

  function animarHasta(objetivo: number): void {
    cancelAnimationFrame(frame)

    if (prefiereMovimientoReducido() || duracion <= 0) {
      valor.value = objetivo
      return
    }

    const inicio = valor.value
    const diferencia = objetivo - inicio
    const tiempoInicio = performance.now()

    const paso = (ahora: number): void => {
      const progreso = Math.min(1, (ahora - tiempoInicio) / duracion)
      valor.value = inicio + diferencia * easeOutCubic(progreso)
      if (progreso < 1) {
        frame = requestAnimationFrame(paso)
      }
    }

    frame = requestAnimationFrame(paso)
  }

  watch(
    () => obtenerObjetivo(),
    (objetivo) => animarHasta(Number(objetivo) || 0),
    {
      immediate: true,
    },
  )

  onBeforeUnmount(() => cancelAnimationFrame(frame))

  return { valor }
}
