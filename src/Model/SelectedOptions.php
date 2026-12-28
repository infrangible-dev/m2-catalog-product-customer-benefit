<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Model;

use Infrangible\CatalogProductCustomerBenefit\Model\Product\Option\Type\CustomerBenefit as OptionType;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Configuration\Item\Option\OptionInterface;
use Magento\Quote\Model\Quote\Item as QuoteItem;
use Magento\Sales\Model\Order\Item as OrderItem;

/**
 * Reads the selected product options of the items of a cart and of an order in the same way.
 */
class SelectedOptions
{
    /**
     * Returns the selected options of a cart item: the IDs of the values by option ID.
     *
     * @param QuoteItem $item
     *
     * @return array
     * @phpstan-return array<int, list<int>>
     */
    public function getQuoteItemOptions(QuoteItem $item): array
    {
        $selected = [];

        foreach ($this->getIds($this->getQuoteItemOptionValue($item, 'option_ids')) as $optionId) {
            $selected[ $optionId ] = $this->getQuoteItemOptionValue($item, 'option_' . $optionId);
        }

        return $this->getValueIds($item->getProduct(), $selected);
    }

    /**
     * Returns the selected options of an order item: the IDs of the values by option ID.
     *
     * @param OrderItem $item
     *
     * @return array
     * @phpstan-return array<int, list<int>>
     */
    public function getOrderItemOptions(OrderItem $item): array
    {
        $options = $item->getProductOptions()[ 'options' ] ?? [];
        $selected = [];

        foreach (is_array($options) ? $options : [] as $option) {
            foreach ($this->getIds($option[ 'option_id' ] ?? null) as $optionId) {
                $selected[ $optionId ] = $option[ 'option_value' ] ?? null;
            }
        }

        return $this->getValueIds($item->getProduct(), $selected);
    }

    /**
     * Checks whether the options contain the option and the value of a benefit.
     *
     * @param CustomerBenefit $benefit
     * @param array $selectedOptions
     *
     * @return bool
     * @phpstan-param array<int, list<int>> $selectedOptions
     */
    public function isMatching(CustomerBenefit $benefit, array $selectedOptions): bool
    {
        $optionId = $benefit->getNumber('source_product_option_id');
        $valueId = $benefit->getNumber('source_product_option_value_id');

        if ($optionId && ! array_key_exists($optionId, $selectedOptions)) {
            return false;
        }

        return ! $valueId || in_array($valueId, array_merge(...array_values($selectedOptions)), true);
    }

    /**
     * Checks whether the customer booked the benefit with an option of the type "Customer Benefit".
     *
     * @param CustomerBenefit $benefit
     * @param Product|null $product
     *
     * @return bool
     */
    public function isBooked(CustomerBenefit $benefit, ?Product $product): bool
    {
        $optionId = $benefit->getNumber('source_product_option_id');

        return $optionId && $product?->getOptionById($optionId)?->getType() === OptionType::TYPE_CHECKBOX;
    }

    /**
     * Returns the value of an option of a cart item, or null without it.
     *
     * @param QuoteItem $item
     * @param string $code
     *
     * @return mixed
     */
    private function getQuoteItemOptionValue(QuoteItem $item, string $code): mixed
    {
        // Magento declares the option as always set
        /** @var OptionInterface|null $option */
        $option = $item->getOptionByCode($code);

        return $option?->getValue();
    }

    /**
     * Only keeps the IDs of values: the texts of other options could look like an ID.
     *
     * @param Product|null $product
     * @param array $selected
     *
     * @return array
     * @phpstan-param array<int, mixed> $selected
     * @phpstan-return array<int, list<int>>
     */
    private function getValueIds(?Product $product, array $selected): array
    {
        $selectedOptions = [];

        foreach ($selected as $optionId => $value) {
            $hasValues = (bool)$product?->getOptionById($optionId)?->getValues();

            $selectedOptions[ $optionId ] = $hasValues ? $this->getIds($value) : [];
        }

        return $selectedOptions;
    }

    /**
     * Splits IDs that are separated with commas.
     *
     * @param mixed $value
     *
     * @return array
     * @phpstan-return list<int>
     */
    private function getIds(mixed $value): array
    {
        $ids = is_scalar($value) ? array_filter(explode(',', (string)$value), 'ctype_digit') : [];

        return array_values(array_map('intval', $ids));
    }
}
