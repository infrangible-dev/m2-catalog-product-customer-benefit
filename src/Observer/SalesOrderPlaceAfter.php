<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Observer;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductCustomerBenefit\Helper\Data;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item;

/**
 * Remembers the benefits of the ordered products until the order is paid.
 */
class SalesOrderPlaceAfter implements ObserverInterface
{
    /**
     * @param Data $helper
     * @param Variables $variables
     */
    public function __construct(protected Data $helper, protected Variables $variables)
    {
    }

    /**
     * Adds the benefits to the product options of the order items.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $order = $observer->getData('order');

        if (! $order instanceof Order || ! $order->getCustomerId()) {
            return;
        }

        $customerId = $this->variables->intValue($order->getCustomerId());
        $websiteId = $this->variables->intValue($order->getStore()->getWebsiteId());

        foreach ($order->getItems() as $item) {
            if (! $item instanceof Item) {
                continue;
            }

            $benefits = $this->helper->getOrderItemBenefits($item, $customerId, $websiteId);

            if ($benefits) {
                // Magento declares the options as always set
                /** @var array<string, mixed>|null $productOptions */
                $productOptions = $item->getProductOptions();
                $productOptions[ 'customer_benefit_data' ] = $benefits;

                $item->setProductOptions($productOptions);
            }
        }
    }
}
