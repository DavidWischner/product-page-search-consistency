<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader;

use Generated\Shared\Transfer\SearchDocumentTransfer;
use Generator;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\IndexNameResolverInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentReaderInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\ProductPageSearchConsistencyConfig;

class OrphanedSearchDocumentReader implements OrphanedSearchDocumentReaderInterface
{
    /**
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\SearchDocumentReaderInterface $searchDocumentReader
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch\IndexNameResolverInterface $indexNameResolver
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader\ProductPageSearchEntryReaderInterface $productPageSearchEntryReader
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\ProductPageSearchConsistencyConfig $config
     */
    public function __construct(
        protected readonly SearchDocumentReaderInterface $searchDocumentReader,
        protected readonly IndexNameResolverInterface $indexNameResolver,
        protected readonly ProductPageSearchEntryReaderInterface $productPageSearchEntryReader,
        protected readonly ProductPageSearchConsistencyConfig $config,
    ) {
    }

    /**
     * @param string $storeName
     * @param string $documentType
     * @param int $batchSize
     *
     * @return \Generator<int, list<\Generated\Shared\Transfer\SearchDocumentTransfer>, mixed, int>
     */
    public function getOrphanedSearchDocumentBatches(
        string $storeName,
        string $documentType,
        int $batchSize,
    ): Generator {
        $readDocumentCount = 0;
        $searchDocumentBatches = $this->searchDocumentReader->getDocumentBatchesByType(
            $this->indexNameResolver->resolvePageSearchIndexName($storeName),
            $documentType,
            $batchSize,
            $this->config->getOrphanedSearchDocumentSourceFields(),
        );

        foreach ($searchDocumentBatches as $searchDocumentTransfers) {
            $readDocumentCount += count($searchDocumentTransfers);

            $orphanedSearchDocumentTransfers = $this->filterOrphanedSearchDocuments($documentType, $searchDocumentTransfers);
            if ($orphanedSearchDocumentTransfers !== []) {
                yield $orphanedSearchDocumentTransfers;
            }
        }

        return $readDocumentCount;
    }

    /**
     * @param string $documentType
     * @param list<\Generated\Shared\Transfer\SearchDocumentTransfer> $searchDocumentTransfers
     *
     * @return list<\Generated\Shared\Transfer\SearchDocumentTransfer>
     */
    protected function filterOrphanedSearchDocuments(string $documentType, array $searchDocumentTransfers): array
    {
        $documentIds = array_map(
            static fn (SearchDocumentTransfer $searchDocumentTransfer): string => $searchDocumentTransfer->getIdOrFail(),
            $searchDocumentTransfers,
        );
        $existingKeys = array_flip($this->productPageSearchEntryReader->getExistingKeys($documentType, $documentIds));

        return array_values(array_filter(
            $searchDocumentTransfers,
            static fn (SearchDocumentTransfer $searchDocumentTransfer): bool => !isset($existingKeys[$searchDocumentTransfer->getIdOrFail()]),
        ));
    }
}
