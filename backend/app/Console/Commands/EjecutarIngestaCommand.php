<?php

namespace App\Console\Commands;

use App\Services\IngestaService;
use Illuminate\Console\Command;

class EjecutarIngestaCommand extends Command
{
    protected $signature = 'ingesta:ejecutar {--fuente= : ID de una fuente específica}';

    protected $description = 'Ejecuta la extracción automatizada de ofertas laborales desde fuentes activas (conectores directos y Firecrawl como respaldo) (RF-06).';

    public function handle(IngestaService $ingestaService): int
    {
        $idFuente = $this->option('fuente') ? (int) $this->option('fuente') : null;
        $resumen = $ingestaService->ejecutarFuentes($idFuente);

        $this->info(sprintf(
            'Ingesta completada — Fuentes: %d | Extraídas: %d | Procesadas: %d | Creadas: %d | Duplicadas: %d | Errores: %d',
            $resumen['fuentes'],
            $resumen['extraidas'],
            $resumen['procesadas'],
            $resumen['creadas'],
            $resumen['duplicadas'],
            $resumen['errores']
        ));

        return self::SUCCESS;
    }
}
