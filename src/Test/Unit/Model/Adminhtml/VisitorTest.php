<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Test\Unit\Model\Adminhtml;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductCustomerBenefit\Model\Adminhtml\Visitor;
use Infrangible\Core\Helper\Customer as CustomerHelper;
use Infrangible\Core\Helper\Stores;
use Magento\Backend\Model\Session\Quote;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\Session;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\Store;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests that the admin uses the customer and the store of the order that is created.
 */
#[AllowMockObjectsWithoutExpectations]
class VisitorTest extends TestCase
{
    /**
     * Tests the customer, the group and the store of an order.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testOrder(): void
    {
        $visitor = $this->createVisitor(['customer_id' => '5', 'store_id' => '2']);

        $this->assertNotNull($visitor->getCustomer());
        $this->assertSame(3, $visitor->getCustomerGroupId());
        $this->assertSame(2, $visitor->getStoreId());
    }

    /**
     * Tests other pages of the admin.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testNoOrder(): void
    {
        $visitor = $this->createVisitor([]);

        $this->assertNull($visitor->getCustomer());
        $this->assertSame(0, $visitor->getCustomerGroupId());
        $this->assertSame(1, $visitor->getStoreId());
    }

    /**
     * Creates the visitor with the data of the order.
     *
     * @param array $data
     *
     * @return Visitor
     * @phpstan-param array<string, string> $data
     */
    private function createVisitor(array $data): Visitor
    {
        $quoteSession = $this->createMock(Quote::class);
        $quoteSession->method('getData')->willReturnCallback(
            static fn(string $key): ?string => $data[ $key ] ?? null
        );

        $customer = $this->createMock(Customer::class);
        $customer->method('getGroupId')->willReturn(3);

        $customerHelper = $this->createMock(CustomerHelper::class);
        $customerHelper->method('loadCustomer')->willReturn($customer);

        $customerSession = $this->createMock(Session::class);
        $customerSession->method('getCustomerGroupId')->willReturn(0);

        $store = $this->createMock(Store::class);
        $store->method('getId')->willReturn(1);

        $storeHelper = $this->createMock(Stores::class);
        $storeHelper->method('getStore')->willReturn($store);

        return new Visitor($customerSession, $storeHelper, new Variables(), $quoteSession, $customerHelper);
    }
}
