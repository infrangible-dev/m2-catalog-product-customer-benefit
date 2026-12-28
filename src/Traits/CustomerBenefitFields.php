<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Traits;

use Infrangible\BackendWidget\Block\Form;
use Magento\Framework\Data\Form\Element\Fieldset;

/**
 * The fields that both forms of a benefit have.
 *
 * @mixin Form
 */
trait CustomerBenefitFields
{
    /**
     * Adds the option of the source product, the target product and the settings of the benefit.
     *
     * @param Fieldset $fieldSet
     *
     * @return void
     */
    protected function addCustomerBenefitFields(Fieldset $fieldSet): void
    {
        $this->addProductOptionField(
            $fieldSet,
            'source_product_id',
            'source_product_option_id',
            (string)__('Source Product Option')
        );
        $this->addProductOptionValueField(
            $fieldSet,
            'source_product_id',
            'source_product_option_value_id',
            (string)__('Source Product Option Value')
        );
        $this->addProductNameField($fieldSet, 'target_product_id', (string)__('Target Product'), true);
        $this->addPriceField($fieldSet, 'price', (string)__('Price'));
        $this->addDiscountField($fieldSet, 'discount', (string)__('Discount'));
        $this->addIntegerField($fieldSet, 'limit', (string)__('Limit'));
        $this->addIntegerField($fieldSet, 'created_at_days_before', (string)__('Days After Created At'));
        $this->addCustomerGroupMultiSelectField($fieldSet, 'customer_group_ids');
        $this->addTextField($fieldSet, 'api_flag', (string)__('API Flag'));
        $this->addIntegerField($fieldSet, 'priority', (string)__('Priority'));
        $this->addWebsiteSelectField($fieldSet, 'website_id');
        $this->addYesNoWithDefaultField($fieldSet, 'active', (string)__('Active'), 1);
    }
}
