<?php

namespace App\Services\Ingesta;

use App\Models\FuentePortal;

interface ConectorOfertasInterface
{
    /** Clave técnica del conector (se guarda en fuentes_portales.conector). */
    public function clave(): string;

    /**
     * Extrae vacantes reales de la fuente con su URL directa.
     *
     * @return array<int, array{
     *     titulo: string,
     *     empresa: string,
     *     modalidad: string,
     *     descripcion: string,
     *     salario_min: ?float,
     *     salario_max: ?float,
     *     moneda: ?string,
     *     fecha_publicacion: string,
     *     url_origen: string,
     *     etiquetas: array<int, string>
     * }>
     */
    public function obtenerOfertas(FuentePortal $fuente, int $limite): array;
}
