<?php

declare(strict_types=1);

namespace Sng\Solradmin\Controller;

use Psr\Http\Message\ResponseInterface;
use Sng\Solradmin\Domain\Model\Dto\SolrDemand;
use Sng\Solradmin\Domain\Repository\AdminRepository;
use Sng\Solradmin\Pagination\SimplePagination;
use Sng\Solradmin\Service\AdminService;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

/**
 * @phpstan-type Connections array<string, array{scheme: string, host: string, port: string, path: string, fieldList: string}>
 */
class AdminController extends ActionController
{
    private const QUERY_KEY = 'system_solradmin/list/query';

    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly AdminRepository $adminRepository,
        private readonly AdminService $adminService,
    ) {
    }

    protected function initializeAction(): void
    {
        if ($this->arguments->hasArgument('overwriteDemand')) {
            $this->arguments->getArgument('overwriteDemand')
                ->getPropertyMappingConfiguration()
                ->allowProperties('query', 'connection');
        }
    }

    public function listAction(?SolrDemand $overwriteDemand = null, int $currentPage = 1): ResponseInterface
    {
        $currentPage = max(1, $currentPage);
        $connections = $this->getConnections();
        $demand = $this->createDemand($connections, $overwriteDemand);
        $demand->setStart(($currentPage - 1) * $demand->getLimit());
        $this->getBackendUser()->pushModuleData(self::QUERY_KEY, $demand->getQuery());
        $response = $this->adminRepository->findAll($demand);

        $moduleTemplate = $this->createModuleTemplate();
        if ($response !== null && $response['numFound'] > 0) {
            $pagination = new SimplePagination($response['numFound'], $currentPage, $demand->getLimit());
            $pagination->setMaximumNumberOfLinks(10);
            $pagination->generate();
            $moduleTemplate->assign('pagination', $pagination);
        }

        $moduleTemplate->assignMultiple([
            'currentPage' => $currentPage,
            'demand' => $demand,
            'overwriteDemandArray' => $demand->toArray(),
            'response' => $response,
            'solrUnavailable' => $response === null,
            'solrurl' => $this->adminRepository->buildBaseUrl($demand),
            'connections' => $this->adminService->buildConnectionsSelect($connections),
        ]);
        return $moduleTemplate->renderResponse('Admin/List');
    }

    public function detailAction(string $solrid, ?SolrDemand $overwriteDemand = null, int $currentPage = 1): ResponseInterface
    {
        $demand = $this->createDemand($this->getConnections(), $overwriteDemand);
        $listArguments = $demand->toArray();
        $demand->setQuery('id:"' . addcslashes($solrid, "\\\"") . '"');
        $demand->setFieldList('*');
        $demand->setLimit(1);

        $response = $this->adminRepository->findAll($demand);

        $moduleTemplate = $this->createModuleTemplate();
        $moduleTemplate->assignMultiple([
            'currentPage' => $currentPage,
            'overwriteDemandArray' => $listArguments,
            'doc' => $response['docs'][0] ?? null,
            'solrUnavailable' => $response === null,
        ]);
        return $moduleTemplate->renderResponse('Admin/Detail');
    }

    public function deleteAction(string $solrid, ?SolrDemand $overwriteDemand = null, int $currentPage = 1): ResponseInterface
    {
        if ($this->request->getMethod() !== 'POST') {
            return $this->htmlResponse('')->withStatus(405)->withHeader('Allow', 'POST');
        }

        $demand = $this->createDemand($this->getConnections(), $overwriteDemand);
        if ($solrid !== '' && !$this->adminRepository->remove($demand, $solrid)) {
            $this->addFlashMessage('The Solr record could not be deleted.', '', ContextualFeedbackSeverity::ERROR);
        }

        return $this->redirect('list', null, null, [
            'overwriteDemand' => $demand->toArray(),
            'currentPage' => $currentPage,
        ]);
    }

    private function createModuleTemplate(): ModuleTemplate
    {
        $moduleTemplate = $this->moduleTemplateFactory->create($this->request);
        $moduleTemplate->getDocHeaderComponent()->disable();
        return $moduleTemplate;
    }

    /**
     * @return Connections
     */
    private function getConnections(): array
    {
        $connections = $this->settings['connections'] ?? [];
        if (!is_array($connections)) {
            return [];
        }

        $configuredConnections = [];
        foreach ($connections as $key => $connection) {
            if (!is_string($key) || !is_array($connection)) {
                continue;
            }

            $configuredConnections[$key] = [
                'scheme' => $this->getConnectionValue($connection, 'scheme', 'http'),
                'host' => $this->getConnectionValue($connection, 'host', '127.0.0.1'),
                'port' => $this->getConnectionValue($connection, 'port', '8983'),
                'path' => $this->getConnectionValue($connection, 'path', '/solr/'),
                'fieldList' => $this->getConnectionValue($connection, 'fieldList', 'id'),
            ];
        }

        return $configuredConnections;
    }

    /**
     * @param array<array-key, mixed> $connection
     */
    private function getConnectionValue(array $connection, string $key, string $default): string
    {
        $value = $connection[$key] ?? null;
        return is_string($value) && $value !== '' ? $value : $default;
    }

    /**
     * @param Connections $connections
     */
    private function createDemand(array $connections, ?SolrDemand $overwriteDemand): SolrDemand
    {
        $demand = new SolrDemand();
        $connectionName = $overwriteDemand?->getConnection() ?? '';
        if (!isset($connections[$connectionName])) {
            $connectionName = array_key_first($connections) ?? '';
        }

        $connection = $connections[$connectionName] ?? null;
        if ($connection !== null) {
            $demand->setConnection($connectionName);
            $demand->setScheme($connection['scheme']);
            $demand->setHost($connection['host']);
            $demand->setPort($connection['port']);
            $demand->setPath($connection['path']);
            $demand->setFieldList($connection['fieldList']);
        }

        $itemsPerPage = $this->settings['itemsPerPage'] ?? null;
        $demand->setLimit(is_numeric($itemsPerPage) ? max(1, (int) $itemsPerPage) : 10);
        $query = $overwriteDemand?->getQuery() ?? $this->getBackendUser()->getModuleData(self::QUERY_KEY);
        if (is_string($query) && $query !== '') {
            $demand->setQuery($query);
        }

        return $demand;
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof BackendUserAuthentication) {
            throw new \LogicException('SolrAdmin requires an authenticated backend user.', 1796113800);
        }

        return $backendUser;
    }
}
