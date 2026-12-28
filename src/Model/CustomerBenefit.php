<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;

/**
 * A benefit: who buys the source product gets a price or a discount for the target product.
 */
class CustomerBenefit extends AbstractModel
{
    /** @var string */
    protected $_eventPrefix = 'customer_benefit';

    /**
     * Initializes the resource model.
     *
     * @return void
     * @throws LocalizedException
     */
    protected function _construct(): void
    {
        $this->_init(ResourceModel\CustomerBenefit::class);
    }

    /**
     * Returns a whole number, 0 if it is not set.
     *
     * @param string $fieldName
     *
     * @return int
     */
    public function getNumber(string $fieldName): int
    {
        $value = $this->getData($fieldName);

        return is_numeric($value) ? (int)$value : 0;
    }

    /**
     * Returns the customer groups, or an empty list for all of them.
     *
     * @return int[]
     */
    public function getCustomerGroupIds(): array
    {
        $customerGroupIds = $this->getData('customer_group_ids');

        if (is_string($customerGroupIds)) {
            $customerGroupIds = explode(',', $customerGroupIds);
        }

        return array_map('intval', array_filter(is_array($customerGroupIds) ? $customerGroupIds : [], 'is_numeric'));
    }
}
