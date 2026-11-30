<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency;

use Spryker\Shared\ProductPageSearch\ProductPageSearchConstants;
use Spryker\Shared\SearchElasticsearch\SearchElasticsearchConstants;
use Spryker\Zed\Kernel\AbstractBundleConfig;

class ProductPageSearchConsistencyConfig extends AbstractBundleConfig
{
    /**
     * @uses \Spryker\Zed\PublishAndSynchronizeHealthCheckSearch\PublishAndSynchronizeHealthCheckSearchConfig::SOURCE_IDENTIFIER
     *
     * @var string
     */
    protected const SEARCH_SOURCE_IDENTIFIER_PAGE = 'page';

    /**
     * @var int
     */
    protected const DEFAULT_BATCH_SIZE = 1000;

    /**
     * @var int
     */
    protected const MAX_BATCH_SIZE = 5000;

    protected const FULL_SYNC_MISSING_RATIO = 0.5;

    /**
     * @var int
     */
    protected const MAX_IDS_PER_SYNC_COMMAND = 500;

    /**
     * @var int
     */
    protected const ORPHANED_SEARCH_DOCUMENT_DELETE_PAUSE_IN_MICROSECONDS = 200000;

    /**
     * @var non-empty-string
     */
    protected const SEARCH_RESULT_DATA_SKU_FIELD = 'search-result-data.sku';

    /**
     * @var non-empty-string
     */
    protected const SEARCH_RESULT_DATA_NAME_FIELD = 'search-result-data.name';

    /**
     * @var non-empty-string
     */
    protected const SEARCH_RESULT_DATA_ABSTRACT_SKU_FIELD = 'search-result-data.abstract_sku';

    /**
     * @var non-empty-string
     */
    protected const SEARCH_RESULT_DATA_ABSTRACT_NAME_FIELD = 'search-result-data.abstract_name';

    /**
     * @var string
     */
    protected const CLIENT_CONFIG_TRANSPORT = 'transport';

    /**
     * @var string
     */
    protected const CLIENT_CONFIG_PORT = 'port';

    /**
     * @var string
     */
    protected const CLIENT_CONFIG_HOST = 'host';

    /**
     * @var string
     */
    protected const CLIENT_CONFIG_HEADERS = 'headers';

    /**
     * @var string
     */
    protected const HEADER_AUTHORIZATION = 'Authorization';

    /**
     * @var string
     */
    protected const DEFAULT_TRANSPORT = 'http';

    /**
     * Specification:
     * - Returns the source identifier of the search index that holds the product page documents.
     *
     * @api
     *
     * @return string
     */
    public function getPageSearchSourceIdentifier(): string
    {
        return static::SEARCH_SOURCE_IDENTIFIER_PAGE;
    }

    /**
     * Specification:
     * - Returns the prefix of all search index names, as configured for the SearchElasticsearch module.
     *
     * @api
     *
     * @return string
     */
    public function getSearchIndexPrefix(): string
    {
        return (string)$this->get(SearchElasticsearchConstants::INDEX_PREFIX, '');
    }

    /**
     * Specification:
     * - Returns the Elastica client configuration, built from the same config keys as the SearchElasticsearch module.
     *
     * @api
     *
     * @see \Spryker\Shared\SearchElasticsearch\SearchElasticsearchConfig::getClientConfig()
     *
     * @return array<string, mixed>
     */
    public function getElasticsearchClientConfig(): array
    {
        if ($this->getConfig()->hasValue(SearchElasticsearchConstants::CLIENT_CONFIGURATION)) {
            return $this->get(SearchElasticsearchConstants::CLIENT_CONFIGURATION, []);
        }

        $clientConfig = $this->getConfig()->hasValue(SearchElasticsearchConstants::EXTRA)
            ? $this->get(SearchElasticsearchConstants::EXTRA, [])
            : [];

        $clientConfig[static::CLIENT_CONFIG_TRANSPORT] = ucfirst((string)$this->get(SearchElasticsearchConstants::TRANSPORT, static::DEFAULT_TRANSPORT));
        $clientConfig[static::CLIENT_CONFIG_PORT] = $this->get(SearchElasticsearchConstants::PORT, null);
        $clientConfig[static::CLIENT_CONFIG_HOST] = $this->get(SearchElasticsearchConstants::HOST, null);

        $authHeader = (string)$this->get(SearchElasticsearchConstants::AUTH_HEADER, '');
        if ($authHeader === '') {
            return $clientConfig;
        }

        $clientConfig[static::CLIENT_CONFIG_HEADERS] = [
            static::HEADER_AUTHORIZATION => sprintf('Basic %s', $authHeader),
        ];

        return $clientConfig;
    }

    /**
     * Specification:
     * - Returns the search document types that are compared between the page search index and the page search tables.
     *
     * @api
     *
     * @return list<string>
     */
    public function getDocumentTypes(): array
    {
        return [
            ProductPageSearchConstants::PRODUCT_CONCRETE_RESOURCE_NAME,
            ProductPageSearchConstants::PRODUCT_ABSTRACT_RESOURCE_NAME,
        ];
    }

    /**
     * Specification:
     * - Returns the default number of search documents or page search entries read per batch.
     *
     * @api
     *
     * @return int
     */
    public function getDefaultBatchSize(): int
    {
        return static::DEFAULT_BATCH_SIZE;
    }

    /**
     * Specification:
     * - Returns the maximum allowed number of search documents or page search entries read per batch.
     *
     * @api
     *
     * @return int
     */
    public function getMaxBatchSize(): int
    {
        return static::MAX_BATCH_SIZE;
    }

    /**
     * Specification:
     * - Returns the share of missing documents among all page search entries above which a full re-sync
     *   (without IDs) is suggested instead of re-syncing the single entities.
     *
     * @api
     *
     * @return float
     */
    public function getFullSyncMissingRatio(): float
    {
        return static::FULL_SYNC_MISSING_RATIO;
    }

    /**
     * Specification:
     * - Returns the maximum number of entity IDs per suggested re-sync command; more IDs are split into several commands.
     *
     * @api
     *
     * @return int
     */
    public function getMaxIdsPerSyncCommand(): int
    {
        return static::MAX_IDS_PER_SYNC_COMMAND;
    }

    /**
     * Specification:
     * - Returns the pause between two delete batches, to keep the load on the search cluster low.
     *
     * @api
     *
     * @return int
     */
    public function getOrphanedSearchDocumentDeletePauseInMicroseconds(): int
    {
        return static::ORPHANED_SEARCH_DOCUMENT_DELETE_PAUSE_IN_MICROSECONDS;
    }

    /**
     * Specification:
     * - Returns the source fields loaded for each search document, used to identify an orphaned document.
     *
     * @api
     *
     * @return list<non-empty-string>
     */
    public function getOrphanedSearchDocumentSourceFields(): array
    {
        return [
            static::SEARCH_RESULT_DATA_SKU_FIELD,
            static::SEARCH_RESULT_DATA_NAME_FIELD,
            static::SEARCH_RESULT_DATA_ABSTRACT_SKU_FIELD,
            static::SEARCH_RESULT_DATA_ABSTRACT_NAME_FIELD,
        ];
    }
}
