<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Traits;

/**
 * Connects the benefits with the product on whose page they are shown.
 */
trait CustomerBenefitTab
{
    /**
     * Returns the field with the ID of the product.
     *
     * @return string
     */
    protected function getParentObjectKey(): string
    {
        return 'source_product_id';
    }

    /**
     * Returns the parameter with the ID of the product.
     *
     * @return string
     */
    protected function getParentObjectValueKey(): string
    {
        return 'id';
    }
}
