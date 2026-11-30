<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch;

interface SearchDocumentDeleterInterface
{
    /**
     * Returns the number of deleted documents.
     *
     * @param string $indexName
     * @param list<string> $documentIds
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\SearchDocumentDeleteException
     *
     * @return int
     */
    public function deleteDocumentsByIds(string $indexName, array $documentIds): int;
}
