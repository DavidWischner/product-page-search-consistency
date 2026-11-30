<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader;

use Generator;

interface OrphanedSearchDocumentReaderInterface
{
    /**
     * Yields only batches that contain orphaned documents: documents in the search index without a page search entry.
     * Returns the number of read search documents.
     *
     * @param string $storeName
     * @param string $documentType
     * @param int $batchSize
     *
     * @return \Generator<int, list<\Generated\Shared\Transfer\SearchDocumentTransfer>, mixed, int>
     */
    public function getOrphanedSearchDocumentBatches(string $storeName, string $documentType, int $batchSize): Generator;
}
