<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\Propel\Mapper;

use Generated\Shared\Transfer\SynchronizationDataTransfer;

interface PageSearchEntryMapperInterface
{
    /**
     * Maps a page search row to `key`, `store` and the ID of the published entity as `reference`.
     *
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
    ): SynchronizationDataTransfer;
}
