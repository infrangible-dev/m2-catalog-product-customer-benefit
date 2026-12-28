<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Model\Calculation;

use FeWeDev\Base\Json;
use FeWeDev\Base\Variables;
use Infrangible\CatalogProductCustomerBenefit\Model\CustomerBenefit as BenefitModel;
use Infrangible\CatalogProductCustomerBenefit\Model\CustomerPeriod;
use Infrangible\CatalogProductCustomerBenefit\Model\SelectedOptions;
use Infrangible\CatalogProductPriceCalculation\Helper\Data;
use Infrangible\CatalogProductPriceCalculation\Model\Calculation\Base;
use Infrangible\CatalogProductPriceCalculation\Model\Calculation\Prices\SimpleFactory;
use Infrangible\CatalogProductPriceCalculation\Model\Calculation\PricesInterface;
use Infrangible\CatalogProductPriceCalculation\Model\CalculationDataInterface;
use Infrangible\Core\Helper\Customer;
use Magento\Catalog\Model\Product;
use Magento\Checkout\Model\Session;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Pricing\Amount\AmountFactory;
use Magento\Quote\Model\Quote\Item;

/**
 * The price of the target product while the source product is in the cart of the customer.
 */
class CustomerBenefit extends Base implements CalculationDataInterface
{
    /**
     * @param SimpleFactory $pricesFactory
     * @param AmountFactory $amountFactory
     * @param Session $checkoutSession
     * @param Data $priceCalculationHelper
     * @param Customer $customerHelper
     * @param CustomerPeriod $customerPeriod
     * @param SelectedOptions $selectedOptions
     * @param Json $json
     * @param Variables $variables
     * @param BenefitModel $benefit
     */
    public function __construct(
        SimpleFactory $pricesFactory,
        AmountFactory $amountFactory,
        protected Session $checkoutSession,
        protected Data $priceCalculationHelper,
        protected Customer $customerHelper,
        protected CustomerPeriod $customerPeriod,
        protected SelectedOptions $selectedOptions,
        protected Json $json,
        protected Variables $variables,
        protected BenefitModel $benefit
    ) {
        parent::__construct($pricesFactory, $amountFactory);

        $this->setPriority($benefit->getNumber('priority'));
    }

    /**
     * Returns the code, which is the same for benefits with the same prices.
     *
     * @return string
     */
    public function getCode(): string
    {
        $code = parent::getCode();

        if ($code === '') {
            $values = [];

            foreach (['source_product_id', 'target_product_id', 'priority', 'website_id'] as $fieldName) {
                $values[ $fieldName ] = $this->benefit->getNumber($fieldName);
            }

            $values[ 'price' ] = $this->getPrice();
            $values[ 'discount' ] = $this->getDiscount();

            $code = 'cb_' . hash('sha256', $this->json->encode($values) ?? '');

            $this->setCode($code);
        }

        return $code;
    }

    /**
     * Returns the fixed price, or null for a discount.
     *
     * @return float|null
     */
    public function getPrice(): ?float
    {
        $price = $this->benefit->getData('price');

        return is_numeric($price) ? (float)$price : null;
    }

    /**
     * Returns the discount in percent, or null for a fixed price.
     *
     * @return int|null
     */
    public function getDiscount(): ?int
    {
        return $this->benefit->getNumber('discount') ?: null;
    }

    /**
     * Returns the value that the order item gets as product option.
     *
     * @return string
     */
    public function getQuoteItemOptionCode(): string
    {
        return $this->getCode();
    }

    /**
     * Checks if the product is the target product.
     *
     * @param Product $product
     *
     * @return bool
     */
    public function hasProductCalculation(Product $product): bool
    {
        return $this->variables->intValue($product->getId()) === $this->benefit->getNumber('target_product_id');
    }

    /**
     * Returns the calculated prices of the product.
     *
     * @param Product $product
     *
     * @return PricesInterface
     * @throws LocalizedException
     */
    public function getProductPrices(Product $product): PricesInterface
    {
        return $this->priceCalculationHelper->calculatePrices($product, $this);
    }

    /**
     * Benefits have no tier prices.
     *
     * @param Product $product
     *
     * @return PricesInterface[]
     */
    public function getProductTierPrices(Product $product): array
    {
        return [];
    }

    /**
     * Checks if the customer gets the benefit and has the source product in the cart.
     *
     * @return bool
     * @throws LocalizedException
     */
    public function isAvailableForProduct(): bool
    {
        $quote = $this->checkoutSession->getQuote();
        $customerId = $this->variables->intValue($quote->getData('customer_id') ?? 0);

        // checked first, because it does not need to load the customer
        if (! $customerId || ! $this->hasSourceProduct($quote->getAllItems())) {
            return false;
        }

        $customer = $this->customerHelper->loadCustomer($customerId);
        $customerGroupIds = $this->benefit->getCustomerGroupIds();

        if ($customerGroupIds &&
            ! in_array($this->variables->intValue($customer->getGroupId()), $customerGroupIds, true)) {
            return false;
        }

        return $this->customerPeriod->isAvailable($this->benefit, $customer);
    }

    /**
     * Benefits have no limit in the cart.
     *
     * @param float $qty
     *
     * @return bool
     */
    public function hasProductQty(float $qty): bool
    {
        return true;
    }

    /**
     * Checks if the customer gets the benefit and has the source product in the cart.
     *
     * @param Item $item
     * @param Item[] $calculatedItems
     *
     * @return bool
     * @throws LocalizedException
     */
    public function isAvailableForQuoteItem(Item $item, array $calculatedItems): bool
    {
        return $this->isAvailableForProduct();
    }

    /**
     * Benefits have no limit in the cart.
     *
     * @param Item $item
     * @param Item[] $calculatedItems
     *
     * @return bool
     */
    public function hasQuoteItemQty(Item $item, array $calculatedItems): bool
    {
        return true;
    }

    /**
     * Checks if one of the items is the source product with the option and the value of the benefit.
     *
     * @param Item[] $items
     *
     * @return bool
     */
    private function hasSourceProduct(array $items): bool
    {
        $sourceProductId = $this->benefit->getNumber('source_product_id');

        if ($sourceProductId === $this->benefit->getNumber('target_product_id')) {
            return false;
        }

        foreach ($items as $item) {
            if ($this->variables->intValue($item->getProduct()->getId()) !== $sourceProductId) {
                continue;
            }

            $selectedOptions = $this->selectedOptions->getQuoteItemOptions($item);

            if ($this->selectedOptions->isMatching($this->benefit, $selectedOptions)) {
                return true;
            }
        }

        return false;
    }
}
