<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Observer;

use Exception;
use FeWeDev\Base\Arrays;
use FeWeDev\Base\Variables;
use Infrangible\CatalogProductCustomerPrice\Model\ProductCustomerPriceFactory;
use Infrangible\CatalogProductCustomerPrice\Model\ResourceModel\ProductCustomerPriceFactory as ResourceFactory;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Api\OrderItemRepositoryInterface;
use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Item;

/**
 * Grants the benefits of the invoiced products as customer prices when the invoice is paid.
 */
class SalesOrderInvoiceSaveAfter implements ObserverInterface
{
    /**
     * @param Variables $variables
     * @param Arrays $arrays
     * @param ProductCustomerPriceFactory $customerPriceFactory
     * @param ResourceFactory $customerPriceResourceFactory
     * @param OrderItemRepositoryInterface $itemRepository
     */
    public function __construct(
        protected Variables $variables,
        protected Arrays $arrays,
        protected ProductCustomerPriceFactory $customerPriceFactory,
        protected ResourceFactory $customerPriceResourceFactory,
        protected OrderItemRepositoryInterface $itemRepository
    ) {
    }

    /**
     * Grants each benefit once, with the first paid invoice that contains the product.
     *
     * @param Observer $observer
     *
     * @return void
     * @throws Exception
     */
    public function execute(Observer $observer): void
    {
        $invoice = $observer->getData('invoice');

        if (! $invoice instanceof Invoice || $this->variables->intValue($invoice->getState()) !== Invoice::STATE_PAID) {
            return;
        }

        $customerId = $this->variables->intValue($invoice->getOrder()->getCustomerId() ?? 0);

        if (! $customerId) {
            return;
        }

        foreach ($invoice->getAllItems() as $invoiceItem) {
            $item = $invoiceItem->getOrderItem();

            if ($item instanceof Item && $invoiceItem->getQty() > 0) {
                $this->grantBenefits($item, $customerId);
            }
        }
    }

    /**
     * Creates the customer prices for the benefits of an order item, unless this was done before.
     *
     * @param Item $item
     * @param int $customerId
     *
     * @return void
     * @throws Exception
     */
    private function grantBenefits(Item $item, int $customerId): void
    {
        // Magento declares the options as always set
        /** @var array<string, mixed>|null $productOptions */
        $productOptions = $item->getProductOptions();
        $productOptions ??= [];
        $benefits = $productOptions[ 'customer_benefit_data' ] ?? null;

        if (! is_array($benefits) || ! $benefits || array_key_exists('customer_benefit_api_flag', $productOptions)) {
            return;
        }

        // orders placed with version 3 contain a single benefit
        if (array_key_exists('target_product_id', $benefits)) {
            $benefits = [$benefits];
        }

        $customerPriceIds = [];
        $apiFlags = [];

        foreach ($benefits as $benefit) {
            $customerPriceIds[] = $this->createCustomerPrice($benefit, $customerId);
            $apiFlags[] = $this->variables->stringValueOrDefault($this->arrays->getValue($benefit, 'api_flag'));
        }

        // also marks the benefits as granted
        $productOptions[ 'customer_benefit_api_flag' ] = implode(',', array_unique(array_filter($apiFlags))) ?: null;
        $productOptions[ 'customer_benefit_price_ids' ] = $customerPriceIds;

        $item->setProductOptions($productOptions);

        $this->itemRepository->save($item);
    }

    /**
     * Creates the customer price for a benefit and returns its ID.
     *
     * @param array $benefit
     * @param int $customerId
     *
     * @return int
     * @throws Exception
     * @phpstan-param array<string, mixed> $benefit
     */
    private function createCustomerPrice(array $benefit, int $customerId): int
    {
        $customerPrice = $this->customerPriceFactory->create();

        $customerPrice->setData('customer_id', $customerId);
        $customerPrice->setData('product_id', $this->arrays->getValue($benefit, 'target_product_id'));
        $customerPrice->setData('price', $this->arrays->getValue($benefit, 'price'));
        $customerPrice->setData('discount', $this->arrays->getValue($benefit, 'discount'));
        $customerPrice->setData('limit', $this->arrays->getValue($benefit, 'limit'));
        $customerPrice->setData('priority', $this->arrays->getValue($benefit, 'priority'));
        $customerPrice->setData('website_id', $this->arrays->getValue($benefit, 'website_id', 0));
        $customerPrice->setData('active', 1);

        $this->customerPriceResourceFactory->create()->save($customerPrice);

        return $this->variables->intValue($customerPrice->getId());
    }
}
