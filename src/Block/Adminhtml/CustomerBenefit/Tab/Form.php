<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Block\Adminhtml\CustomerBenefit\Tab;

use Infrangible\BackendWidget\Block\Form\Tab;
use Infrangible\CatalogProductCustomerBenefit\Traits\CustomerBenefitFields;

/**
 * The form of a benefit on the page of its source product.
 */
class Form extends Tab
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

        $this->addCustomerBenefitFields($fieldSet);
    }
}
