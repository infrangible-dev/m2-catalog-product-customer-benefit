<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Plugin\Framework\App;

use Infrangible\CatalogProductCustomerBenefit\Model\VisitorContext;

/**
 * Determines the benefits of the customer before a page is created.
 */
class ActionInterface
{
    /**
     * @param VisitorContext $visitorContext
     */
    public function __construct(protected VisitorContext $visitorContext)
    {
    }

    /**
     * Saves the benefits of the customer: Magento removes the customer from the session of pages that are cached.
     *
     * @param \Magento\Framework\App\ActionInterface $subject
     *
     * @return void
     * @noinspection PhpUnusedParameterInspection
     */
    public function beforeExecute(\Magento\Framework\App\ActionInterface $subject): void
    {
        $this->visitorContext->update();
    }
}
