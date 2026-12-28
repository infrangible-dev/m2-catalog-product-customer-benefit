<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Model\ResourceModel;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Saves the benefits in the table "catalog_product_customer_benefit".
 */
class CustomerBenefit extends AbstractDb
{
    /** The priority of benefits without own priority. */
    private const DEFAULT_PRIORITY = 100;

    /**
     * Sets the table and its ID field.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('catalog_product_customer_benefit', 'id');
    }

    /**
     * Reads the customer groups as list for the form.
     *
     * @param AbstractModel $object
     *
     * @return CustomerBenefit
     */
    protected function _afterLoad(AbstractModel $object): CustomerBenefit
    {
        parent::_afterLoad($object);

        $customerGroupIds = $object->getData('customer_group_ids');

        if (! is_array($customerGroupIds)) {
            $hasGroups = is_string($customerGroupIds) && $customerGroupIds !== '';

            $object->setData('customer_group_ids', $hasGroups ? explode(',', $customerGroupIds) : []);
        }

        return $this;
    }

    /**
     * Checks that either a price or a discount is set, empties unused values and sets the times.
     *
     * @param AbstractModel $object
     *
     * @return CustomerBenefit
     * @throws LocalizedException
     */
    protected function _beforeSave(AbstractModel $object): CustomerBenefit
    {
        parent::_beforeSave($object);

        $price = $this->getNumber($object->getData('price'));
        // a discount of 0 percent is no discount
        $discount = (int)$this->getNumber($object->getData('discount')) ?: null;

        if (($price === null) === ($discount === null)) {
            throw new LocalizedException(__('Either a price or a discount has to be set.'));
        }

        if ($price !== null && $price < 0) {
            throw new LocalizedException(__('The price must not be negative.'));
        }

        if ($discount !== null && ($discount < 0 || $discount > 100)) {
            throw new LocalizedException(__('The discount has to be between 1 and 100 percent.'));
        }

        $object->setData('price', $price);
        $object->setData('discount', $discount);

        foreach ([
            'source_product_option_id',
            'source_product_option_value_id',
            'limit',
            'created_at_days_before'
        ] as $fieldName) {
            $number = (int)$this->getNumber($object->getData($fieldName));

            if ($number < 0) {
                throw new LocalizedException(__('Please enter a number that is not negative.'));
            }

            $object->setData($fieldName, $number ?: null);
        }

        $object->setData('priority', (int)($this->getNumber($object->getData('priority')) ?? self::DEFAULT_PRIORITY));

        $customerGroupIds = $object->getData('customer_group_ids');

        if (is_array($customerGroupIds)) {
            $customerGroupIds = implode(',', $customerGroupIds);
        }

        // the group with the ID 0 is a valid one
        $object->setData('customer_group_ids', $customerGroupIds === '' ? null : $customerGroupIds);
        $object->setData('api_flag', $object->getData('api_flag') ?: null);

        $now = gmdate('Y-m-d H:i:s');

        if (! $object->getId()) {
            $object->setData('created_at', $now);
        }

        $object->setData('updated_at', $now);

        return $this;
    }

    /**
     * Returns the value as number, or null if it is empty.
     *
     * @param mixed $value
     *
     * @return float|null
     * @throws LocalizedException
     */
    private function getNumber(mixed $value): ?float
    {
        if ($value === null || $value === '' || $value === false) {
            return null;
        }

        if (! is_numeric($value)) {
            throw new LocalizedException(__('Please enter a number: %1', is_scalar($value) ? $value : ''));
        }

        return (float)$value;
    }
}
