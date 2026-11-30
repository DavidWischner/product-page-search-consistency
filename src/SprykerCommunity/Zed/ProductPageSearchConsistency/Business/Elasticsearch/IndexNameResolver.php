<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Business\Elasticsearch;

use SprykerCommunity\Zed\ProductPageSearchConsistency\ProductPageSearchConsistencyConfig;

class IndexNameResolver implements IndexNameResolverInterface
{
    /**
     * @var string
     */
    protected const INDEX_NAME_SEPARATOR = '_';

    /**
     * @param \SprykerCommunity\Zed\ProductPageSearchConsistency\ProductPageSearchConsistencyConfig $config
     */
    public function __construct(protected readonly ProductPageSearchConsistencyConfig $config)
    {
    }

    /**
     * @param string $storeName
     *
     * @return string
     */
    public function resolvePageSearchIndexName(string $storeName): string
    {
        $indexNameParts = array_filter([
            $this->config->getSearchIndexPrefix(),
            $storeName,
            $this->config->getPageSearchSourceIdentifier(),
        ]);

        return mb_strtolower(implode(static::INDEX_NAME_SEPARATOR, $indexNameParts));
    }
}
