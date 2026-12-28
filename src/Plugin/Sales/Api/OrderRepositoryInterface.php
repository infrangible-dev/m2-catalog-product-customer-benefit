<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Plugin\Sales\Api;

use Magento\Framework\Api\AbstractSimpleObject;
use Magento\Sales\Api\Data\OrderExtensionFactory;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemExtensionFactory;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Model\Order\Item;

/**
 * Adds the API flags of the granted benefits to orders and their items.
 */
class OrderRepositoryInterface
{
    /**
     * @param OrderExtensionFactory $orderExtensionFactory
     * @param OrderItemExtensionFactory $orderItemExtensionFactory
     */
    public function __construct(
        protected OrderExtensionFactory $orderExtensionFactory,
        protected OrderItemExtensionFactory $orderItemExtensionFactory
    ) {
    }

    /**
     * Adds the API flags to the orders of a list.
     *
     * @param \Magento\Sales\Api\OrderRepositoryInterface $subject
     * @param OrderSearchResultInterface $result
     *
     * @return OrderSearchResultInterface
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterGetList(
        \Magento\Sales\Api\OrderRepositoryInterface $subject,
        OrderSearchResultInterface $result
    ): OrderSearchResultInterface {
        foreach ($result->getItems() as $order) {
            $this->addApiFlags($order);
        }

        return $result;
    }

    /**
     * Adds the API flags to an order.
     *
     * @param \Magento\Sales\Api\OrderRepositoryInterface $subject
     * @param OrderInterface $result
     *
     * @return OrderInterface
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterGet(
        \Magento\Sales\Api\OrderRepositoryInterface $subject,
        OrderInterface $result
    ): OrderInterface {
        $this->addApiFlags($result);

        return $result;
    }

    /**
     * Adds the API flags of the items to the items and to the order.
     *
     * @param OrderInterface $order
     *
     * @return void
     */
    private function addApiFlags(OrderInterface $order): void
    {
        $orderApiFlags = [];

        foreach ($order->getItems() as $item) {
            $apiFlags = $item instanceof Item ?
                $item->getProductOptions()[ 'customer_benefit_api_flag' ] ?? null : null;

            if (! is_string($apiFlags) || $apiFlags === '') {
                continue;
            }

            $extensionAttributes = $item->getExtensionAttributes() ?? $this->orderItemExtensionFactory->create();
            $extensionAttributes->setCustomerBenefitApiFlag($apiFlags);
            $item->setExtensionAttributes($extensionAttributes);

            $orderApiFlags[] = $apiFlags;
        }

        if (! $orderApiFlags) {
            return;
        }

        $orderApiFlags = array_unique(explode(',', implode(',', $orderApiFlags)));

        $extensionAttributes = $order->getExtensionAttributes() ?? $this->orderExtensionFactory->create();
        $extensionAttributes->setCustomerBenefitApiFlag(implode(',', $orderApiFlags));

        if ($extensionAttributes instanceof AbstractSimpleObject) {
            foreach ($orderApiFlags as $apiFlag) {
                $extensionAttributes->setData($apiFlag, true);
            }
        }

        $order->setExtensionAttributes($extensionAttributes);
    }
}
