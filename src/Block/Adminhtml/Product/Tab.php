<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Block\Adminhtml\Product;

/**
 * The section with the benefits on the page of their source product.
 */
class Tab extends \Infrangible\BackendWidget\Block\Adminhtml\Product\Tab
{
    /**
     * Returns the URL of the list.
     *
     * @return string
     */
    public function getTabUrl(): string
    {
        return $this->getUrl('product_customer_benefit/tab', ['_current' => true]);
    }
}
