<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Block\Adminhtml\CustomerBenefit;

use Infrangible\CatalogProductCustomerBenefit\Traits\CustomerBenefitFields;

/**
 * The form of a benefit.
 */
class Form extends \Infrangible\BackendWidget\Block\Form
{
    use CustomerBenefitFields;

    /**
     * Adds the fields.
     *
     * @param \Magento\Framework\Data\Form $form
     *
     * @return void
     */
    protected function prepareFields(\Magento\Framework\Data\Form $form): void
    {
        $fieldSet = $form->addFieldset('general', ['legend' => __('General')]);

        $this->addProductNameFieldWithProductOptionsAndValues(
            $fieldSet,
            'source_product_id',
            (string)__('Source Product'),
            ['source_product_option_id'],
            ['source_product_option_value_id'],
            true
        );
        $this->addCustomerBenefitFields($fieldSet);
    }
}
