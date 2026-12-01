<?php

declare(strict_types=1);

namespace Sng\Solradmin\Service;

class AdminService
{
    /**
     * @param array<string, array{scheme: string, host: string, port: string, path: string, fieldList: string}> $settings
     * @return array<string, string>
     */
    public function buildConnectionsSelect(array $settings): array
    {
        $select = [];
        foreach ($settings as $connectionName => $connection) {
            $select[$connectionName] = $connection['scheme'] . '://' . $connection['host'] . ':' . $connection['port'] . $connection['path'];
        }

        return $select;
    }
}
