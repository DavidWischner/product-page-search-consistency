<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business;

use Generator;

interface ProductPageSearchConsistencyFacadeInterface
{
    /**
     * Specification:
     * - Counts the documents of the given type (for example `product_concrete`) in the page search index of the given store.
     *
     * @api
     *
     * @param string $storeName
     * @param string $documentType
     *
     * @return int
     */
    public function countSearchDocuments(string $storeName, string $documentType): int;

    /**
     * Specification:
     * - Counts the `spy_product_concrete_page_search` or `spy_product_abstract_page_search` entries of the given store,
     *   depending on the document type (`product_concrete` or `product_abstract`).
     * - Throws an exception for any other document type.
     *
     * @api
     *
     * @param string $storeName
     * @param string $documentType
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\UnsupportedSearchDocumentTypeException
     *
     * @return int
     */
    public function countPageSearchEntries(string $storeName, string $documentType): int;

    /**
     * Specification:
     * - Reads the documents of the given type from the page search index of the given store in batches of the given size.
     * - Keeps only orphaned documents: documents whose ID has no matching `key` in the page search table of the document type.
     * - Yields one list per batch that contains orphaned documents, with `id` and the configured source fields as `data`.
     * - Returns the number of read documents as the generator return value.
     * - Throws an exception for a document type other than `product_concrete` or `product_abstract`.
     *
     * @api
     *
     * @param string $storeName
     * @param string $documentType
     * @param int $batchSize
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\UnsupportedSearchDocumentTypeException
     *
     * @return \Generator<int, list<\Generated\Shared\Transfer\SearchDocumentTransfer>, mixed, int>
     */
    public function getOrphanedSearchDocumentBatches(
        string $storeName,
        string $documentType,
        int $batchSize,
    ): Generator;

    /**
     * Specification:
     * - Checks the page search table of the document type again for the given document IDs.
     * - Deletes only the IDs that still have no page search entry from the page search index of the given store.
     * - Returns the number of deleted documents.
     * - Throws an exception for a document type other than `product_concrete` or `product_abstract`.
     * - Throws an exception when the delete request fails or single documents cannot be deleted; the exception
     *   carries the number of deleted and failed documents.
     *
     * @api
     *
     * @param string $storeName
     * @param string $documentType
     * @param list<string> $documentIds
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\UnsupportedSearchDocumentTypeException
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\SearchDocumentDeleteException
     *
     * @return int
     */
    public function deleteOrphanedSearchDocuments(string $storeName, string $documentType, array $documentIds): int;

    /**
     * Specification:
     * - Reads the page search entries of the given type and store in batches of the given size, ordered by key.
     * - Keeps only entries whose key has no document in the page search index of the store (missing documents).
     * - Yields one list per batch that contains missing documents; each transfer has `key`, `store` and the ID of the
     *   product (concrete) or product abstract as `reference`.
     * - Returns the number of read entries as the generator return value.
     * - Throws an exception for a document type other than `product_concrete` or `product_abstract`.
     *
     * @api
     *
     * @param string $storeName
     * @param string $documentType
     * @param int $batchSize
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\UnsupportedSearchDocumentTypeException
     *
     * @return \Generator<int, list<\Generated\Shared\Transfer\SynchronizationDataTransfer>, mixed, int>
     */
    public function getMissingSearchDocumentBatches(
        string $storeName,
        string $documentType,
        int $batchSize,
    ): Generator;
}
