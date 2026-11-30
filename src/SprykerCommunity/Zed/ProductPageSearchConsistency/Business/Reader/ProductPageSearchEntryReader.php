<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader;

use Spryker\Shared\ProductPageSearch\ProductPageSearchConstants;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\UnsupportedSearchDocumentTypeException;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\ProductPageSearchConsistencyRepositoryInterface;

class ProductPageSearchEntryReader implements ProductPageSearchEntryReaderInterface
{
    /**
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\ProductPageSearchConsistencyRepositoryInterface $repository
     */
    public function __construct(protected readonly ProductPageSearchConsistencyRepositoryInterface $repository)
    {
    }

    /**
     * @param string $documentType
     * @param list<string> $keys
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\UnsupportedSearchDocumentTypeException
     *
     * @return list<string>
     */
    public function getExistingKeys(string $documentType, array $keys): array
    {
        return match ($documentType) {
            ProductPageSearchConstants::PRODUCT_CONCRETE_RESOURCE_NAME => $this->repository->getExistingProductConcretePageSearchKeys($keys),
            ProductPageSearchConstants::PRODUCT_ABSTRACT_RESOURCE_NAME => $this->repository->getExistingProductAbstractPageSearchKeys($keys),
            default => throw $this->createUnsupportedSearchDocumentTypeException($documentType),
        };
    }

    /**
     * @param string $documentType
     * @param string $storeName
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\UnsupportedSearchDocumentTypeException
     *
     * @return int
     */
    public function countEntriesByStore(string $documentType, string $storeName): int
    {
        return match ($documentType) {
            ProductPageSearchConstants::PRODUCT_CONCRETE_RESOURCE_NAME => $this->repository->countProductConcretePageSearchEntriesByStore($storeName),
            ProductPageSearchConstants::PRODUCT_ABSTRACT_RESOURCE_NAME => $this->repository->countProductAbstractPageSearchEntriesByStore($storeName),
            default => throw $this->createUnsupportedSearchDocumentTypeException($documentType),
        };
    }

    /**
     * @param string $documentType
     * @param string $storeName
     * @param string|null $afterKey
     * @param int $limit
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\UnsupportedSearchDocumentTypeException
     *
     * @return list<\Generated\Shared\Transfer\SynchronizationDataTransfer>
     */
    public function getEntriesAfterKey(string $documentType, string $storeName, ?string $afterKey, int $limit): array
    {
        return match ($documentType) {
            ProductPageSearchConstants::PRODUCT_CONCRETE_RESOURCE_NAME => $this->repository->getProductConcretePageSearchEntriesAfterKey($storeName, $afterKey, $limit),
            ProductPageSearchConstants::PRODUCT_ABSTRACT_RESOURCE_NAME => $this->repository->getProductAbstractPageSearchEntriesAfterKey($storeName, $afterKey, $limit),
            default => throw $this->createUnsupportedSearchDocumentTypeException($documentType),
        };
    }

    /**
     * @param string $documentType
     *
     * @return \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\UnsupportedSearchDocumentTypeException
     */
    protected function createUnsupportedSearchDocumentTypeException(string $documentType): UnsupportedSearchDocumentTypeException
    {
        return new UnsupportedSearchDocumentTypeException(sprintf('Search document type "%s" is not supported.', $documentType));
    }
}
