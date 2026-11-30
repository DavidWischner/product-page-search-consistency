<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader;

interface ProductPageSearchEntryReaderInterface
{
    /**
     * @param string $documentType
     * @param list<string> $keys
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\UnsupportedSearchDocumentTypeException
     *
     * @return list<string>
     */
    public function getExistingKeys(string $documentType, array $keys): array;

    /**
     * @param string $documentType
     * @param string $storeName
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\UnsupportedSearchDocumentTypeException
     *
     * @return int
     */
    public function countEntriesByStore(string $documentType, string $storeName): int;

    /**
     * Returns at most `$limit` entries of the store ordered by key, starting after `$afterKey` (or from the beginning).
     *
     * @param string $documentType
     * @param string $storeName
     * @param string|null $afterKey
     * @param int $limit
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\UnsupportedSearchDocumentTypeException
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getEntriesAfterKey(string $documentType, string $storeName, ?string $afterKey, int $limit): array;
}
