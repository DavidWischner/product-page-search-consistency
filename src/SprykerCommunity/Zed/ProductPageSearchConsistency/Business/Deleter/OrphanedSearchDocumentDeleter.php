<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Deleter;

use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\IndexNameResolverInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentDeleterInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\ProductPageSearchEntryReaderInterface;

class OrphanedSearchDocumentDeleter implements OrphanedSearchDocumentDeleterInterface
{
    /**
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentDeleterInterface $searchDocumentDeleter
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\IndexNameResolverInterface $indexNameResolver
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\ProductPageSearchEntryReaderInterface $productPageSearchEntryReader
     */
    public function __construct(
        protected readonly SearchDocumentDeleterInterface $searchDocumentDeleter,
        protected readonly IndexNameResolverInterface $indexNameResolver,
        protected readonly ProductPageSearchEntryReaderInterface $productPageSearchEntryReader,
    ) {
    }

    /**
     * @param string $storeName
     * @param string $documentType
     * @param list<string> $documentIds
     *
     * @return int
     */
    public function deleteOrphanedSearchDocuments(string $storeName, string $documentType, array $documentIds): int
    {
        $existingKeys = $this->productPageSearchEntryReader->getExistingKeys($documentType, $documentIds);
        $orphanedDocumentIds = array_values(array_diff($documentIds, $existingKeys));

        return $this->searchDocumentDeleter->deleteDocumentsByIds(
            $this->indexNameResolver->resolvePageSearchIndexName($storeName),
            $orphanedDocumentIds,
        );
    }
}
