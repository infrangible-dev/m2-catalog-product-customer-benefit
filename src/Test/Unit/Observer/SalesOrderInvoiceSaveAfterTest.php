<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Test\Unit\Observer;

use Exception;
use FeWeDev\Base\Arrays;
use FeWeDev\Base\Variables;
use Infrangible\CatalogProductCustomerBenefit\Observer\SalesOrderInvoiceSaveAfter;
use Infrangible\CatalogProductCustomerPrice\Model\ProductCustomerPrice;
use Infrangible\CatalogProductCustomerPrice\Model\ProductCustomerPriceFactory;
use Infrangible\CatalogProductCustomerPrice\Model\ResourceModel\ProductCustomerPrice as PriceResource;
use Infrangible\CatalogProductCustomerPrice\Model\ResourceModel\ProductCustomerPriceFactory as ResourceFactory;
use Magento\Framework\Event\Observer;
use Magento\Sales\Api\OrderItemRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Invoice\Item as InvoiceItem;
use Magento\Sales\Model\Order\Item;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests that a paid invoice grants the benefits of its products once.
 */
#[AllowMockObjectsWithoutExpectations]
class SalesOrderInvoiceSaveAfterTest extends TestCase
{
    /** @var ProductCustomerPrice[] */
    private array $savedPrices = [];

    /**
     * Tests that all benefits are granted, and not again with the next invoice.
     *
     * @return void
     * @throws Exception
     */
    public function testGrantsOnce(): void
    {
        $item = $this->createItem(
            [
                ['target_product_id' => 2, 'price' => '10', 'website_id' => '1', 'api_flag' => 'a'],
                ['target_product_id' => 3, 'discount' => '20', 'api_flag' => 'b']
            ]
        );

        $this->execute($item, Invoice::STATE_PAID, 1);
        $this->execute($item, Invoice::STATE_PAID, 1);

        $this->assertCount(2, $this->savedPrices);
        $this->assertSame('1', $this->savedPrices[ 0 ]->getData('website_id'));
        $this->assertSame('20', $this->savedPrices[ 1 ]->getData('discount'));
        $this->assertSame('a,b', $item->getProductOptions()[ 'customer_benefit_api_flag' ]);
    }

    /**
     * Tests an order of version 3, which contains a single benefit.
     *
     * @return void
     * @throws Exception
     */
    public function testBenefitOfVersion3(): void
    {
        $this->execute($this->createItem(['target_product_id' => 2, 'price' => '10']), Invoice::STATE_PAID, 1);

        $this->assertCount(1, $this->savedPrices);
        $this->assertSame(5, $this->savedPrices[ 0 ]->getData('customer_id'));
    }

    /**
     * Tests that invoices that are not paid or do not contain the product grant nothing.
     *
     * @return void
     * @throws Exception
     */
    public function testGrantsNothing(): void
    {
        $item = $this->createItem([['target_product_id' => 2, 'price' => '10']]);

        $this->execute($item, Invoice::STATE_OPEN, 1);
        $this->execute($item, Invoice::STATE_PAID, 0);
        $this->execute($this->createItem([]), Invoice::STATE_PAID, 1);

        $this->assertSame([], $this->savedPrices);
    }

    /**
     * Creates an order item with benefits.
     *
     * @param array $benefits
     *
     * @return Item
     * @phpstan-param array<int|string, mixed> $benefits
     */
    private function createItem(array $benefits): Item
    {
        $item = $this->getMockBuilder(Item::class)
            ->disableOriginalConstructor()->onlyMethods(['getId'])->getMock();
        $item->setData('product_options', ['customer_benefit_data' => $benefits]);

        return $item;
    }

    /**
     * Creates a new customer price.
     *
     * @return ProductCustomerPrice
     */
    private function createCustomerPrice(): ProductCustomerPrice
    {
        $customerPrice = $this->getMockBuilder(ProductCustomerPrice::class)
            ->disableOriginalConstructor()->onlyMethods(['getId'])->getMock();
        $customerPrice->method('getId')->willReturn(7);

        return $customerPrice;
    }

    /**
     * Runs the observer with an invoice of the item.
     *
     * @param Item $item
     * @param int $state
     * @param int $qty
     *
     * @return void
     * @throws Exception
     */
    private function execute(Item $item, int $state, int $qty): void
    {
        $order = $this->createMock(Order::class);
        $order->method('getCustomerId')->willReturn('5');

        $invoiceItem = $this->createMock(InvoiceItem::class);
        $invoiceItem->method('getOrderItem')->willReturn($item);
        $invoiceItem->method('getQty')->willReturn($qty);

        $invoice = $this->createMock(Invoice::class);
        $invoice->method('getState')->willReturn($state);
        $invoice->method('getOrder')->willReturn($order);
        $invoice->method('getAllItems')->willReturn([$invoiceItem]);

        $priceFactory = $this->createMock(ProductCustomerPriceFactory::class);
        $priceFactory->method('create')->willReturnCallback(
            fn(): ProductCustomerPrice => $this->createCustomerPrice()
        );

        $resource = $this->createMock(PriceResource::class);
        $resource->method('save')->willReturnCallback(
            function (ProductCustomerPrice $price) use ($resource): PriceResource {
                $this->savedPrices[] = $price;

                return $resource;
            }
        );

        $resourceFactory = $this->createMock(ResourceFactory::class);
        $resourceFactory->method('create')->willReturn($resource);

        $observer = new SalesOrderInvoiceSaveAfter(
            new Variables(),
            new Arrays(),
            $priceFactory,
            $resourceFactory,
            $this->createMock(OrderItemRepositoryInterface::class)
        );
        $observer->execute(new Observer(['invoice' => $invoice]));
    }
}
