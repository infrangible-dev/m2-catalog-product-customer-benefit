<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Block\Adminhtml\CustomerBenefit\Tab;

use Exception;
use Infrangible\BackendWidget\Block\Grid\Tab;
use Infrangible\CatalogProductCustomerBenefit\Traits\CustomerBenefitColumns;
use Magento\Framework\Data\Collection\AbstractDb;

/**
 * The list of benefits on the page of their source product.
 */
class Grid extends Tab
{
    use CustomerBenefitColumns;

    /**
     * All benefits are shown.
     *
     * @param AbstractDb $collection
     *
     * @return void
     */
    // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock -- hook
    protected function prepareCollection(AbstractDb $collection): void
    {
    }

    /**
     * Adds the columns.
     *
     * @return void
     * @throws Exception
     */
    protected function prepareFields(): void
    {
        $this->addCustomerBenefitColumns();
    }
}
