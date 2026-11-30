<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence;

interface ProductPageSearchConsistencyRepositoryInterface
{
    /**
     * Returns the given keys that exist in `spy_product_concrete_page_search`.
     *
     * @param list<string> $keys
     *
     * @return list<string>
     */
    public function getExistingProductConcretePageSearchKeys(array $keys): array;

    /**
     * Returns the given keys that exist in `spy_product_abstract_page_search`.
     *
     * @param list<string> $keys
     *
     * @return list<string>
     */
    public function getExistingProductAbstractPageSearchKeys(array $keys): array;

    /**
     * @param string $storeName
     *
     * @return int
     */
    public function countProductConcretePageSearchEntriesByStore(string $storeName): int;

    /**
     * @param string $storeName
     *
     * @return int
     */
    public function countProductAbstractPageSearchEntriesByStore(string $storeName): int;

    /**
     * Returns at most `$limit` entries of the store ordered by key, starting after `$afterKey` (or from the beginning).
     *
     * @param string $storeName
     * @param string|null $afterKey
     * @param int $limit
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getProductConcretePageSearchEntriesAfterKey(string $storeName, ?string $afterKey, int $limit): array;

    /**
     * Returns at most `$limit` entries of the store ordered by key, starting after `$afterKey` (or from the beginning).
     *
     * @param string $storeName
     * @param string|null $afterKey
     * @param int $limit
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getProductAbstractPageSearchEntriesAfterKey(string $storeName, ?string $afterKey, int $limit): array;
}
