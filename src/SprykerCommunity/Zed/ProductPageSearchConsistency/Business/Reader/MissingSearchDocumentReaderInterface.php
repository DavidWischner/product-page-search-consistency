<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader;

use Generator;

interface MissingSearchDocumentReaderInterface
{
    /**
     * Yields only batches that contain page search entries without a document in the search index.
     * Returns the number of read page search entries.
     *
     * @param string $storeName
     * @param string $documentType
     * @param int $batchSize
     *
     * @return \Generator<int, list<\Generated\Shared\Transfer\SynchronizationDataTransfer>, mixed, int>
     */
    public function getMissingSearchDocumentBatches(string $storeName, string $documentType, int $batchSize): Generator;
}
