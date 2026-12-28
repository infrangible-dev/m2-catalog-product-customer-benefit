<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Model\ResourceModel\CustomerBenefit;

use Infrangible\CatalogProductCustomerBenefit\Model\CustomerBenefit;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * The benefits.
 */
class Collection extends AbstractCollection
{
    /**
     * Sets the model and the resource model.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(
            CustomerBenefit::class,
            \Infrangible\CatalogProductCustomerBenefit\Model\ResourceModel\CustomerBenefit::class
        );
    }

    /**
     * Only returns the benefits of a source product.
     *
     * @param int $productId
     *
     * @return void
     */
    public function addSourceProductFilter(int $productId): void
    {
        $this->getSelect()->where('main_table.source_product_id = ?', $productId);
    }

    /**
     * Only returns benefits that depend on an option and on the dates of the customer.
     *
     * @return void
     */
    public function addOptionPeriodFilter(): void
    {
        $this->getSelect()->where('main_table.source_product_option_id IS NOT NULL');
        $this->getSelect()->where('main_table.created_at_days_before > 0');
    }

    /**
     * Only returns active benefits.
     *
     * @return void
     */
    public function addActiveFilter(): void
    {
        $this->getSelect()->where('main_table.active = ?', 1);
    }

    /**
     * Sorts by priority, the highest first.
     *
     * @return void
     */
    public function addPriorityOrder(): void
    {
        $this->getSelect()->order(['main_table.priority DESC', 'main_table.id ASC']);
    }

    /**
     * Only returns the benefits of a website and the ones of all websites.
     *
     * @param int $websiteId
     *
     * @return void
     */
    public function addWebsiteFilter(int $websiteId): void
    {
        $this->getSelect()->where('main_table.website_id IN (?)', [0, $websiteId]);
    }

    /**
     * Only returns the benefits of a customer group and the ones of all groups.
     *
     * @param int $customerGroupId
     *
     * @return void
     */
    public function addCustomerGroupFilter(int $customerGroupId): void
    {
        $this->getSelect()->where(
            'FIND_IN_SET(?, main_table.customer_group_ids) > 0 OR main_table.customer_group_ids IS NULL',
            $customerGroupId
        );
    }
}
