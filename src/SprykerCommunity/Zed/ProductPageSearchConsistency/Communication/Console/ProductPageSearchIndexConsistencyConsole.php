<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Communication\Console;

use Generated\Shared\Transfer\SearchDocumentTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Spryker\Zed\Kernel\Communication\Console\Console;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\SearchDocumentDeleteException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;

/**
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\ProductPageSearchConsistencyFacadeInterface getFacade()
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\Communication\ProductPageSearchConsistencyCommunicationFactory getFactory()
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\ProductPageSearchConsistencyRepositoryInterface getRepository()
 */
class ProductPageSearchIndexConsistencyConsole extends Console
{
    /**
     * @var string
     */
    public const COMMAND_NAME = 'product-page-search:index-consistency';

    /**
     * @var string
     */
    public const OPTION_STORE = 'store';

    /**
     * @var string
     */
    public const OPTION_TYPE = 'type';

    /**
     * @var string
     */
    public const OPTION_CHECK = 'check';

    /**
     * @var string
     */
    public const OPTION_BATCH_SIZE = 'batch-size';

    /**
     * @var string
     */
    public const OPTION_COUNT_ONLY = 'count-only';

    /**
     * @var string
     */
    public const OPTION_DELETE = 'delete';

    /**
     * @var string
     */
    public const OPTION_FORCE = 'force';

    /**
     * @var string
     */
    public const CHECK_ORPHANED = 'orphaned';

    /**
     * @var string
     */
    public const CHECK_MISSING = 'missing';

    /**
     * @uses \Spryker\Zed\Synchronization\Communication\Console\ExportSynchronizedDataConsole::COMMAND_NAME
     *
     * @var string
     */
    protected const COMMAND_NAME_SYNC_DATA = 'sync:data';

    /**
     * @var string
     */
    protected const DESCRIPTION = 'Compares the product page search index with the page search tables. Finds orphaned documents (in the search index, not in the database) and missing documents (in the database, not in the search index). Only lists them; orphaned documents are deleted with --delete (non-interactive runs also need --force). Entries whose sync message is still waiting in the queue are reported as missing, so process the sync queues first. Each orphaned document is checked against the database again right before it is deleted; a document published within the short window between this check and the delete is removed as well and comes back with its next publish.';

    /**
     * @var string
     */
    protected const SEARCH_RESULT_DATA_KEY = 'search-result-data';

    /**
     * @var string
     */
    protected const SEARCH_RESULT_DATA_SKU_KEY = 'sku';

    /**
     * @var string
     */
    protected const SEARCH_RESULT_DATA_NAME_KEY = 'name';

    /**
     * @var string
     */
    protected const SEARCH_RESULT_DATA_ABSTRACT_SKU_KEY = 'abstract_sku';

    /**
     * @var string
     */
    protected const SEARCH_RESULT_DATA_ABSTRACT_NAME_KEY = 'abstract_name';

    /**
     * @return void
     */
    protected function configure(): void
    {
        $this->setName(static::COMMAND_NAME)
            ->setDescription(static::DESCRIPTION)
            ->addOption(
                static::OPTION_STORE,
                's',
                InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                'Store to check, can be repeated. Default: all stores.',
            )
            ->addOption(
                static::OPTION_TYPE,
                't',
                InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                'Document type to check (product_concrete, product_abstract), can be repeated. Default: both.',
            )
            ->addOption(
                static::OPTION_CHECK,
                'c',
                InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                sprintf(
                    'Check to run, can be repeated: "%s" (in the search index, not in the database) or "%s" (in the database, not in the search index). Default: both.',
                    static::CHECK_ORPHANED,
                    static::CHECK_MISSING,
                ),
            )
            ->addOption(
                static::OPTION_BATCH_SIZE,
                'b',
                InputOption::VALUE_REQUIRED,
                'Documents or entries read per request. Only changes the number and size of the requests, not the result. Default and maximum come from the module config.',
            )
            ->addOption(
                static::OPTION_COUNT_ONLY,
                null,
                InputOption::VALUE_NONE,
                'Only compare the total number of search documents with the total number of page search entries.',
            )
            ->addOption(
                static::OPTION_DELETE,
                null,
                InputOption::VALUE_NONE,
                sprintf('Delete the orphaned documents from the search index. Requires the "%s" check. Missing documents are never changed.', static::CHECK_ORPHANED),
            )
            ->addOption(
                static::OPTION_FORCE,
                'f',
                InputOption::VALUE_NONE,
                'Delete without confirmation prompt. Required to delete in a non-interactive run.',
            );
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return int
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $optionErrorMessage = $this->findOptionErrorMessage($input);
        if ($optionErrorMessage !== null) {
            $output->writeln(sprintf('<error>%s</error>', $optionErrorMessage));

            return static::CODE_ERROR;
        }

        $isDeleteMode = (bool)$input->getOption(static::OPTION_DELETE);
        if ($isDeleteMode && !$this->isDeletionConfirmed($input, $output)) {
            $output->writeln('<comment>Deletion not confirmed, nothing was changed.</comment>');

            return static::CODE_ERROR;
        }

        $failedDocumentCount = $this->runChecksForAllStores($input, $output, $isDeleteMode);
        if ($failedDocumentCount > 0) {
            $output->writeln(sprintf('<error>%d orphaned documents could not be deleted, see the errors above.</error>', $failedDocumentCount));

            return static::CODE_ERROR;
        }

        return static::CODE_SUCCESS;
    }

    /**
     * Returns the number of orphaned documents whose deletion failed.
     *
     * @param \Symfony\Component\Console\Input\InputInterface $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     * @param bool $isDeleteMode
     *
     * @return int
     */
    protected function runChecksForAllStores(InputInterface $input, OutputInterface $output, bool $isDeleteMode): int
    {
        $failedDocumentCount = 0;
        foreach ($this->getStoreNames($input) as $storeName) {
            $failedDocumentCount += $this->runChecksForStore($input, $output, $storeName, $isDeleteMode);
        }

        return $failedDocumentCount;
    }

    /**
     * Returns the number of orphaned documents whose deletion failed.
     *
     * @param \Symfony\Component\Console\Input\InputInterface $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     * @param string $storeName
     * @param bool $isDeleteMode
     *
     * @return int
     */
    protected function runChecksForStore(InputInterface $input, OutputInterface $output, string $storeName, bool $isDeleteMode): int
    {
        $checks = $this->getChecks($input);
        $batchSize = $this->getBatchSize($input);
        $isCountOnly = (bool)$input->getOption(static::OPTION_COUNT_ONLY);

        $failedDocumentCount = 0;
        foreach ($this->getDocumentTypes($input) as $documentType) {
            $pageSearchEntryCount = $this->getFacade()->countPageSearchEntries($storeName, $documentType);
            $this->writeCounts($output, $storeName, $documentType, $pageSearchEntryCount);
            if ($isCountOnly) {
                continue;
            }

            $failedDocumentCount += $this->runChecks(
                $output,
                $checks,
                $storeName,
                $documentType,
                $pageSearchEntryCount,
                $batchSize,
                $isDeleteMode,
            );
        }

        return $failedDocumentCount;
    }

    /**
     * Returns the number of orphaned documents whose deletion failed.
     *
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     * @param list<string> $checks
     * @param string $storeName
     * @param string $documentType
     * @param int $pageSearchEntryCount
     * @param int $batchSize
     * @param bool $isDeleteMode
     *
     * @return int
     */
    protected function runChecks(
        OutputInterface $output,
        array $checks,
        string $storeName,
        string $documentType,
        int $pageSearchEntryCount,
        int $batchSize,
        bool $isDeleteMode,
    ): int {
        $failedDocumentCount = 0;
        if (in_array(static::CHECK_ORPHANED, $checks, true)) {
            $failedDocumentCount = $this->processOrphanedDocuments($output, $storeName, $documentType, $batchSize, $isDeleteMode);
        }

        if (in_array(static::CHECK_MISSING, $checks, true)) {
            $this->processMissingDocuments($output, $storeName, $documentType, $pageSearchEntryCount, $batchSize);
        }

        return $failedDocumentCount;
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     *
     * @return list<string>
     */
    protected function getDocumentTypes(InputInterface $input): array
    {
        $documentTypes = $input->getOption(static::OPTION_TYPE);
        if ($documentTypes !== []) {
            return array_values($documentTypes);
        }

        return $this->getFactory()->getConfig()->getDocumentTypes();
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     *
     * @return list<string>
     */
    protected function getChecks(InputInterface $input): array
    {
        $checks = $input->getOption(static::OPTION_CHECK);
        if ($checks !== []) {
            return array_values($checks);
        }

        return [static::CHECK_ORPHANED, static::CHECK_MISSING];
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     *
     * @return list<string>
     */
    protected function getStoreNames(InputInterface $input): array
    {
        $storeNames = $input->getOption(static::OPTION_STORE);
        if ($storeNames !== []) {
            return array_values($storeNames);
        }

        return $this->getAllStoreNames();
    }

    /**
     * @return list<string>
     */
    protected function getAllStoreNames(): array
    {
        return array_values(array_map(
            static fn (StoreTransfer $storeTransfer): string => $storeTransfer->getNameOrFail(),
            $this->getFactory()->getStoreFacade()->getAllStores(),
        ));
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     *
     * @return int
     */
    protected function getBatchSize(InputInterface $input): int
    {
        $batchSize = $input->getOption(static::OPTION_BATCH_SIZE);
        if ($batchSize === null) {
            return $this->getFactory()->getConfig()->getDefaultBatchSize();
        }

        return (int)$batchSize;
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     *
     * @return string|null
     */
    protected function findOptionErrorMessage(InputInterface $input): ?string
    {
        return $this->findDocumentTypeErrorMessage($input)
            ?? $this->findCheckErrorMessage($input)
            ?? $this->findStoreErrorMessage($input)
            ?? $this->findBatchSizeErrorMessage($input)
            ?? $this->findDeleteErrorMessage($input);
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     *
     * @return string|null
     */
    protected function findDocumentTypeErrorMessage(InputInterface $input): ?string
    {
        $unsupportedDocumentTypes = array_diff(
            $this->getDocumentTypes($input),
            $this->getFactory()->getConfig()->getDocumentTypes(),
        );
        if ($unsupportedDocumentTypes === []) {
            return null;
        }

        return sprintf('Unsupported document type(s): %s', implode(', ', $unsupportedDocumentTypes));
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     *
     * @return string|null
     */
    protected function findCheckErrorMessage(InputInterface $input): ?string
    {
        $unsupportedChecks = array_diff($this->getChecks($input), [static::CHECK_ORPHANED, static::CHECK_MISSING]);
        if ($unsupportedChecks === []) {
            return null;
        }

        return sprintf('Unsupported check(s): %s', implode(', ', $unsupportedChecks));
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     *
     * @return string|null
     */
    protected function findStoreErrorMessage(InputInterface $input): ?string
    {
        $storeNames = $input->getOption(static::OPTION_STORE);
        if ($storeNames === []) {
            return null;
        }

        $allStoreNames = $this->getAllStoreNames();
        $unknownStoreNames = array_diff($storeNames, $allStoreNames);
        if ($unknownStoreNames === []) {
            return null;
        }

        return sprintf('Unknown store(s): %s. Available stores: %s', implode(', ', $unknownStoreNames), implode(', ', $allStoreNames));
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     *
     * @return string|null
     */
    protected function findBatchSizeErrorMessage(InputInterface $input): ?string
    {
        $batchSize = $input->getOption(static::OPTION_BATCH_SIZE);
        $maxBatchSize = $this->getFactory()->getConfig()->getMaxBatchSize();
        if ($batchSize === null || $this->isIntegerInRange($batchSize, 1, $maxBatchSize)) {
            return null;
        }

        return sprintf('The batch size must be an integer between 1 and %d.', $maxBatchSize);
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     *
     * @return string|null
     */
    protected function findDeleteErrorMessage(InputInterface $input): ?string
    {
        if (!$input->getOption(static::OPTION_DELETE)) {
            return null;
        }

        if ($input->getOption(static::OPTION_COUNT_ONLY)) {
            return sprintf('--%s cannot be combined with --%s.', static::OPTION_DELETE, static::OPTION_COUNT_ONLY);
        }

        if (!in_array(static::CHECK_ORPHANED, $this->getChecks($input), true)) {
            return sprintf('--%s requires the "%s" check.', static::OPTION_DELETE, static::CHECK_ORPHANED);
        }

        return null;
    }

    /**
     * @param mixed $value
     * @param int $minimum
     * @param int $maximum
     *
     * @return bool
     */
    protected function isIntegerInRange(mixed $value, int $minimum, int $maximum): bool
    {
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum, 'max_range' => $maximum]]) !== false;
    }

    /**
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     * @param string $storeName
     * @param string $documentType
     * @param int $pageSearchEntryCount
     *
     * @return void
     */
    protected function writeCounts(OutputInterface $output, string $storeName, string $documentType, int $pageSearchEntryCount): void
    {
        $searchDocumentCount = $this->getFacade()->countSearchDocuments($storeName, $documentType);

        $output->writeln(sprintf(
            '<info>[%s / %s]</info> total search documents: %d, total page search entries: %d, difference: %d (orphaned minus missing documents, always the whole index)',
            $storeName,
            $documentType,
            $searchDocumentCount,
            $pageSearchEntryCount,
            $searchDocumentCount - $pageSearchEntryCount,
        ));
    }

    /**
     * Returns the number of orphaned documents whose deletion failed.
     *
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     * @param string $storeName
     * @param string $documentType
     * @param int $batchSize
     * @param bool $isDeleteMode
     *
     * @return int
     */
    protected function processOrphanedDocuments(
        OutputInterface $output,
        string $storeName,
        string $documentType,
        int $batchSize,
        bool $isDeleteMode,
    ): int {
        $orphanedDocumentCount = 0;
        $deletedDocumentCount = 0;
        $failedDocumentCount = 0;
        $orphanedDocumentBatches = $this->getFacade()
            ->getOrphanedSearchDocumentBatches($storeName, $documentType, $batchSize);

        foreach ($orphanedDocumentBatches as $searchDocumentTransfers) {
            $orphanedDocumentCount += count($searchDocumentTransfers);
            $this->writeOrphanedDocuments($output, $searchDocumentTransfers);
            if (!$isDeleteMode) {
                continue;
            }

            try {
                $deletedDocumentCount += $this->deleteOrphanedDocuments($storeName, $documentType, $searchDocumentTransfers);
            } catch (SearchDocumentDeleteException $searchDocumentDeleteException) {
                $deletedDocumentCount += $searchDocumentDeleteException->getDeletedDocumentCount();
                $failedDocumentCount += $searchDocumentDeleteException->getFailedDocumentCount();
                $output->writeln(sprintf('<error>%s</error>', $searchDocumentDeleteException->getMessage()));
            }
        }

        $output->writeln(sprintf(
            '<info>[%s / %s]</info> orphaned documents (in search index, not in database): %d in %d read search documents, deleted: %d, failed: %d%s',
            $storeName,
            $documentType,
            $orphanedDocumentCount,
            $orphanedDocumentBatches->getReturn(),
            $deletedDocumentCount,
            $failedDocumentCount,
            $isDeleteMode ? '' : ' (use --delete to delete them)',
        ));

        return $failedDocumentCount;
    }

    /**
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     * @param string $storeName
     * @param string $documentType
     * @param int $pageSearchEntryCount
     * @param int $batchSize
     *
     * @return void
     */
    protected function processMissingDocuments(
        OutputInterface $output,
        string $storeName,
        string $documentType,
        int $pageSearchEntryCount,
        int $batchSize,
    ): void {
        $missingEntryCount = 0;
        $entityIds = [];
        $missingDocumentBatches = $this->getFacade()
            ->getMissingSearchDocumentBatches($storeName, $documentType, $batchSize);

        foreach ($missingDocumentBatches as $synchronizationDataTransfers) {
            $missingEntryCount += count($synchronizationDataTransfers);
            foreach ($synchronizationDataTransfers as $synchronizationDataTransfer) {
                $output->writeln(sprintf('%s | entity ID %s', $synchronizationDataTransfer->getKeyOrFail(), $synchronizationDataTransfer->getReferenceOrFail()));
                $entityIds[] = $synchronizationDataTransfer->getReferenceOrFail();
            }
        }

        $entityIds = array_values(array_unique($entityIds));

        $output->writeln(sprintf(
            '<info>[%s / %s]</info> missing documents (in database, not in search index): %d entries of %d entities in %d read page search entries',
            $storeName,
            $documentType,
            $missingEntryCount,
            count($entityIds),
            $missingDocumentBatches->getReturn(),
        ));

        if ($entityIds === []) {
            return;
        }

        $this->writeSyncCommands($output, $documentType, $entityIds, $missingEntryCount, $pageSearchEntryCount);
    }

    /**
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     * @param string $documentType
     * @param list<string> $entityIds
     * @param int $missingEntryCount
     * @param int $pageSearchEntryCount
     *
     * @return void
     */
    protected function writeSyncCommands(
        OutputInterface $output,
        string $documentType,
        array $entityIds,
        int $missingEntryCount,
        int $pageSearchEntryCount,
    ): void {
        $config = $this->getFactory()->getConfig();
        $fullSyncMissingRatio = $config->getFullSyncMissingRatio();

        if ($missingEntryCount > $pageSearchEntryCount * $fullSyncMissingRatio) {
            $output->writeln(sprintf(
                '<comment>More than %d%% of all page search entries have no search document. Re-sync all documents of the type with:</comment>',
                (int)round($fullSyncMissingRatio * 100),
            ));
            $output->writeln(sprintf('vendor/bin/console %s %s', static::COMMAND_NAME_SYNC_DATA, $documentType));

            return;
        }

        $output->writeln('<comment>Re-sync the missing documents with:</comment>');
        foreach (array_chunk($entityIds, max(1, $config->getMaxIdsPerSyncCommand())) as $entityIdChunk) {
            $output->writeln(sprintf(
                'vendor/bin/console %s %s %s',
                static::COMMAND_NAME_SYNC_DATA,
                $documentType,
                implode(',', $entityIdChunk),
            ));
        }
    }

    /**
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     * @param list<\Generated\Shared\Transfer\SearchDocumentTransfer> $searchDocumentTransfers
     *
     * @return void
     */
    protected function writeOrphanedDocuments(OutputInterface $output, array $searchDocumentTransfers): void
    {
        foreach ($searchDocumentTransfers as $searchDocumentTransfer) {
            $searchResultData = $searchDocumentTransfer->getData()[static::SEARCH_RESULT_DATA_KEY] ?? [];

            $output->writeln(sprintf(
                '%s | %s | %s',
                $searchDocumentTransfer->getIdOrFail(),
                $searchResultData[static::SEARCH_RESULT_DATA_SKU_KEY] ?? $searchResultData[static::SEARCH_RESULT_DATA_ABSTRACT_SKU_KEY] ?? '-',
                $searchResultData[static::SEARCH_RESULT_DATA_NAME_KEY] ?? $searchResultData[static::SEARCH_RESULT_DATA_ABSTRACT_NAME_KEY] ?? '-',
            ));
        }
    }

    /**
     * @param string $storeName
     * @param string $documentType
     * @param list<\Generated\Shared\Transfer\SearchDocumentTransfer> $searchDocumentTransfers
     *
     * @return int
     */
    protected function deleteOrphanedDocuments(string $storeName, string $documentType, array $searchDocumentTransfers): int
    {
        $documentIds = array_map(
            static fn (SearchDocumentTransfer $searchDocumentTransfer): string => $searchDocumentTransfer->getIdOrFail(),
            $searchDocumentTransfers,
        );

        try {
            return $this->getFacade()->deleteOrphanedSearchDocuments($storeName, $documentType, $documentIds);
        } finally {
            usleep($this->getFactory()->getConfig()->getOrphanedSearchDocumentDeletePauseInMicroseconds());
        }
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return bool
     */
    protected function isDeletionConfirmed(InputInterface $input, OutputInterface $output): bool
    {
        if ($input->getOption(static::OPTION_FORCE)) {
            return true;
        }

        if (!$input->isInteractive()) {
            $output->writeln(sprintf('<error>Deleting in a non-interactive run requires --%s.</error>', static::OPTION_FORCE));

            return false;
        }

        /** @var \Symfony\Component\Console\Helper\QuestionHelper $questionHelper */
        $questionHelper = $this->getHelper('question');
        $question = new ConfirmationQuestion(
            '<question>Orphaned documents will be deleted from the search index. This cannot be undone. Continue? (yes/no)</question> ',
            false,
        );

        return (bool)$questionHelper->ask($input, $output, $question);
    }
}
