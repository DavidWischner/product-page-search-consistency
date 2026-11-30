<?php
declare(strict_types = 1);

namespace SprykerCommunity\Zed\ProductPageSearchConsistency\Communication;

use Spryker\Zed\Kernel\Communication\AbstractCommunicationFactory;
use SprykerCommunity\Zed\ProductPageSearchConsistency\Dependency\Facade\ProductPageSearchConsistencyToStoreFacadeInterface;
use SprykerCommunity\Zed\ProductPageSearchConsistency\ProductPageSearchConsistencyDependencyProvider;

/**
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\ProductPageSearchConsistencyConfig getConfig()
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\Business\ProductPageSearchConsistencyFacadeInterface getFacade()
 * @method \SprykerCommunity\Zed\ProductPageSearchConsistency\Persistence\ProductPageSearchConsistencyRepositoryInterface getRepository()
 */
class ProductPageSearchConsistencyCommunicationFactory extends AbstractCommunicationFactory
{
    /**
     * @return \SprykerCommunity\Zed\ProductPageSearchConsistency\Dependency\Facade\ProductPageSearchConsistencyToStoreFacadeInterface
     */
    public function getStoreFacade(): ProductPageSearchConsistencyToStoreFacadeInterface
    {
        return $this->getProvidedDependency(ProductPageSearchConsistencyDependencyProvider::FACADE_STORE);
    }
}
