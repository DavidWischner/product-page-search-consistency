<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency;

use Orm\Zed\ProductPageSearch\Persistence\SpyProductAbstractPageSearchQuery;
use Orm\Zed\ProductPageSearch\Persistence\SpyProductConcretePageSearchQuery;
use Spryker\Zed\Kernel\AbstractBundleDependencyProvider;
use Spryker\Zed\Kernel\Container;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Dependency\Facade\ProductPageSearchConsistencyToStoreFacadeBridge;

/**
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\ProductPageSearchConsistencyConfig getConfig()
 */
class ProductPageSearchConsistencyDependencyProvider extends AbstractBundleDependencyProvider
{
    /**
     * @var string
     */
    public const FACADE_STORE = 'FACADE_STORE';

    /**
     * @var string
     */
    public const PROPEL_QUERY_PRODUCT_CONCRETE_PAGE_SEARCH = 'PROPEL_QUERY_PRODUCT_CONCRETE_PAGE_SEARCH';

    /**
     * @var string
     */
    public const PROPEL_QUERY_PRODUCT_ABSTRACT_PAGE_SEARCH = 'PROPEL_QUERY_PRODUCT_ABSTRACT_PAGE_SEARCH';

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    public function provideCommunicationLayerDependencies(Container $container): Container
    {
        $container = parent::provideCommunicationLayerDependencies($container);
        $this->addStoreFacade($container);

        return $container;
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    public function providePersistenceLayerDependencies(Container $container): Container
    {
        $container = parent::providePersistenceLayerDependencies($container);
        $this->addProductConcretePageSearchPropelQuery($container);
        $this->addProductAbstractPageSearchPropelQuery($container);

        return $container;
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return void
     */
    protected function addStoreFacade(Container $container): void
    {
        $container->set(
            static::FACADE_STORE,
            static fn (Container $container): ProductPageSearchConsistencyToStoreFacadeBridge => new ProductPageSearchConsistencyToStoreFacadeBridge(
                $container->getLocator()->store()->facade(),
            ),
        );
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return void
     */
    protected function addProductConcretePageSearchPropelQuery(Container $container): void
    {
        $container->set(
            static::PROPEL_QUERY_PRODUCT_CONCRETE_PAGE_SEARCH,
            $container->factory(static fn (): SpyProductConcretePageSearchQuery => SpyProductConcretePageSearchQuery::create()),
        );
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return void
     */
    protected function addProductAbstractPageSearchPropelQuery(Container $container): void
    {
        $container->set(
            static::PROPEL_QUERY_PRODUCT_ABSTRACT_PAGE_SEARCH,
            $container->factory(static fn (): SpyProductAbstractPageSearchQuery => SpyProductAbstractPageSearchQuery::create()),
        );
    }
}
