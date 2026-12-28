<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Block\Adminhtml\Product\Edit\Tab\Options\Type;

use Magento\Catalog\Block\Adminhtml\Product\Edit\Tab\Options\Type\AbstractType;

/**
 * The fields of the option type "Customer Benefit" in the admin.
 */
class CustomerBenefit extends AbstractType
{
    /** @var string */
    protected $_template = 'Infrangible_CatalogProductCustomerBenefit::catalog/product/edit/options/type/benefit.phtml';
}
