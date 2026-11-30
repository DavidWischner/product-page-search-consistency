<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader;

use Generated\Shared\Transfer\SynchronizationDataTransfer;
use Generator;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\IndexNameResolverInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentReaderInterface;

class MissingSearchDocumentReader implements MissingSearchDocumentReaderInterface
{
    /**
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentReaderInterface $searchDocumentReader
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\IndexNameResolverInterface $indexNameResolver
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\ProductPageSearchEntryReaderInterface $productPageSearchEntryReader
     */
    public function __construct(
        protected readonly SearchDocumentReaderInterface $searchDocumentReader,
        protected readonly IndexNameResolverInterface $indexNameResolver,
        protected readonly ProductPageSearchEntryReaderInterface $productPageSearchEntryReader,
    ) {
    }

    /**
     * @param string $storeName
     * @param string $documentType
     * @param int $batchSize
     *
     * @return \Generator<int, list<\Generated\Shared\Transfer\SynchronizationDataTransfer>, mixed, int>
     */
    public function getMissingSearchDocumentBatches(
        string $storeName,
        string $documentType,
        int $batchSize,
    ): Generator {
        $indexName = $this->indexNameResolver->resolvePageSearchIndexName($storeName);
        $readEntryCount = 0;
        $lastReadKey = null;

        while (true) {
            $synchronizationDataTransfers = $this->productPageSearchEntryReader
                ->getEntriesAfterKey($documentType, $storeName, $lastReadKey, $batchSize);
            if ($synchronizationDataTransfers === []) {
                return $readEntryCount;
            }

            $readEntryCount += count($synchronizationDataTransfers);
            $lastReadKey = $synchronizationDataTransfers[array_key_last($synchronizationDataTransfers)]->getKeyOrFail();

            $missingSynchronizationDataTransfers = $this->filterEntriesWithoutSearchDocument($indexName, $synchronizationDataTransfers);
            if ($missingSynchronizationDataTransfers !== []) {
                yield $missingSynchronizationDataTransfers;
            }
        }
    }

    /**
     * @param string $indexName
     * @param list<\Generated\Shared\Transfer\SynchronizationDataTransfer> $synchronizationDataTransfers
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    protected function filterEntriesWithoutSearchDocument(string $indexName, array $synchronizationDataTransfers): array
    {
        $keys = array_map(
            static fn (SynchronizationDataTransfer $synchronizationDataTransfer): string => $synchronizationDataTransfer->getKeyOrFail(),
            $synchronizationDataTransfers,
        );
        $existingDocumentIds = array_flip($this->searchDocumentReader->getExistingDocumentIds($indexName, $keys));

        return array_values(array_filter(
            $synchronizationDataTransfers,
            static fn (SynchronizationDataTransfer $synchronizationDataTransfer): bool => !isset($existingDocumentIds[$synchronizationDataTransfer->getKeyOrFail()]),
        ));
    }
}
