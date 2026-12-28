<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Test\Unit\Helper;

use ArrayIterator;
use FeWeDev\Base\Variables;
use Infrangible\CatalogProductCustomerBenefit\Helper\Data;
use Infrangible\CatalogProductCustomerBenefit\Model\CustomerBenefit;
use Infrangible\CatalogProductCustomerBenefit\Model\CustomerPeriod;
use Infrangible\CatalogProductCustomerBenefit\Model\ResourceModel\CustomerBenefit\Collection;
use Infrangible\CatalogProductCustomerBenefit\Model\ResourceModel\CustomerBenefit\CollectionFactory;
use Infrangible\CatalogProductCustomerBenefit\Model\SelectedOptions;
use Infrangible\CatalogProductCustomerBenefit\Model\Visitor;
use Infrangible\CatalogProductCustomerPrice\Helper\Cache;
use Infrangible\Core\Helper\Customer as CustomerHelper;
use Infrangible\Core\Helper\Product as ProductHelper;
use Magento\Catalog\Model\Product;
use Magento\Customer\Model\Customer;
use Magento\Framework\App\Http\Context;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order\Item;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests which benefits a purchase grants and what the option of a benefit costs.
 */
#[AllowMockObjectsWithoutExpectations]
class DataTest extends TestCase
{
    /**
     * Tests that each target product gets its first matching benefit, and benefits that do not match are skipped.
     *
     * @return void
     */
    public function testOrderItemBenefits(): void
    {
        $benefits = [
            $this->createBenefit(['id' => 1, 'target_product_id' => 2, 'price' => 5, 'source_product_option_id' => 9]),
            $this->createBenefit(['id' => 2, 'target_product_id' => 2, 'price' => '20', 'website_id' => '1']),
            $this->createBenefit(['id' => 3, 'target_product_id' => 2, 'price' => '30']),
            $this->createBenefit(['id' => 4, 'target_product_id' => 3, 'discount' => '15', 'api_flag' => 'erp'])
        ];

        $prices = $this->createHelper($benefits)->getOrderItemBenefits($this->createItem(), 5, 1);

        $this->assertSame([2, 4], array_column($prices, 'customer_benefit_id'));
        $this->assertSame(['20', null], array_column($prices, 'price'));
        $this->assertSame([null, '15'], array_column($prices, 'discount'));
        $this->assertSame(['1', null], array_column($prices, 'website_id'));
        $this->assertSame([null, 'erp'], array_column($prices, 'api_flag'));
    }

    /**
     * Tests that the target product is free afterwards if the customer booked the benefit with the option.
     *
     * @return void
     */
    public function testBookedBenefit(): void
    {
        $benefits = [$this->createBenefit(['id' => 1, 'target_product_id' => 2, 'discount' => '15'])];

        $prices = $this->createHelper($benefits, true)->getOrderItemBenefits($this->createItem(), 5, 1);

        $this->assertSame([0], array_column($prices, 'price'));
        $this->assertSame([null], array_column($prices, 'discount'));
    }

    /**
     * Tests that the option uses its first available benefit, and none for other options.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testOptionBenefit(): void
    {
        $benefits = [
            $this->createBenefit(['id' => 1, 'source_product_option_id' => 8]),
            $this->createBenefit(['id' => 2, 'source_product_option_id' => 7, 'created_at_days_before' => 30]),
            $this->createBenefit(['id' => 3, 'source_product_option_id' => 7])
        ];

        $this->assertSame(3, $this->createHelper($benefits)->getOptionBenefit(1, 7)?->getId());
        $this->assertNull($this->createHelper($benefits)->getOptionBenefit(1, 6));
        // cached pages only know the customer from the context
        $this->assertSame(2, $this->createHelper($benefits, false, '2')->getOptionBenefit(1, 7)?->getId());
    }

    /**
     * Tests the price of the target product with a fixed price, also 0, and with a discount.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testTargetProductPrice(): void
    {
        $helper = $this->createHelper([]);

        $this->assertSame(0., $helper->getTargetProductPrice($this->createBenefit(['price' => '0.00'])));
        $this->assertSame(12.5, $helper->getTargetProductPrice($this->createBenefit(['price' => '12.50'])));
        $this->assertSame(16.99, $helper->getTargetProductPrice($this->createBenefit(['discount' => '15'])));
    }

    /**
     * Tests that guests have no benefits that depend on the account.
     *
     * @return void
     */
    public function testPeriodBenefitsOfGuest(): void
    {
        $this->assertSame([], $this->createHelper([$this->createBenefit(['id' => 1])])->getAvailablePeriodBenefitIds());
    }

    /**
     * Creates an order item.
     *
     * @return Item
     */
    private function createItem(): Item
    {
        $item = $this->createMock(Item::class);
        $item->method('getProductId')->willReturn(1);

        return $item;
    }

    /**
     * Creates the helper with benefits; the selected options only match benefits without option.
     *
     * @param array $benefits
     * @param bool $isBooked
     * @param string|null $contextValue
     *
     * @return Data
     * @phpstan-param list<CustomerBenefit> $benefits
     */
    private function createHelper(array $benefits, bool $isBooked = false, ?string $contextValue = null): Data
    {
        $collection = $this->createMock(Collection::class);
        $collection->method('getItems')->willReturn($benefits);
        $collection->method('getIterator')->willReturn(new ArrayIterator($benefits));

        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($collection);

        $selectedOptions = $this->createMock(SelectedOptions::class);
        $selectedOptions->method('isMatching')->willReturnCallback(
            static fn(CustomerBenefit $benefit): bool => $benefit->getNumber('source_product_option_id') === 0
        );
        $selectedOptions->method('isBooked')->willReturn($isBooked);

        $customerPeriod = $this->createMock(CustomerPeriod::class);
        $customerPeriod->method('isAvailable')->willReturnCallback(
            static fn(CustomerBenefit $benefit): bool => $benefit->getNumber('created_at_days_before') === 0
        );

        $customer = $this->createMock(Customer::class);
        $customer->method('getGroupId')->willReturn(1);

        $customerHelper = $this->createMock(CustomerHelper::class);
        $customerHelper->method('loadCustomer')->willReturn($customer);

        $product = $this->createMock(Product::class);
        $product->method('getFinalPrice')->willReturn(19.99);

        $productHelper = $this->createMock(ProductHelper::class);
        $productHelper->method('loadProduct')->willReturn($product);

        $visitor = $this->createMock(Visitor::class);
        $visitor->method('getCustomer')->willReturn(null);

        $httpContext = $this->createMock(Context::class);
        $httpContext->method('getValue')->willReturn($contextValue);

        return new Data(
            $collectionFactory,
            $selectedOptions,
            $customerPeriod,
            $this->createMock(Cache::class),
            $customerHelper,
            $productHelper,
            $visitor,
            $httpContext,
            new Variables()
        );
    }

    /**
     * Creates a benefit without database.
     *
     * @param array $data
     *
     * @return CustomerBenefit
     * @phpstan-param array<string, mixed> $data
     */
    private function createBenefit(array $data): CustomerBenefit
    {
        $benefit = $this->getMockBuilder(CustomerBenefit::class)
            ->disableOriginalConstructor()->onlyMethods([])->getMock();
        $benefit->setData($data);

        return $benefit;
    }
}
