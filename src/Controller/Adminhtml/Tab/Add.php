<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Controller\Adminhtml\Tab;

use Infrangible\CatalogProductCustomerBenefit\Traits\CustomerBenefit;
use Infrangible\CatalogProductCustomerBenefit\Traits\CustomerBenefitTab;

/**
 * Shows the form of a new benefit on the page of its product.
 */
class Add extends \Infrangible\BackendWidget\Controller\Backend\Object\Tab\Add
{
    use CustomerBenefit;
    use CustomerBenefitTab;
}
