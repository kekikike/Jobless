<?php

namespace App\Services\Ingesta;

use App\Models\FuentePortal;
use App\Services\Ingesta\Conectores\ArbeitnowConnector;
use App\Services\Ingesta\Conectores\JobicyConnector;
use App\Services\Ingesta\Conectores\RemoteOkConnector;
use App\Services\Ingesta\Conectores\TrabajopolisConnector;
use App\Services\Ingesta\Conectores\WeWorkRemotelyConnector;
use App\Services\Ingesta\Conectores\WorkanaConnector;

class RegistroConectores
{
    /** @var array<string, ConectorOfertasInterface> */
    private array $conectores = [];

    public function __construct(
        RemoteOkConnector $remoteOk,
        WeWorkRemotelyConnector $wwr,
        TrabajopolisConnector $trabajopolis,
        WorkanaConnector $workana,
        ArbeitnowConnector $arbeitnow,
        JobicyConnector $jobicy,
    ) {
        foreach ([$remoteOk, $wwr, $trabajopolis, $workana, $arbeitnow, $jobicy] as $conector) {
            $this->conectores[$conector->clave()] = $conector;
        }
    }

    /** @return array<int, string> */
    public function claves(): array
    {
        return array_keys($this->conectores);
    }

    public function resolver(FuentePortal $fuente): ?ConectorOfertasInterface
    {
        $clave = $this->inferirClave($fuente->conector, $fuente->url_base);

        return $clave !== null ? ($this->conectores[$clave] ?? null) : null;
    }

    public function inferirClave(?string $conector, ?string $url): ?string
    {
        $conector = $conector !== null ? strtolower(trim($conector)) : null;
        if ($conector !== null && $conector !== '' && isset($this->conectores[$conector])) {
            return $conector;
        }

        $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;

        return match (true) {
            $host === 'remoteok.com' || str_ends_with($host, '.remoteok.com') => 'remoteok',
            $host === 'weworkremotely.com' || str_ends_with($host, '.weworkremotely.com') => 'wwr',
            $host === 'trabajopolis.bo' || str_ends_with($host, '.trabajopolis.bo') => 'trabajopolis',
            $host === 'workana.com' || str_ends_with($host, '.workana.com') => 'workana',
            $host === 'arbeitnow.com' || str_ends_with($host, '.arbeitnow.com') => 'arbeitnow',
            $host === 'jobicy.com' || str_ends_with($host, '.jobicy.com') => 'jobicy',
            default => null,
        };
    }
}
