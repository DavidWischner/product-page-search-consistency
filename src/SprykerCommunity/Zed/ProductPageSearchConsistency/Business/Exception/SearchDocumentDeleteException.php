<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception;

use Exception;
use Throwable;

class SearchDocumentDeleteException extends Exception
{
    /**
     * @param string $message
     * @param int $deletedDocumentCount
     * @param int $failedDocumentCount
     * @param \Throwable|null $previous
     */
    public function __construct(
        string $message,
        protected readonly int $deletedDocumentCount,
        protected readonly int $failedDocumentCount,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * Number of documents that were deleted by the failed request before or besides the failure.
     *
     * @return int
     */
    public function getDeletedDocumentCount(): int
    {
        return $this->deletedDocumentCount;
    }

    /**
     * Number of documents whose deletion failed or whose outcome is unknown.
     *
     * @return int
     */
    public function getFailedDocumentCount(): int
    {
        return $this->failedDocumentCount;
    }
}
