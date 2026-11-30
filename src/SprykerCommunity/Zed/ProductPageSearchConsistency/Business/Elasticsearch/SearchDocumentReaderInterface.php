<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch;

use Generator;

interface SearchDocumentReaderInterface
{
    /**
     * @param string $indexName
     * @param string $documentType
     *
     * @return int
     */
    public function countDocumentsByType(string $indexName, string $documentType): int;

    /**
     * @param string $indexName
     * @param list<string> $documentIds
     *
     * @return list<string>
     */
    public function getExistingDocumentIds(string $indexName, array $documentIds): array;

    /**
     * Scrolls in index order through all documents of the given type, so the cluster does not have to sort
     * or hold deep pages; the scroll context is always released, also when the caller stops early.
     *
     * @param string $indexName
     * @param string $documentType
     * @param int $batchSize
     * @param list<non-empty-string> $sourceFields
     *
     * @return \Generator<int, list<\Generated\Shared\Transfer\SearchDocumentTransfer>>
     */
    public function getDocumentBatchesByType(
        string $indexName,
        string $documentType,
        int $batchSize,
        array $sourceFields,
    ): Generator;
}
