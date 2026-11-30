<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business;

use Elastica\Client;
use Spryker\Zed\Kernel\Business\AbstractBusinessFactory;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Deleter\OrphanedSearchDocumentDeleter;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Deleter\OrphanedSearchDocumentDeleterInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\IndexNameResolver;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\IndexNameResolverInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentDeleter;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentDeleterInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentReader;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentReaderInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\MissingSearchDocumentReader;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\MissingSearchDocumentReaderInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\OrphanedSearchDocumentReader;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\OrphanedSearchDocumentReaderInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\ProductPageSearchEntryReader;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\ProductPageSearchEntryReaderInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\SearchDocumentCountReader;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\SearchDocumentCountReaderInterface;

/**
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\ProductPageSearchConsistencyConfig getConfig()
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\ProductPageSearchConsistencyRepositoryInterface getRepository()
 */
class ProductPageSearchConsistencyBusinessFactory extends AbstractBusinessFactory
{
    /**
     * @return \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\SearchDocumentCountReaderInterface
     */
    public function createSearchDocumentCountReader(): SearchDocumentCountReaderInterface
    {
        return new SearchDocumentCountReader(
            $this->createSearchDocumentReader(),
            $this->createIndexNameResolver(),
        );
    }

    /**
     * @return \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\OrphanedSearchDocumentReaderInterface
     */
    public function createOrphanedSearchDocumentReader(): OrphanedSearchDocumentReaderInterface
    {
        return new OrphanedSearchDocumentReader(
            $this->createSearchDocumentReader(),
            $this->createIndexNameResolver(),
            $this->createProductPageSearchEntryReader(),
            $this->getConfig(),
        );
    }

    /**
     * @return \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\MissingSearchDocumentReaderInterface
     */
    public function createMissingSearchDocumentReader(): MissingSearchDocumentReaderInterface
    {
        return new MissingSearchDocumentReader(
            $this->createSearchDocumentReader(),
            $this->createIndexNameResolver(),
            $this->createProductPageSearchEntryReader(),
        );
    }

    /**
     * @return \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Deleter\OrphanedSearchDocumentDeleterInterface
     */
    public function createOrphanedSearchDocumentDeleter(): OrphanedSearchDocumentDeleterInterface
    {
        return new OrphanedSearchDocumentDeleter(
            $this->createSearchDocumentDeleter(),
            $this->createIndexNameResolver(),
            $this->createProductPageSearchEntryReader(),
        );
    }

    /**
     * @return \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\ProductPageSearchEntryReaderInterface
     */
    public function createProductPageSearchEntryReader(): ProductPageSearchEntryReaderInterface
    {
        return new ProductPageSearchEntryReader($this->getRepository());
    }

    /**
     * @return \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentReaderInterface
     */
    public function createSearchDocumentReader(): SearchDocumentReaderInterface
    {
        return new SearchDocumentReader($this->createElasticsearchClient());
    }

    /**
     * @return \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentDeleterInterface
     */
    public function createSearchDocumentDeleter(): SearchDocumentDeleterInterface
    {
        return new SearchDocumentDeleter($this->createElasticsearchClient());
    }

    /**
     * @return \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\IndexNameResolverInterface
     */
    public function createIndexNameResolver(): IndexNameResolverInterface
    {
        return new IndexNameResolver($this->getConfig());
    }

    /**
     * @return \Elastica\Client
     */
    public function createElasticsearchClient(): Client
    {
        return new Client($this->getConfig()->getElasticsearchClientConfig());
    }
}
