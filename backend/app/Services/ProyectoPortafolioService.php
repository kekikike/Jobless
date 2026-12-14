<?php

namespace App\Services;

use App\Models\Habilidad;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Repositories\Contracts\HabilidadRepositoryInterface;
use App\Repositories\Contracts\ProyectoPortafolioRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class ProyectoPortafolioService
{
    public function __construct(
        private readonly ProyectoPortafolioRepositoryInterface $proyectoRepository,
        private readonly HabilidadRepositoryInterface $habilidadRepository,
    ) {}

    /** @return Collection<int, Proyecto> */
    public function listarPorUsuario(Usuario $usuario): Collection
    {
        return $this->proyectoRepository->listarPorUsuario($usuario->id_usuario);
    }

    /** @param array<string, mixed> $datos */
    public function crear(Usuario $usuario, array $datos): Proyecto
    {
        $habilidadIds = $this->resolverHabilidades($datos);

        return $this->proyectoRepository->crear([
            'id_usuario' => $usuario->id_usuario,
            'nombre' => $datos['nombre'] ?? $datos['titulo'],
            'descripcion' => $datos['descripcion'],
            'url' => $datos['url'] ?? null,
        ], $habilidadIds);
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Proyecto $proyecto, array $datos): Proyecto
    {
        $habilidadIds = (array_key_exists('habilidades', $datos) || array_key_exists('tecnologias', $datos))
            ? $this->resolverHabilidades($datos)
            : null;

        return $this->proyectoRepository->actualizar($proyecto, [
            'nombre' => $datos['nombre'] ?? $datos['titulo'] ?? $proyecto->nombre,
            'descripcion' => $datos['descripcion'] ?? $proyecto->descripcion,
            'url' => array_key_exists('url', $datos) ? $datos['url'] : $proyecto->url,
        ], $habilidadIds);
    }

    public function eliminar(Proyecto $proyecto): void
    {
        $this->proyectoRepository->eliminar($proyecto);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<int, int>
     */
    private function resolverHabilidades(array $datos): array
    {
        if (! empty($datos['habilidades']) && is_array($datos['habilidades'])) {
            return array_map('intval', $datos['habilidades']);
        }

        $nombres = array_values(array_filter(array_map('trim', $datos['tecnologias'] ?? [])));
        if ($nombres === []) {
            return [];
        }

        $catalogo = $this->habilidadRepository->buscarCatalogo()
            ->keyBy(fn (Habilidad $h) => mb_strtolower($h->nombre));

        $ids = [];
        foreach ($nombres as $nombre) {
            $clave = mb_strtolower($nombre);
            if (isset($catalogo[$clave])) {
                $ids[] = (int) $catalogo[$clave]->id_habilidad;
            } else {
                $creada = Habilidad::firstOrCreate(
                    ['nombre' => $nombre],
                    ['tipo' => 'otro']
                );
                $ids[] = (int) $creada->id_habilidad;
            }
        }

        return array_values(array_unique($ids));
    }
}
