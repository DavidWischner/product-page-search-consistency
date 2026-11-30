<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch;

use Elastica\Bulk\ResponseSet;
use Elastica\Client;
use Elastica\Exception\Bulk\ResponseException as BulkResponseException;
use Elastica\Exception\ExceptionInterface as ElasticaExceptionInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\SearchDocumentDeleteException;

class SearchDocumentDeleter implements SearchDocumentDeleterInterface
{
    /**
     * @var string
     */
    protected const RESPONSE_KEY_RESULT = 'result';

    /**
     * @var string
     */
    protected const RESULT_DELETED = 'deleted';

    /**
     * @param \Elastica\Client $elasticsearchClient
     */
    public function __construct(protected readonly Client $elasticsearchClient)
    {
    }

    /**
     * @param string $indexName
     * @param list<string> $documentIds
     *
     * @throws \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Exception\SearchDocumentDeleteException
     *
     * @return int
     */
    public function deleteDocumentsByIds(string $indexName, array $documentIds): int
    {
        if ($documentIds === []) {
            return 0;
        }

        try {
            $responseSet = $this->elasticsearchClient->deleteIds($documentIds, $indexName);
        } catch (BulkResponseException $exception) {
            $failures = $exception->getFailures();

            throw new SearchDocumentDeleteException(
                sprintf(
                    '%d of %d documents could not be deleted from index "%s". First failure: %s',
                    count($failures),
                    count($documentIds),
                    $indexName,
                    $failures[0] ?? $exception->getMessage(),
                ),
                $this->countDeletedDocuments($exception->getResponseSet()),
                count($failures),
                $exception,
            );
        } catch (ElasticaExceptionInterface $exception) {
            throw new SearchDocumentDeleteException(
                sprintf(
                    'The delete request for %d documents in index "%s" failed, the outcome is unknown: %s',
                    count($documentIds),
                    $indexName,
                    $exception->getMessage(),
                ),
                0,
                count($documentIds),
                $exception,
            );
        }

        return $this->countDeletedDocuments($responseSet);
    }

    /**
     * @param \Elastica\Bulk\ResponseSet $responseSet
     *
     * @return int
     */
    protected function countDeletedDocuments(ResponseSet $responseSet): int
    {
        $deletedDocumentCount = 0;
        foreach ($responseSet as $response) {
            if (($response->getData()[static::RESPONSE_KEY_RESULT] ?? null) === static::RESULT_DELETED) {
                $deletedDocumentCount++;
            }
        }

        return $deletedDocumentCount;
    }
}
