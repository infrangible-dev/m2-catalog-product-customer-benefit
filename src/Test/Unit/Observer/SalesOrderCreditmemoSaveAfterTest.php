<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Test\Unit\Observer;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\CatalogProductCustomerBenefit\Observer\SalesOrderCreditmemoSaveAfter;
use Infrangible\CatalogProductCustomerPrice\Model\ProductCustomerPrice;
use Infrangible\CatalogProductCustomerPrice\Model\ProductCustomerPriceFactory;
use Infrangible\CatalogProductCustomerPrice\Model\ResourceModel\ProductCustomerPrice as PriceResource;
use Infrangible\CatalogProductCustomerPrice\Model\ResourceModel\ProductCustomerPriceFactory as ResourceFactory;
use Magento\Framework\Event\Observer;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Creditmemo\Item as CreditmemoItem;
use Magento\Sales\Model\Order\Item;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests that only a full refund of a product takes its benefits back.
 */
#[AllowMockObjectsWithoutExpectations]
class SalesOrderCreditmemoSaveAfterTest extends TestCase
{
    /**
     * Returns the ordered, canceled and refunded quantity, and whether the price stays active.
     *
     * @return array
     * @phpstan-return array<string, array{int, int, int, int}>
     */
    public static function quantityProvider(): array
    {
        return [
            'everything'             => [2, 0, 2, 0],
            'a part'                 => [2, 0, 1, 1],
            'the rest was canceled'  => [2, 1, 1, 0]
        ];
    }

    /**
     * Tests whether the customer price is switched off.
     *
     * @param int $qtyOrdered
     * @param int $qtyCanceled
     * @param int $qtyRefunded
     * @param int $expected
     *
     * @return void
     * @throws Exception
     * @dataProvider quantityProvider
     */
    #[DataProvider('quantityProvider')]
    public function testExecute(int $qtyOrdered, int $qtyCanceled, int $qtyRefunded, int $expected): void
    {
        $item = $this->createMock(Item::class);
        $item->method('getQtyOrdered')->willReturn($qtyOrdered);
        $item->method('getQtyCanceled')->willReturn($qtyCanceled);
        $item->method('getQtyRefunded')->willReturn($qtyRefunded);
        $item->method('getProductOptions')->willReturn(['customer_benefit_price_ids' => [7]]);

        $creditmemoItem = $this->createMock(CreditmemoItem::class);
        $creditmemoItem->method('getOrderItem')->willReturn($item);
        $creditmemoItem->method('getQty')->willReturn(1);

        $creditmemo = $this->createMock(Creditmemo::class);
        $creditmemo->method('getState')->willReturn(Creditmemo::STATE_REFUNDED);
        $creditmemo->method('getAllItems')->willReturn([$creditmemoItem]);

        $customerPrice = $this->getMockBuilder(ProductCustomerPrice::class)
            ->disableOriginalConstructor()->onlyMethods(['getId'])->getMock();
        $customerPrice->method('getId')->willReturn(7);
        $customerPrice->setData('active', 1);

        $priceFactory = $this->createMock(ProductCustomerPriceFactory::class);
        $priceFactory->method('create')->willReturn($customerPrice);

        $resourceFactory = $this->createMock(ResourceFactory::class);
        $resourceFactory->method('create')->willReturn($this->createMock(PriceResource::class));

        $observer = new SalesOrderCreditmemoSaveAfter(new Variables(), $priceFactory, $resourceFactory);
        $observer->execute(new Observer(['creditmemo' => $creditmemo]));

        $this->assertSame($expected, $customerPrice->getData('active'));
    }
}
