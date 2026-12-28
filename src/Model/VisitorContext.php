<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Model;

use Infrangible\CatalogProductCustomerBenefit\Helper\Data;
use Magento\Framework\App\Http\Context;

/**
 * Separates cached product pages by the benefits that the customer only gets for some days.
 */
class VisitorContext
{
    /**
     * @param Context $httpContext
     * @param Data $helper
     */
    public function __construct(protected Context $httpContext, protected Data $helper)
    {
    }

    /**
     * Saves the benefits of the current customer for the cache; guests and customers without any share one page.
     *
     * @return void
     */
    public function update(): void
    {
        $this->httpContext->setValue(
            Data::CONTEXT_BENEFIT_IDS,
            implode(',', $this->helper->getAvailablePeriodBenefitIds()),
            ''
        );
    }
}
