<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader;

use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\IndexNameResolverInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentReaderInterface;

class SearchDocumentCountReader implements SearchDocumentCountReaderInterface
{
    /**
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentReaderInterface $searchDocumentReader
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\IndexNameResolverInterface $indexNameResolver
     */
    public function __construct(
        protected readonly SearchDocumentReaderInterface $searchDocumentReader,
        protected readonly IndexNameResolverInterface $indexNameResolver,
    ) {
    }

    /**
     * @param string $storeName
     * @param string $documentType
     *
     * @return int
     */
    public function countSearchDocuments(string $storeName, string $documentType): int
    {
        return $this->searchDocumentReader->countDocumentsByType(
            $this->indexNameResolver->resolvePageSearchIndexName($storeName),
            $documentType,
        );
    }
}
