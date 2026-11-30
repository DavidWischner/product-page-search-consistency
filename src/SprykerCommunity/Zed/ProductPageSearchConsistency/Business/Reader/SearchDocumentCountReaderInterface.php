<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Reader;

interface SearchDocumentCountReaderInterface
{
    /**
     * @param string $storeName
     * @param string $documentType
     *
     * @return int
     */
    public function countSearchDocuments(string $storeName, string $documentType): int;
}
