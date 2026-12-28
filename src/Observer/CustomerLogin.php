<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Observer;

use Infrangible\CatalogProductCustomerBenefit\Model\VisitorContext;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Determines the benefits of the customer after the login, so the next page can come from the cache.
 */
class CustomerLogin implements ObserverInterface
{
    /**
     * @param VisitorContext $visitorContext
     */
    public function __construct(protected VisitorContext $visitorContext)
    {
    }

    /**
     * Saves the benefits of the customer.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $this->visitorContext->update();
    }
}
