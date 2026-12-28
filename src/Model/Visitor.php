<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\Session;
use Magento\Framework\Exception\LocalizedException;

/**
 * The customer who is shopping: in the shop, this is the visitor.
 */
class Visitor
{
    /**
     * @param Session $customerSession
     * @param Stores $storeHelper
     * @param Variables $variables
     */
    public function __construct(
        protected Session $customerSession,
        protected Stores $storeHelper,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the customer, or null for guests.
     *
     * @return Customer|null
     */
    public function getCustomer(): ?Customer
    {
        return $this->customerSession->isLoggedIn() ? $this->customerSession->getCustomer() : null;
    }

    /**
     * Returns the ID of the customer group.
     *
     * @return int
     * @throws LocalizedException
     */
    public function getCustomerGroupId(): int
    {
        return $this->variables->intValue($this->customerSession->getCustomerGroupId());
    }

    /**
     * Returns the ID of the store.
     *
     * @return int
     * @throws LocalizedException
     */
    public function getStoreId(): int
    {
        return $this->variables->intValue($this->storeHelper->getStore()->getId());
    }

    /**
     * Returns the ID of the website of the store.
     *
     * @return int
     * @throws LocalizedException
     */
    public function getWebsiteId(): int
    {
        return $this->variables->intValue($this->storeHelper->getStore($this->getStoreId())->getWebsiteId());
    }
}
