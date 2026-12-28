<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Model\Product\Option\Type;

use Magento\Catalog\Model\Product\Option\Type\DefaultType;
use Magento\Framework\Exception\LocalizedException;

/**
 * The option type "Customer Benefit": the customer pays the price of the target product with the source product.
 */
class CustomerBenefit extends DefaultType
{
    /** The type of the option in the database. */
    public const TYPE_CHECKBOX = 'benefit_checkbox';

    /**
     * Rejects the option if no benefit is available for the customer.
     *
     * @param array $values
     *
     * @return $this
     * @throws LocalizedException
     * @phpstan-param array<int|string, mixed> $values
     */
    public function validateUserValue($values): static
    {
        parent::validateUserValue($values);

        // Magento declares the price as always set
        /** @var float|null $price */
        $price = $this->getOption()->getPrice();

        if ($price === null && $this->getDataUsingMethod('user_value')) {
            $this->setData('is_valid', false);

            throw new LocalizedException(__('%1 is not available.', $this->getOption()->getTitle()));
        }

        return $this;
    }

    /**
     * Returns the value for the cart, or null if the option is not selected.
     *
     * @return string|null
     */
    public function prepareForCart(): ?string
    {
        return $this->getDataUsingMethod('user_value') ? '1' : null;
    }

    /**
     * Returns the text that the cart and the order show for the selected option.
     *
     * @param string $optionValue
     *
     * @return string
     * @throws LocalizedException
     */
    public function getFormattedOptionValue($optionValue): string
    {
        $option = $this->getOption();

        $label = $option->getData('label');

        return is_string($label) && $label !== '' ? $label : (string)$option->getTitle();
    }

    /**
     * Returns the text for emails and documents.
     *
     * @param string $optionValue
     *
     * @return string
     * @throws LocalizedException
     */
    public function getPrintableOptionValue($optionValue): string
    {
        return $this->getFormattedOptionValue($optionValue);
    }
}
