<?php

declare(strict_types=1);

namespace Sng\Solradmin\Domain\Model\Dto;

class SolrDemand
{
    protected string $scheme = '';

    protected string $host = '';

    protected string $port = '';

    protected string $path = '';

    protected int $limit = 0;

    protected int $start = 0;

    protected string $fieldList = '';

    protected string $query = '*:*';

    protected string $connection = '';

    public function getScheme(): string
    {
        return $this->scheme;
    }

    public function setScheme(string $scheme): void
    {
        $this->scheme = $scheme;
    }

    public function getHost(): string
    {
        return $this->host;
    }

    public function setHost(string $host): void
    {
        $this->host = $host;
    }

    public function getPort(): string
    {
        return $this->port;
    }

    public function setPort(string $port): void
    {
        $this->port = $port;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function setPath(string $path): void
    {
        $this->path = $path;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }

    public function setLimit(int $limit): void
    {
        $this->limit = $limit;
    }

    public function getStart(): int
    {
        return $this->start;
    }

    public function setStart(int $start): void
    {
        $this->start = $start;
    }

    public function getFieldList(): string
    {
        return $this->fieldList;
    }

    /**
     * @return list<string>
     */
    public function getFieldListArray(): array
    {
        return explode(',', $this->fieldList);
    }

    public function setFieldList(string $fieldList): void
    {
        $this->fieldList = $fieldList;
    }

    public function getQuery(): string
    {
        return $this->query;
    }

    public function setQuery(string $query): void
    {
        $this->query = $query;
    }

    public function getConnection(): string
    {
        return $this->connection;
    }

    public function setConnection(string $connection): void
    {
        $this->connection = $connection;
    }

    /**
     * @return array{query: string, connection: string}
     */
    public function toArray(): array
    {
        return [
            'query' => $this->query,
            'connection' => $this->connection,
        ];
    }
}
