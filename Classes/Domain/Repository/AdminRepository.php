<?php

declare(strict_types=1);

namespace Sng\Solradmin\Domain\Repository;

use GuzzleHttp\Exception\GuzzleException;
use Sng\Solradmin\Domain\Model\Dto\SolrDemand;
use TYPO3\CMS\Core\Http\RequestFactory;

class AdminRepository
{
    public function __construct(
        private readonly RequestFactory $requestFactory
    ) {
    }

    /**
     * @return array{numFound: int, docs: list<array<string, mixed>>}|null
     */
    public function findAll(SolrDemand $demand): ?array
    {
        if ($demand->getConnection() === '') {
            return null;
        }

        try {
            $response = $this->requestFactory->request($this->buildSelectUrl($demand), 'GET', [
                'http_errors' => false,
            ]);
        } catch (GuzzleException) {
            return null;
        }

        if ($response->getStatusCode() !== 200) {
            return null;
        }

        $payload = json_decode($response->getBody()->getContents());
        $results = is_object($payload) ? ($payload->response ?? null) : null;
        if (!is_object($results) || !is_int($results->numFound ?? null) || !is_array($results->docs ?? null)) {
            return null;
        }

        $documents = [];
        foreach ($results->docs as $document) {
            if (!is_object($document)) {
                return null;
            }

            $documents[] = get_object_vars($document);
        }

        return [
            'numFound' => $results->numFound,
            'docs' => $documents,
        ];
    }

    public function remove(SolrDemand $demand, string $id): bool
    {
        if ($demand->getConnection() === '') {
            return false;
        }

        $url = $this->buildBaseUrl($demand) . 'update';
        $options = [
            'headers' => [
                'Content-Type' => 'text/xml',
            ],
            'http_errors' => false,
            'body' => '<delete><id>' . htmlspecialchars($id, ENT_XML1, 'UTF-8') . '</id></delete>',
        ];

        try {
            if ($this->requestFactory->request($url, 'POST', $options)->getStatusCode() !== 200) {
                return false;
            }

            $options['body'] = '<commit />';
            return $this->requestFactory->request($url, 'POST', $options)->getStatusCode() === 200;
        } catch (GuzzleException) {
            return false;
        }
    }

    public function buildBaseUrl(SolrDemand $demand): string
    {
        return $demand->getScheme() . '://' . $demand->getHost() . ':' . $demand->getPort() . rtrim($demand->getPath(), '/') . '/';
    }

    public function buildSelectUrl(SolrDemand $demand): string
    {
        return $this->buildBaseUrl($demand) . 'select?' . http_build_query([
            'q' => $demand->getQuery(),
            'rows' => $demand->getLimit(),
            'start' => $demand->getStart(),
            'fl' => $demand->getFieldList(),
            'wt' => 'json',
        ], '', '&', PHP_QUERY_RFC3986);
    }
}
