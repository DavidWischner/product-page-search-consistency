<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Deleter;

interface OrphanedSearchDocumentDeleterInterface
{
    /**
     * Re-checks the page search entries right before deleting, so a document whose entry was published
     * in the meantime is kept. Returns the number of deleted documents.
     *
     * @param string $storeName
     * @param string $documentType
     * @param list<string> $documentIds
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\SearchDocumentDeleteException
     *
     * @return int
     */
    public function deleteOrphanedSearchDocuments(string $storeName, string $documentType, array $documentIds): int;
}
