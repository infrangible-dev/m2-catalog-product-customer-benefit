<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Test\Unit\Model\ResourceModel;

use Infrangible\CatalogProductCustomerBenefit\Model\CustomerBenefit;
use Infrangible\CatalogProductCustomerBenefit\Model\ResourceModel\CustomerBenefit as BenefitResource;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use ReflectionMethod;

/**
 * Tests the checks and the cleanup of the values of a benefit.
 */
#[AllowMockObjectsWithoutExpectations]
class CustomerBenefitTest extends TestCase
{
    /**
     * Returns values of the form and some of the saved values.
     *
     * @return array
     * @phpstan-return array<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function validProvider(): array
    {
        return [
            'free, empty fields' => [
                ['price' => '0', 'discount' => '', 'limit' => '', 'source_product_option_id' => '', 'api_flag' => ''],
                [
                    'price'                    => 0.,
                    'discount'                 => null,
                    'limit'                    => null,
                    'source_product_option_id' => null,
                    'api_flag'                 => null,
                    'priority'                 => 100
                ]
            ],
            'discount'           => [
                ['price' => '', 'discount' => '15', 'limit' => '3'],
                ['discount' => 15, 'limit' => 3]
            ],
            'group of guests'    => [
                ['price' => '5', 'customer_group_ids' => ['0']],
                ['customer_group_ids' => '0']
            ],
            'groups'             => [
                ['price' => '5', 'customer_group_ids' => ['1', '2']],
                ['customer_group_ids' => '1,2']
            ],
            'priority'           => [['price' => '5', 'priority' => '0'], ['priority' => 0]],
            'no group'           => [['price' => '5', 'customer_group_ids' => []], ['customer_group_ids' => null]]
        ];
    }

    /**
     * Tests the saved values.
     *
     * @param array $data
     * @param array $expected
     *
     * @return void
     * @throws ReflectionException
     * @phpstan-param array<string, mixed> $data
     * @phpstan-param array<string, mixed> $expected
     * @dataProvider validProvider
     */
    #[DataProvider('validProvider')]
    public function testBeforeSave(array $data, array $expected): void
    {
        $benefit = $this->callResource('_beforeSave', $data);

        foreach ($expected as $fieldName => $value) {
            $this->assertSame($value, $benefit->getData($fieldName), $fieldName);
        }

        $this->assertNotNull($benefit->getData('created_at'));
        $this->assertNotNull($benefit->getData('updated_at'));
    }

    /**
     * Returns values that are not saved.
     *
     * @return array
     * @phpstan-return array<string, array{array<string, mixed>}>
     */
    public static function invalidProvider(): array
    {
        return [
            'neither'           => [['price' => '', 'discount' => '0']],
            'both'              => [['price' => '5', 'discount' => '10']],
            'negative price'    => [['price' => '-1']],
            'discount over 100' => [['discount' => '101']],
            'text'              => [['price' => 'abc']],
            'negative limit'    => [['price' => '5', 'limit' => '-1']]
        ];
    }

    /**
     * Tests that wrong values are rejected.
     *
     * @param array $data
     *
     * @return void
     * @throws ReflectionException
     * @phpstan-param array<string, mixed> $data
     * @dataProvider invalidProvider
     */
    #[DataProvider('invalidProvider')]
    public function testBeforeSaveInvalid(array $data): void
    {
        $this->expectException(LocalizedException::class);

        $this->callResource('_beforeSave', $data);
    }

    /**
     * Tests that the groups are read as list.
     *
     * @return void
     * @throws ReflectionException
     */
    public function testAfterLoad(): void
    {
        $benefit = $this->callResource('_afterLoad', ['customer_group_ids' => '0,2']);
        $benefitWithoutGroups = $this->callResource('_afterLoad', ['customer_group_ids' => null]);

        $this->assertSame(['0', '2'], $benefit->getData('customer_group_ids'));
        $this->assertSame([], $benefitWithoutGroups->getData('customer_group_ids'));
    }

    /**
     * Calls a method of the resource model with a benefit and returns the benefit.
     *
     * @param string $methodName
     * @param array $data
     *
     * @return CustomerBenefit
     * @throws ReflectionException
     * @phpstan-param array<string, mixed> $data
     */
    private function callResource(string $methodName, array $data): CustomerBenefit
    {
        $benefit = $this->createBenefit($data);
        $resource = $this->getMockBuilder(BenefitResource::class)
            ->disableOriginalConstructor()->onlyMethods([])->getMock();

        (new ReflectionMethod(BenefitResource::class, $methodName))->invoke($resource, $benefit);

        return $benefit;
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
