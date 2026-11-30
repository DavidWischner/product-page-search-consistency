<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch;

use Elastica\Client;
use Elastica\Query;
use Elastica\Query\Ids;
use Elastica\Query\Term;
use Elastica\Result;
use Elastica\Search;
use Generated\Shared\Transfer\SearchDocumentTransfer;
use Generator;

class SearchDocumentReader implements SearchDocumentReaderInterface
{
    /**
     * @var string
     */
    protected const FIELD_DOCUMENT_TYPE = 'type';

    /**
     * @var string
     */
    protected const SORT_INDEX_ORDER = '_doc';

    /**
     * @var string
     */
    protected const SCROLL_KEEP_ALIVE = '2m';

    /**
     * @param \Elastica\Client $elasticsearchClient
     */
    public function __construct(protected readonly Client $elasticsearchClient)
    {
    }

    /**
     * @param string $indexName
     * @param string $documentType
     *
     * @return int
     */
    public function countDocumentsByType(string $indexName, string $documentType): int
    {
        return $this->elasticsearchClient
            ->getIndex($indexName)
            ->count($this->createDocumentTypeQuery($documentType));
    }

    /**
     * @param string $indexName
     * @param list<string> $documentIds
     *
     * @return list<string>
     */
    public function getExistingDocumentIds(string $indexName, array $documentIds): array
    {
        if ($documentIds === []) {
            return [];
        }

        $query = (new Query(new Ids($documentIds)))
            ->setSize(count($documentIds))
            ->setSource(false);
        $resultSet = $this->elasticsearchClient->getIndex($indexName)->search($query);

        return array_values(array_map(
            static fn (Result $result): string => (string)$result->getId(),
            $resultSet->getResults(),
        ));
    }

    /**
     * Exact total hits are required: Elastica derives the number of scroll pages from the total hit count, which
     * Elasticsearch otherwise caps at 10000, so the scroll would stop early on larger indexes.
     *
     * @param string $indexName
     * @param string $documentType
     * @param int $batchSize
     * @param list<non-empty-string> $sourceFields
     *
     * @return \Generator<int, list<\Generated\Shared\Transfer\SearchDocumentTransfer>>
     */
    public function getDocumentBatchesByType(
        string $indexName,
        string $documentType,
        int $batchSize,
        array $sourceFields,
    ): Generator {
        $query = $this->createDocumentTypeQuery($documentType)
            ->setSize($batchSize)
            ->setSource($sourceFields)
            ->setSort([static::SORT_INDEX_ORDER])
            ->setTrackTotalHits();

        $search = (new Search($this->elasticsearchClient))
            ->addIndex($this->elasticsearchClient->getIndex($indexName))
            ->setQuery($query);
        $scroll = $search->scroll(static::SCROLL_KEEP_ALIVE);

        try {
            foreach ($scroll as $resultSet) {
                if ($resultSet->count() === 0) {
                    break;
                }

                yield array_values(array_map(
                    fn (Result $result): SearchDocumentTransfer => $this->mapResultToSearchDocumentTransfer($result),
                    $resultSet->getResults(),
                ));
            }
        } finally {
            $scroll->clear();
        }
    }

    /**
     * @param string $documentType
     *
     * @return \Elastica\Query
     */
    protected function createDocumentTypeQuery(string $documentType): Query
    {
        return new Query(new Term([static::FIELD_DOCUMENT_TYPE => $documentType]));
    }

    /**
     * @param \Elastica\Result $result
     *
     * @return \Generated\Shared\Transfer\SearchDocumentTransfer
     */
    protected function mapResultToSearchDocumentTransfer(Result $result): SearchDocumentTransfer
    {
        return (new SearchDocumentTransfer())
            ->setId((string)$result->getId())
            ->setData($result->getSource());
    }
}
