<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence;

use Orm\Zed\ProductPageSearch\Persistence\SpyProductAbstractPageSearchQuery;
use Orm\Zed\ProductPageSearch\Persistence\SpyProductConcretePageSearchQuery;
use Spryker\Zed\Kernel\Persistence\AbstractPersistenceFactory;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\Propel\Mapper\PageSearchEntryMapper;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\Propel\Mapper\PageSearchEntryMapperInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\ProductPageSearchConsistencyDependencyProvider;

/**
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\ProductPageSearchConsistencyConfig getConfig()
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\ProductPageSearchConsistencyRepositoryInterface getRepository()
 */
class ProductPageSearchConsistencyPersistenceFactory extends AbstractPersistenceFactory
{
    /**
     * @return \Orm\Zed\ProductPageSearch\Persistence\SpyProductConcretePageSearchQuery
     */
    public function getProductConcretePageSearchPropelQuery(): SpyProductConcretePageSearchQuery
    {
        return $this->getProvidedDependency(ProductPageSearchConsistencyDependencyProvider::PROPEL_QUERY_PRODUCT_CONCRETE_PAGE_SEARCH);
    }

    /**
     * @return \Orm\Zed\ProductPageSearch\Persistence\SpyProductAbstractPageSearchQuery
     */
    public function getProductAbstractPageSearchPropelQuery(): SpyProductAbstractPageSearchQuery
    {
        return $this->getProvidedDependency(ProductPageSearchConsistencyDependencyProvider::PROPEL_QUERY_PRODUCT_ABSTRACT_PAGE_SEARCH);
    }

    /**
     * @return \SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\Propel\Mapper\PageSearchEntryMapperInterface
     */
    public function createPageSearchEntryMapper(): PageSearchEntryMapperInterface
    {
        return new PageSearchEntryMapper();
    }
}
