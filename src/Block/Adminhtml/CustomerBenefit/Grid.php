<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Block\Adminhtml\CustomerBenefit;

use Exception;
use Infrangible\CatalogProductCustomerBenefit\Traits\CustomerBenefitColumns;
use Magento\Framework\Data\Collection\AbstractDb;

/**
 * The list of benefits.
 */
class Grid extends \Infrangible\BackendWidget\Block\Grid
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
        $this->addProductNameColumn('source_product_id', (string)__('Source Product'));
        $this->addCustomerBenefitColumns();
    }

    /**
     * These columns are only shown on request.
     *
     * @return string[]
     */
    protected function getHiddenFieldNames(): array
    {
        return ['source_product_option_value_id', 'limit', 'api_flag'];
    }
}
