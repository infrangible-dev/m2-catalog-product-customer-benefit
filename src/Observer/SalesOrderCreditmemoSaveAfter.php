<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Observer;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\CatalogProductCustomerPrice\Model\ProductCustomerPriceFactory;
use Infrangible\CatalogProductCustomerPrice\Model\ResourceModel\ProductCustomerPriceFactory as ResourceFactory;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Item;

/**
 * Takes the benefits of a product back when all of its ordered quantity is refunded.
 */
class SalesOrderCreditmemoSaveAfter implements ObserverInterface
{
    /**
     * @param Variables $variables
     * @param ProductCustomerPriceFactory $customerPriceFactory
     * @param ResourceFactory $customerPriceResourceFactory
     */
    public function __construct(
        protected Variables $variables,
        protected ProductCustomerPriceFactory $customerPriceFactory,
        protected ResourceFactory $customerPriceResourceFactory
    ) {
    }

    /**
     * Switches off the customer prices that the refunded products granted.
     *
     * @param Observer $observer
     *
     * @return void
     * @throws Exception
     */
    public function execute(Observer $observer): void
    {
        $creditmemo = $observer->getData('creditmemo');

        if (! $creditmemo instanceof Creditmemo ||
            $this->variables->intValue($creditmemo->getState()) !== Creditmemo::STATE_REFUNDED) {
            return;
        }

        foreach ($creditmemo->getAllItems() as $creditmemoItem) {
            $item = $creditmemoItem->getOrderItem();

            if ($item instanceof Item && $creditmemoItem->getQty() > 0 &&
                $item->getQtyRefunded() >= $item->getQtyOrdered() - $item->getQtyCanceled()) {
                $this->takeBenefitsBack($item);
            }
        }
    }

    /**
     * Switches off the customer prices of an order item; they stay visible in the admin.
     *
     * @param Item $item
     *
     * @return void
     * @throws Exception
     */
    private function takeBenefitsBack(Item $item): void
    {
        $customerPriceIds = $item->getProductOptions()[ 'customer_benefit_price_ids' ] ?? [];

        foreach (is_array($customerPriceIds) ? $customerPriceIds : [] as $customerPriceId) {
            $customerPrice = $this->customerPriceFactory->create();
            $customerPriceResource = $this->customerPriceResourceFactory->create();

            $customerPriceResource->load($customerPrice, $customerPriceId);

            if ($customerPrice->getId() && $customerPrice->getData('active')) {
                $customerPrice->setData('active', 0);

                $customerPriceResource->save($customerPrice);
            }
        }
    }
}
