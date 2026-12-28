<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Traits;

use Exception;
use Infrangible\BackendWidget\Block\Grid;

/**
 * The columns that both lists of benefits have.
 *
 * @mixin Grid
 */
trait CustomerBenefitColumns
{
    /**
     * Adds the option of the source product, the target product and the settings of the benefits.
     *
     * @return void
     * @throws Exception
     */
    protected function addCustomerBenefitColumns(): void
    {
        $this->addProductOptionColumn('source_product_option_id', (string)__('Source Product Option'));
        $this->addProductOptionValueColumn(
            'source_product_option_value_id',
            (string)__('Source Product Option Value')
        );
        $this->addProductNameColumn('target_product_id', (string)__('Target Product'));
        $this->addNumberColumn('price', (string)__('Price'));
        $this->addNumberColumn('discount', (string)__('Discount'));
        $this->addNumberColumn('limit', (string)__('Limit'));
        $this->addNumberColumn('created_at_days_before', (string)__('Days After Created At'));
        $this->addCustomerGroupsColumn('customer_group_ids');
        $this->addTextColumn('api_flag', (string)__('API Flag'));
        $this->addNumberColumn('priority', (string)__('Priority'));
        $this->addWebsiteNameColumn('website_id');
        $this->addYesNoColumn('active', (string)__('Active'));
    }
}
