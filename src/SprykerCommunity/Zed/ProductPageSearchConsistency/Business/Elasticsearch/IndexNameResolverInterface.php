<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch;

interface IndexNameResolverInterface
{
    /**
     * Builds the name of the page search index of the store the same way as
     * {@see \Spryker\Client\SearchElasticsearch\Index\IndexNameResolver\IndexNameResolver::resolve()}.
     *
     * @param string $storeName
     *
     * @return string
     */
    public function resolvePageSearchIndexName(string $storeName): string;
}
