<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Model\Product\Option\Validator;

use Magento\Catalog\Model\Product\Option;
use Magento\Catalog\Model\Product\Option\Validator\DefaultValidator;

/**
 * Checks options of the type "Customer Benefit" before they are saved.
 */
class CustomerBenefit extends DefaultValidator
{
    /**
     * Accepts every price, because the price is the one of the benefit that the customer gets.
     *
     * @param Option $option
     *
     * @return bool
     */
    protected function validateOptionValue(Option $option): bool
    {
        return true;
    }
}
