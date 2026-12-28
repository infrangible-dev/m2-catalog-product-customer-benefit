<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Plugin\Catalog\Model\Product;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductCustomerBenefit\Helper\Data;
use Infrangible\CatalogProductCustomerBenefit\Model\Product\Option\Type\CustomerBenefit;
use Magento\Framework\Exception\LocalizedException;

/**
 * The price of the option type "Customer Benefit" is the price of the target product with the benefit.
 */
class Option
{
    /**
     * @param Variables $variables
     * @param Data $helper
     */
    public function __construct(protected Variables $variables, protected Data $helper)
    {
    }

    /**
     * Returns the price of the benefit, or null if none is available.
     *
     * @param \Magento\Catalog\Model\Product\Option $subject
     * @param callable $proceed
     * @param bool $flag
     *
     * @return mixed
     * @throws LocalizedException
     */
    public function aroundGetPrice(
        \Magento\Catalog\Model\Product\Option $subject,
        callable $proceed,
        $flag = false
    ): mixed {
        return $this->isBenefit($subject) ? $this->getBenefitPrice($subject) : $proceed($flag);
    }

    /**
     * Returns the price of the benefit, or null if none is available.
     *
     * @param \Magento\Catalog\Model\Product\Option $subject
     * @param callable $proceed
     *
     * @return mixed
     * @throws LocalizedException
     */
    public function aroundGetRegularPrice(\Magento\Catalog\Model\Product\Option $subject, callable $proceed): mixed
    {
        return $this->isBenefit($subject) ? $this->getBenefitPrice($subject) : $proceed();
    }

    /**
     * Checks whether the option is a saved option of the type "Customer Benefit".
     *
     * @param \Magento\Catalog\Model\Product\Option $option
     *
     * @return bool
     */
    private function isBenefit(\Magento\Catalog\Model\Product\Option $option): bool
    {
        return $option->getType() === CustomerBenefit::TYPE_CHECKBOX &&
            $option->getData('product_id') && $option->getData('option_id');
    }

    /**
     * Returns the price of the target product with the benefit.
     *
     * @param \Magento\Catalog\Model\Product\Option $option
     *
     * @return float|null
     * @throws LocalizedException
     */
    private function getBenefitPrice(\Magento\Catalog\Model\Product\Option $option): ?float
    {
        $benefit = $this->helper->getOptionBenefit(
            $this->variables->intValue($option->getData('product_id')),
            $this->variables->intValue($option->getData('option_id'))
        );

        return $benefit === null ? null : $this->helper->getTargetProductPrice($benefit);
    }
}
