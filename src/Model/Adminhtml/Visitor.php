<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Model\Adminhtml;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Customer as CustomerHelper;
use Infrangible\Core\Helper\Stores;
use Magento\Backend\Model\Session\Quote;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\Session;
use Magento\Framework\Exception\LocalizedException;

/**
 * The customer who is shopping: in the admin, this is the customer of the order that is created.
 */
class Visitor extends \Infrangible\CatalogProductCustomerBenefit\Model\Visitor
{
    /**
     * @param Session $customerSession
     * @param Stores $storeHelper
     * @param Variables $variables
     * @param Quote $quoteSession
     * @param CustomerHelper $customerHelper
     */
    public function __construct(
        Session $customerSession,
        Stores $storeHelper,
        Variables $variables,
        protected Quote $quoteSession,
        protected CustomerHelper $customerHelper
    ) {
        parent::__construct($customerSession, $storeHelper, $variables);
    }

    /**
     * Returns the customer of the order, or null for a new customer.
     *
     * @return Customer|null
     */
    public function getCustomer(): ?Customer
    {
        $customerId = $this->variables->intValue($this->quoteSession->getData('customer_id') ?? 0);

        return $customerId ? $this->customerHelper->loadCustomer($customerId) : null;
    }

    /**
     * Returns the group of the customer of the order.
     *
     * @return int
     * @throws LocalizedException
     */
    public function getCustomerGroupId(): int
    {
        $customer = $this->getCustomer();

        return $customer ? $this->variables->intValue($customer->getGroupId()) : parent::getCustomerGroupId();
    }

    /**
     * Returns the store of the order.
     *
     * @return int
     * @throws LocalizedException
     */
    public function getStoreId(): int
    {
        $storeId = $this->variables->intValue($this->quoteSession->getData('store_id') ?? 0);

        return $storeId ?: parent::getStoreId();
    }
}
