<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\Propel\Mapper;

use Generated\Shared\Transfer\SynchronizationDataTransfer;

class PageSearchEntryMapper implements PageSearchEntryMapperInterface
{
    /**
     * @param array<string, mixed> $pageSearchRow
     * @param \Generated\Shared\Transfer\SynchronizationDataTransfer $synchronizationDataTransfer
     * @param string $keyColumn
     * @param string $entityIdColumn
     * @param string $storeColumn
     *
     * @return \Generated\Shared\Transfer\SynchronizationDataTransfer
     */
    public function mapPageSearchRowToSynchronizationDataTransfer(
        array $pageSearchRow,
        SynchronizationDataTransfer $synchronizationDataTransfer,
        string $keyColumn,
        string $entityIdColumn,
        string $storeColumn,
    ): SynchronizationDataTransfer {
        return $synchronizationDataTransfer
            ->setKey($pageSearchRow[$keyColumn])
            ->setReference((string)$pageSearchRow[$entityIdColumn])
            ->setStore($pageSearchRow[$storeColumn]);
    }
}
