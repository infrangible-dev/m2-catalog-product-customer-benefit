<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Block\Product\View\Options\Type;

use Magento\Catalog\Block\Product\View\Options\AbstractOptions;

/**
 * The checkbox of the option type "Customer Benefit" on the product page.
 */
class CustomerBenefit extends AbstractOptions
{
    /**
     * Returns the price of the option, or null if no benefit is available.
     *
     * @return float|null
     */
    public function getBenefitPrice(): ?float
    {
        // Magento declares the price as always set
        /** @var float|null $price */
        $price = $this->getOption()->getPrice();

        return $price;
    }

    /**
     * Checks whether the option was selected when the shopper edits the product in the cart.
     *
     * @return bool
     */
    public function isSelected(): bool
    {
        $values = $this->getProduct()->getPreconfiguredValues();

        return $this->getBenefitPrice() !== null &&
            $values->getData('options/' . $this->getOption()->getId());
    }

    /**
     * Returns the price as text.
     *
     * @param float $price
     *
     * @return string
     */
    public function getPriceText(float $price): string
    {
        return $this->_formatPrice(['is_percent' => false, 'pricing_value' => $price]);
    }
}
