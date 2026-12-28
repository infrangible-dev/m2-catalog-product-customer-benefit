<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Test\Unit\Model;

use Infrangible\CatalogProductCustomerBenefit\Model\CustomerBenefit;
use Infrangible\CatalogProductCustomerBenefit\Model\SelectedOptions;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Option;
use Magento\Catalog\Model\Product\Option\Value;
use Magento\Quote\Model\Quote\Item as QuoteItem;
use Magento\Quote\Model\Quote\Item\Option as QuoteItemOption;
use Magento\Sales\Model\Order\Item as OrderItem;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests that the options of carts and orders are read in the same way.
 */
#[AllowMockObjectsWithoutExpectations]
class SelectedOptionsTest extends TestCase
{
    /**
     * Tests that the values of several checkboxes are split, and a text that looks like an ID is no value.
     *
     * @return void
     */
    public function testOptionsOfCartAndOrder(): void
    {
        $expected = [21 => [211, 212], 23 => []];

        $quoteItem = $this->createMock(QuoteItem::class);
        $quoteItem->method('getProduct')->willReturn($this->createProduct());
        $quoteItem->method('getOptionByCode')->willReturnCallback(
            fn(string $code): ?QuoteItemOption => $this->createQuoteItemOption(
                ['option_ids' => '21,23', 'option_21' => '211,212', 'option_23' => '211'][ $code ] ?? null
            )
        );

        $orderItem = $this->createMock(OrderItem::class);
        $orderItem->method('getProduct')->willReturn($this->createProduct());
        $orderItem->method('getProductOptions')->willReturn(
            [
                'options' => [
                    ['option_id' => '21', 'option_value' => '211,212'],
                    ['option_id' => '23', 'option_value' => '211']
                ]
            ]
        );

        $selectedOptions = new SelectedOptions();

        $this->assertSame($expected, $selectedOptions->getQuoteItemOptions($quoteItem));
        $this->assertSame($expected, $selectedOptions->getOrderItemOptions($orderItem));
    }

    /**
     * Returns the option and the value of a benefit, and whether the selected options match.
     *
     * @return array
     * @phpstan-return array<string, array{int|null, int|null, bool}>
     */
    public static function matchingProvider(): array
    {
        return [
            'any option'      => [null, null, true],
            'option only'     => [21, null, true],
            'option of text'  => [23, null, true],
            'other option'    => [22, null, false],
            'option, value'   => [21, 212, true],
            'other value'     => [21, 213, false],
            'value only'      => [null, 211, true]
        ];
    }

    /**
     * Tests whether the selected options match the benefit.
     *
     * @param int|null $optionId
     * @param int|null $valueId
     * @param bool $expected
     *
     * @return void
     * @dataProvider matchingProvider
     */
    #[DataProvider('matchingProvider')]
    public function testIsMatching(?int $optionId, ?int $valueId, bool $expected): void
    {
        $benefit = $this->createBenefit(
            ['source_product_option_id' => $optionId, 'source_product_option_value_id' => $valueId]
        );

        $this->assertSame($expected, (new SelectedOptions())->isMatching($benefit, [21 => [211, 212], 23 => []]));
    }

    /**
     * Tests that a product without options only matches benefits without option.
     *
     * @return void
     */
    public function testIsMatchingWithoutOptions(): void
    {
        $selectedOptions = new SelectedOptions();

        $this->assertTrue($selectedOptions->isMatching($this->createBenefit([]), []));
        $this->assertFalse(
            $selectedOptions->isMatching($this->createBenefit(['source_product_option_value_id' => 1]), [])
        );
    }

    /**
     * Tests that only the option type "Customer Benefit" books a benefit.
     *
     * @return void
     */
    public function testIsBooked(): void
    {
        $selectedOptions = new SelectedOptions();
        $product = $this->createProduct();

        $benefit = $this->createBenefit(['source_product_option_id' => 24]);
        $otherBenefit = $this->createBenefit(['source_product_option_id' => 21]);

        $this->assertTrue($selectedOptions->isBooked($benefit, $product));
        $this->assertFalse($selectedOptions->isBooked($otherBenefit, $product));
        $this->assertFalse($selectedOptions->isBooked($this->createBenefit([]), $product));
        $this->assertFalse($selectedOptions->isBooked($benefit, null));
    }

    /**
     * Creates a product with checkboxes (21), a text field (23) and a customer benefit (24).
     *
     * @return Product
     */
    private function createProduct(): Product
    {
        $options = [];

        foreach ([21 => 'checkbox', 23 => 'field', 24 => 'benefit_checkbox'] as $optionId => $type) {
            $options[ $optionId ] = $this->createMock(Option::class);
            $options[ $optionId ]->method('getType')->willReturn($type);
            $options[ $optionId ]->method('getValues')->willReturn(
                $type === 'checkbox' ? [$this->createMock(Value::class)] : null
            );
        }

        $product = $this->createMock(Product::class);
        $product->method('getOptionById')->willReturnCallback(
            static fn(mixed $optionId): ?Option => is_numeric($optionId) ? $options[ (int)$optionId ] ?? null : null
        );

        return $product;
    }

    /**
     * Creates an option of a cart item.
     *
     * @param string|null $value
     *
     * @return QuoteItemOption|null
     */
    private function createQuoteItemOption(?string $value): ?QuoteItemOption
    {
        if ($value === null) {
            return null;
        }

        $option = $this->createMock(QuoteItemOption::class);
        $option->method('getValue')->willReturn($value);

        return $option;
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
