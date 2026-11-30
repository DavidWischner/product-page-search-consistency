<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business;

use Generator;
use Spryker\Zed\Kernel\Business\AbstractFacade;

/**
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\ProductPageSearchConsistencyBusinessFactory getFactory()
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\ProductPageSearchConsistencyRepositoryInterface getRepository()
 */
class ProductPageSearchConsistencyFacade extends AbstractFacade implements ProductPageSearchConsistencyFacadeInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @param string $storeName
     * @param string $documentType
     *
     * @return int
     */
    public function countSearchDocuments(string $storeName, string $documentType): int
    {
        return $this->getFactory()
            ->createSearchDocumentCountReader()
            ->countSearchDocuments($storeName, $documentType);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @param string $storeName
     * @param string $documentType
     *
     * @return int
     */
    public function countPageSearchEntries(string $storeName, string $documentType): int
    {
        return $this->getFactory()
            ->createProductPageSearchEntryReader()
            ->countEntriesByStore($documentType, $storeName);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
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
        return $this->getFactory()
            ->createOrphanedSearchDocumentReader()
            ->getOrphanedSearchDocumentBatches($storeName, $documentType, $batchSize);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @param string $storeName
     * @param string $documentType
     * @param list<string> $documentIds
     *
     * @return int
     */
    public function deleteOrphanedSearchDocuments(string $storeName, string $documentType, array $documentIds): int
    {
        return $this->getFactory()
            ->createOrphanedSearchDocumentDeleter()
            ->deleteOrphanedSearchDocuments($storeName, $documentType, $documentIds);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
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
        return $this->getFactory()
            ->createMissingSearchDocumentReader()
            ->getMissingSearchDocumentBatches($storeName, $documentType, $batchSize);
    }
}
