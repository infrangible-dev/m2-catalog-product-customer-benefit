<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Observer;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductCustomerBenefit\Model\Calculation\CustomerBenefitFactory;
use Infrangible\CatalogProductCustomerBenefit\Model\ResourceModel\CustomerBenefit\CollectionFactory;
use Infrangible\CatalogProductPriceCalculation\Model\Calculations;
use Infrangible\Core\Helper\Stores;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Adds the active benefits of the website to the price calculations.
 */
class CatalogProductPriceCalculation implements ObserverInterface
{
    /**
     * @param CollectionFactory $collectionFactory
     * @param CustomerBenefitFactory $calculationFactory
     * @param Stores $storeHelper
     * @param Variables $variables
     */
    public function __construct(
        protected CollectionFactory $collectionFactory,
        protected CustomerBenefitFactory $calculationFactory,
        protected Stores $storeHelper,
        protected Variables $variables
    ) {
    }

    /**
     * Adds the benefits to the calculations of the event.
     *
     * @param Observer $observer
     *
     * @return void
     * @throws LocalizedException
     */
    public function execute(Observer $observer): void
    {
        $calculations = $observer->getData('calculations');

        if (! $calculations instanceof Calculations) {
            return;
        }

        $collection = $this->collectionFactory->create();
        $collection->addActiveFilter();
        $collection->addWebsiteFilter($this->variables->intValue($this->storeHelper->getWebsite()->getId()));
        $collection->addPriorityOrder();

        foreach ($collection as $benefit) {
            $calculations->addCalculation($this->calculationFactory->create(['benefit' => $benefit]));
        }
    }
}
