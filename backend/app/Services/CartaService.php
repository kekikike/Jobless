<?php

namespace App\Services;

use App\Adapters\Contracts\AIProviderInterface;
use App\Models\CartaPresentacion;
use App\Models\OfertaLaboral;
use App\Models\Usuario;
use App\Repositories\Contracts\CartaPresentacionRepositoryInterface;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use App\Repositories\Contracts\ProyectoPortafolioRepositoryInterface;
use App\Repositories\Contracts\RegistroErrorRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

class CartaService
{
    public function __construct(
        private readonly AIProviderInterface $aiProvider,
        private readonly CartaPresentacionRepositoryInterface $cartaRepository,
        private readonly PerfilRepositoryInterface $perfilRepository,
        private readonly ProyectoPortafolioRepositoryInterface $proyectoRepository,
        private readonly RegistroErrorRepositoryInterface $errorRepository,
    ) {}

    /** @return Collection<int, CartaPresentacion> */
    public function listarPorUsuario(Usuario $usuario): Collection
    {
        return $this->cartaRepository->listarPorUsuario($usuario->id_usuario);
    }

    public function generarConIA(Usuario $usuario, OfertaLaboral $oferta, string $tono = 'profesional'): CartaPresentacion
    {
        $oferta->loadMissing(['empresa', 'modalidad', 'habilidades']);
        $perfil = $this->perfilRepository->buscarPorUsuarioId($usuario->id_usuario);
        $proyectos = $this->proyectoRepository->listarPorUsuario($usuario->id_usuario);

        $nombreCompleto = trim($usuario->nombre.' '.$usuario->apellido);
        $empresaNombre = $oferta->empresa?->nombre ?? 'la empresa';
        $modalidadNombre = $oferta->modalidad?->nombre ?? 'remoto';
        $skillsUsuario = $perfil ? $perfil->habilidades->pluck('nombre')->implode(', ') : 'Desarrollo de Software';
        $skillsOferta = $oferta->habilidades->pluck('nombre')->implode(', ');
        $proyectosTexto = $proyectos->isNotEmpty()
            ? $proyectos->take(2)->map(fn ($p) => $p->nombre.': '.$p->descripcion)->implode(' | ')
            : 'Sin proyectos registrados';

        $generadaConIA = false;
        $contenido = '';

        try {
            $prompt = sprintf(
                "Redacta una carta de presentación en español con tono %s (máximo 220 palabras, lista para enviar, sin corchetes).\nPostulante: %s (%s).\nSkills: %s.\nProyectos: %s.\nVacante: %s en %s (%s).\nStack requerido: %s.",
                $tono,
                $nombreCompleto,
                $perfil?->titular ?? 'Desarrollador de Software',
                $skillsUsuario !== '' ? $skillsUsuario : 'Tecnologías web modernas',
                $proyectosTexto,
                $oferta->titulo,
                $empresaNombre,
                $modalidadNombre,
                $skillsOferta !== '' ? $skillsOferta : 'Stack de la vacante'
            );

            $contenido = $this->aiProvider->generarTexto($prompt, ['max_tokens' => 550, 'temperature' => 0.55]);
            $generadaConIA = true;
        } catch (Throwable $e) {
            $this->errorRepository->registrar([
                'id_tarea' => null,
                'tipo' => 'ia',
                'mensaje' => 'Error al generar carta con Gemini (se usó plantilla base): '.$e->getMessage(),
                'intento' => 1,
                'fecha' => now(),
                'resuelto' => false,
            ]);

            $contenido = $this->plantillaRespaldo($nombreCompleto, $perfil?->titular, $skillsUsuario, $oferta->titulo, $empresaNombre, $modalidadNombre);
        }

        return $this->cartaRepository->crear([
            'id_usuario' => $usuario->id_usuario,
            'id_oferta' => $oferta->id_oferta,
            'titulo' => "Carta para {$oferta->titulo} — {$empresaNombre}",
            'contenido' => $contenido,
            'generada_con_ia' => $generadaConIA,
        ]);
    }

    /** @param array<string, mixed> $datos */
    public function crearManual(Usuario $usuario, array $datos): CartaPresentacion
    {
        return $this->cartaRepository->crear([
            'id_usuario' => $usuario->id_usuario,
            'id_oferta' => $datos['id_oferta'] ?? null,
            'titulo' => $datos['titulo'],
            'contenido' => $datos['contenido'],
            'generada_con_ia' => false,
        ]);
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(CartaPresentacion $carta, array $datos): CartaPresentacion
    {
        return $this->cartaRepository->actualizar($carta, $datos);
    }

    public function eliminar(CartaPresentacion $carta): void
    {
        $this->cartaRepository->eliminar($carta);
    }

    private function plantillaRespaldo(
        string $nombre,
        ?string $titular,
        string $skills,
        string $tituloOferta,
        string $empresa,
        string $modalidad
    ): string {
        $rol = $titular ?: 'profesional de tecnología';
        $stack = $skills !== '' ? $skills : 'desarrollo de software';

        return "Estimado equipo de {$empresa},\n\n"
            ."Me dirijo a ustedes con gran interés para postular a la vacante de {$tituloOferta}. "
            ."Como {$rol}, cuento con experiencia trabajando con {$stack} y disfruto aportar soluciones claras, mantenibles y orientadas a resultados.\n\n"
            ."Me entusiasma la oportunidad de sumar valor a sus proyectos actuales bajo modalidad {$modalidad} y conversar sobre cómo mi perfil encaja con los objetivos del equipo.\n\n"
            ."Quedo atento(a) a cualquier consulta.\n\nSaludos cordiales,\n{$nombre}";
    }
}
