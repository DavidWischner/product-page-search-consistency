<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence;

use Generated\Shared\Transfer\SynchronizationDataTransfer;
use Orm\Zed\ProductPageSearch\Persistence\Map\SpyProductAbstractPageSearchTableMap;
use Orm\Zed\ProductPageSearch\Persistence\Map\SpyProductConcretePageSearchTableMap;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Zed\Kernel\Persistence\AbstractRepository;

/**
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\ProductPageSearchConsistencyPersistenceFactory getFactory()
 */
class ProductPageSearchConsistencyRepository extends AbstractRepository implements ProductPageSearchConsistencyRepositoryInterface
{
    /**
     * @param list<string> $keys
     *
     * @return list<string>
     */
    public function getExistingProductConcretePageSearchKeys(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        return array_values($this->getFactory()
            ->getProductConcretePageSearchPropelQuery()
            ->filterByKey_In($keys)
            ->select(SpyProductConcretePageSearchTableMap::COL_KEY)
            ->find()
            ->getData());
    }

    /**
     * @param list<string> $keys
     *
     * @return list<string>
     */
    public function getExistingProductAbstractPageSearchKeys(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        return array_values($this->getFactory()
            ->getProductAbstractPageSearchPropelQuery()
            ->filterByKey_In($keys)
            ->select(SpyProductAbstractPageSearchTableMap::COL_KEY)
            ->find()
            ->getData());
    }

    /**
     * @param string $storeName
     *
     * @return int
     */
    public function countProductConcretePageSearchEntriesByStore(string $storeName): int
    {
        return $this->getFactory()
            ->getProductConcretePageSearchPropelQuery()
            ->filterByStore($storeName)
            ->count();
    }

    /**
     * @param string $storeName
     *
     * @return int
     */
    public function countProductAbstractPageSearchEntriesByStore(string $storeName): int
    {
        return $this->getFactory()
            ->getProductAbstractPageSearchPropelQuery()
            ->filterByStore($storeName)
            ->count();
    }

    /**
     * @param string $storeName
     * @param string|null $afterKey
     * @param int $limit
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getProductConcretePageSearchEntriesAfterKey(string $storeName, ?string $afterKey, int $limit): array
    {
        $productConcretePageSearchQuery = $this->getFactory()
            ->getProductConcretePageSearchPropelQuery()
            ->filterByStore($storeName);
        if ($afterKey !== null) {
            $productConcretePageSearchQuery->filterByKey($afterKey, Criteria::GREATER_THAN);
        }

        /** @var array<array<string, mixed>> $productConcretePageSearchRows */
        $productConcretePageSearchRows = $productConcretePageSearchQuery
            ->orderByKey()
            ->limit($limit)
            ->select([
                SpyProductConcretePageSearchTableMap::COL_KEY,
                SpyProductConcretePageSearchTableMap::COL_FK_PRODUCT,
                SpyProductConcretePageSearchTableMap::COL_STORE,
            ])
            ->find()
            ->getData();

        return $this->mapPageSearchRowsToSynchronizationDataTransfers(
            $productConcretePageSearchRows,
            SpyProductConcretePageSearchTableMap::COL_KEY,
            SpyProductConcretePageSearchTableMap::COL_FK_PRODUCT,
            SpyProductConcretePageSearchTableMap::COL_STORE,
        );
    }

    /**
     * @param string $storeName
     * @param string|null $afterKey
     * @param int $limit
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getProductAbstractPageSearchEntriesAfterKey(string $storeName, ?string $afterKey, int $limit): array
    {
        $productAbstractPageSearchQuery = $this->getFactory()
            ->getProductAbstractPageSearchPropelQuery()
            ->filterByStore($storeName);
        if ($afterKey !== null) {
            $productAbstractPageSearchQuery->filterByKey($afterKey, Criteria::GREATER_THAN);
        }

        /** @var array<array<string, mixed>> $productAbstractPageSearchRows */
        $productAbstractPageSearchRows = $productAbstractPageSearchQuery
            ->orderByKey()
            ->limit($limit)
            ->select([
                SpyProductAbstractPageSearchTableMap::COL_KEY,
                SpyProductAbstractPageSearchTableMap::COL_FK_PRODUCT_ABSTRACT,
                SpyProductAbstractPageSearchTableMap::COL_STORE,
            ])
            ->find()
            ->getData();

        return $this->mapPageSearchRowsToSynchronizationDataTransfers(
            $productAbstractPageSearchRows,
            SpyProductAbstractPageSearchTableMap::COL_KEY,
            SpyProductAbstractPageSearchTableMap::COL_FK_PRODUCT_ABSTRACT,
            SpyProductAbstractPageSearchTableMap::COL_STORE,
        );
    }

    /**
     * @param array<array<string, mixed>> $pageSearchRows
     * @param string $keyColumn
     * @param string $entityIdColumn
     * @param string $storeColumn
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    protected function mapPageSearchRowsToSynchronizationDataTransfers(
        array $pageSearchRows,
        string $keyColumn,
        string $entityIdColumn,
        string $storeColumn,
    ): array {
        $pageSearchEntryMapper = $this->getFactory()->createPageSearchEntryMapper();

        $synchronizationDataTransfers = [];
        foreach ($pageSearchRows as $pageSearchRow) {
            $synchronizationDataTransfers[] = $pageSearchEntryMapper->mapPageSearchRowToSynchronizationDataTransfer(
                $pageSearchRow,
                new SynchronizationDataTransfer(),
                $keyColumn,
                $entityIdColumn,
                $storeColumn,
            );
        }

        return $synchronizationDataTransfers;
    }
}
