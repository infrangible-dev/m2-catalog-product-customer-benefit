<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Helper;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductCustomerBenefit\Model\CustomerBenefit;
use Infrangible\CatalogProductCustomerBenefit\Model\CustomerPeriod;
use Infrangible\CatalogProductCustomerBenefit\Model\ResourceModel\CustomerBenefit\CollectionFactory;
use Infrangible\CatalogProductCustomerBenefit\Model\SelectedOptions;
use Infrangible\CatalogProductCustomerBenefit\Model\Visitor;
use Infrangible\CatalogProductCustomerPrice\Helper\Cache;
use Infrangible\Core\Helper\Customer as CustomerHelper;
use Infrangible\Core\Helper\Product as ProductHelper;
use Magento\Framework\App\Http\Context;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order\Item;

/**
 * Finds the benefits of products.
 */
class Data
{
    /** The available benefits with "Days After Created At" in the context of the page cache. */
    public const CONTEXT_BENEFIT_IDS = 'customer_benefit_ids';

    /**
     * @param CollectionFactory $collectionFactory
     * @param SelectedOptions $selectedOptions
     * @param CustomerPeriod $customerPeriod
     * @param Cache $cacheHelper
     * @param CustomerHelper $customerHelper
     * @param ProductHelper $productHelper
     * @param Visitor $visitor
     * @param Context $httpContext
     * @param Variables $variables
     */
    public function __construct(
        protected CollectionFactory $collectionFactory,
        protected SelectedOptions $selectedOptions,
        protected CustomerPeriod $customerPeriod,
        protected Cache $cacheHelper,
        protected CustomerHelper $customerHelper,
        protected ProductHelper $productHelper,
        protected Visitor $visitor,
        protected Context $httpContext,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the benefits of an ordered product as customer prices to create when the order is paid.
     *
     * For each target product, this is the matching benefit with the highest priority.
     *
     * @param Item $item
     * @param int $customerId
     * @param int $websiteId
     *
     * @return array
     * @phpstan-return list<array<string, mixed>>
     */
    public function getOrderItemBenefits(Item $item, int $customerId, int $websiteId): array
    {
        $customer = $this->customerHelper->loadCustomer($customerId);
        $selectedOptions = null;
        $prices = [];

        $benefits = $this->getSourceProductBenefits(
            $this->variables->intValue($item->getProductId() ?? 0),
            $websiteId,
            $this->variables->intValue($customer->getGroupId())
        );

        foreach ($benefits as $benefit) {
            $targetProductId = $benefit->getNumber('target_product_id');
            $selectedOptions ??= $this->selectedOptions->getOrderItemOptions($item);

            if (array_key_exists($targetProductId, $prices) ||
                ! $this->selectedOptions->isMatching($benefit, $selectedOptions) ||
                ! $this->customerPeriod->isAvailable($benefit, $customer)) {
                continue;
            }

            // the customer already paid the price of the target product with the option
            $isPaid = $this->selectedOptions->isBooked($benefit, $item->getProduct());

            $prices[ $targetProductId ] = [
                'customer_benefit_id' => $benefit->getId(),
                'target_product_id'   => $targetProductId,
                'price'               => $isPaid ? 0 : $benefit->getData('price'),
                'discount'            => $isPaid ? null : $benefit->getData('discount'),
                'limit'               => $benefit->getData('limit'),
                'priority'            => $benefit->getData('priority'),
                'website_id'          => $benefit->getData('website_id'),
                'api_flag'            => $benefit->getData('api_flag')
            ];
        }

        return array_values($prices);
    }

    /**
     * Returns the benefit that an option books for the current customer, or null if none is available.
     *
     * @param int $productId
     * @param int $optionId
     *
     * @return CustomerBenefit|null
     * @throws LocalizedException
     */
    public function getOptionBenefit(int $productId, int $optionId): ?CustomerBenefit
    {
        $benefits = $this->getSourceProductBenefits(
            $productId,
            $this->visitor->getWebsiteId(),
            $this->visitor->getCustomerGroupId()
        );

        foreach ($benefits as $benefit) {
            if ($benefit->getNumber('source_product_option_id') === $optionId &&
                $this->isAvailable($benefit)) {
                return $benefit;
            }
        }

        return null;
    }

    /**
     * Returns the price of the target product with a benefit.
     *
     * @param CustomerBenefit $benefit
     *
     * @return float
     * @throws LocalizedException
     */
    public function getTargetProductPrice(CustomerBenefit $benefit): float
    {
        $price = $benefit->getData('price');

        if (is_numeric($price)) {
            return (float)$price;
        }

        $targetProduct = $this->productHelper->loadProduct(
            $benefit->getNumber('target_product_id'),
            $this->visitor->getStoreId()
        );

        return round((float)$targetProduct->getFinalPrice() * (100 - $benefit->getNumber('discount')) / 100, 2);
    }

    /**
     * Returns the IDs of the benefits that the current customer only gets for some days.
     *
     * @return array
     * @phpstan-return list<int>
     */
    public function getAvailablePeriodBenefitIds(): array
    {
        $customer = $this->visitor->getCustomer();

        if ($customer === null) {
            return [];
        }

        $collection = $this->collectionFactory->create();
        $collection->addActiveFilter();
        $collection->addOptionPeriodFilter();

        $benefitIds = [];

        /** @var CustomerBenefit $benefit */
        foreach ($collection as $benefit) {
            if ($this->customerPeriod->isAvailable($benefit, $customer)) {
                $benefitIds[] = $this->variables->intValue($benefit->getId());
            }
        }

        return $benefitIds;
    }

    /**
     * Cleans the cached pages of the products whose benefits changed since the last call.
     *
     * @return void
     */
    public function cleanProductCache(): void
    {
        $columns = [
            'price',
            'discount',
            'priority',
            'website_id',
            'active',
            'customer_group_ids',
            'created_at_days_before',
            'source_product_option_id'
        ];

        $this->cacheHelper->cleanProductCache(
            'customer_benefit',
            'catalog_product_customer_benefit',
            'target_product_id',
            $columns
        );
        // the page of the source product shows the price of the option
        $this->cacheHelper->cleanProductCache(
            'customer_benefit_source',
            'catalog_product_customer_benefit',
            'source_product_id',
            array_merge($columns, ['target_product_id'])
        );
    }

    /**
     * Returns the active benefits of a source product, the ones with the highest priority first.
     *
     * @param int $productId
     * @param int $websiteId
     * @param int $customerGroupId
     *
     * @return CustomerBenefit[]
     */
    private function getSourceProductBenefits(int $productId, int $websiteId, int $customerGroupId): array
    {
        $collection = $this->collectionFactory->create();

        $collection->addSourceProductFilter($productId);
        $collection->addWebsiteFilter($websiteId);
        $collection->addCustomerGroupFilter($customerGroupId);
        $collection->addActiveFilter();
        $collection->addPriorityOrder();

        /** @var CustomerBenefit[] $benefits */
        $benefits = $collection->getItems();

        return $benefits;
    }

    /**
     * Checks whether the benefit is still available for the current customer.
     *
     * While Magento creates a page for the cache, the customer is only known from the context.
     *
     * @param CustomerBenefit $benefit
     *
     * @return bool
     */
    private function isAvailable(CustomerBenefit $benefit): bool
    {
        $benefitIds = $this->httpContext->getValue(self::CONTEXT_BENEFIT_IDS);

        return in_array(
            $this->variables->stringValueOrDefault($benefit->getId()),
            is_string($benefitIds) ? explode(',', $benefitIds) : [],
            true
        ) ||
            $this->customerPeriod->isAvailable($benefit, $this->visitor->getCustomer());
    }
}
