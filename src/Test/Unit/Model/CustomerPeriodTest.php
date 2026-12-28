<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductCustomerBenefit\Model\CustomerBenefit;
use Infrangible\CatalogProductCustomerBenefit\Model\CustomerPeriod;
use Infrangible\Core\Helper\Attribute;
use Infrangible\Core\Helper\Database;
use Infrangible\Core\Helper\Stores;
use Magento\Customer\Model\Customer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests the setting "Days After Created At".
 */
#[AllowMockObjectsWithoutExpectations]
class CustomerPeriodTest extends TestCase
{
    /**
     * Returns the days of the benefit, the age of the account, the age of the attribute and the result.
     *
     * @return array
     * @phpstan-return array<string, array{int|null, int|null, int|null, bool}>
     */
    public static function periodProvider(): array
    {
        return [
            'no days, guest'            => [null, null, null, true],
            'days, guest'               => [30, null, null, false],
            'young account'             => [30, 5, null, true],
            'old account'               => [30, 40, null, false],
            'old account, new contract' => [30, 40, 3, true],
            'old account, old contract' => [30, 400, 40, false]
        ];
    }

    /**
     * Tests whether the benefit is available.
     *
     * @param int|null $days
     * @param int|null $accountAge
     * @param int|null $attributeAge
     * @param bool $expected
     *
     * @return void
     * @dataProvider periodProvider
     */
    #[DataProvider('periodProvider')]
    public function testIsAvailable(?int $days, ?int $accountAge, ?int $attributeAge, bool $expected): void
    {
        $attributeHelper = $this->createMock(Attribute::class);
        $attributeHelper->method('getAttributeValue')->willReturn(
            $attributeAge === null ? null : gmdate('Y-m-d', time() - $attributeAge * 24 * 60 * 60)
        );

        $customer = $accountAge === null ? null : $this->createCustomer($accountAge);

        $this->assertSame(
            $expected,
            $this->createPeriod($attributeHelper)->isAvailable($this->createBenefit($days), $customer)
        );
    }

    /**
     * Tests that an attribute that no longer exists is logged, and the creation of the account counts.
     *
     * @return void
     */
    public function testUnknownAttribute(): void
    {
        $attributeHelper = $this->createMock(Attribute::class);
        $attributeHelper->method('getAttributeValue')->willThrowException(
            new LocalizedException(new Phrase('Unknown'))
        );

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->atLeastOnce())->method('error');

        $this->assertTrue(
            $this->createPeriod($attributeHelper, $logger)->isAvailable(
                $this->createBenefit(30),
                $this->createCustomer(5)
            )
        );
    }

    /**
     * Creates the check with one configured attribute.
     *
     * @param Attribute $attributeHelper
     * @param LoggerInterface|null $logger
     *
     * @return CustomerPeriod
     */
    private function createPeriod(Attribute $attributeHelper, ?LoggerInterface $logger = null): CustomerPeriod
    {
        $storeHelper = $this->createMock(Stores::class);
        $storeHelper->method('getExplodedConfigValues')->willReturn(['99']);

        return new CustomerPeriod(
            $storeHelper,
            $attributeHelper,
            $this->createMock(Database::class),
            new Variables(),
            $logger ?? $this->createMock(LoggerInterface::class)
        );
    }

    /**
     * Creates a benefit with days.
     *
     * @param int|null $days
     *
     * @return CustomerBenefit
     */
    private function createBenefit(?int $days): CustomerBenefit
    {
        $benefit = $this->createMock(CustomerBenefit::class);
        $benefit->method('getNumber')->willReturn((int)$days);

        return $benefit;
    }

    /**
     * Creates a customer whose account is some days old.
     *
     * @param int $accountAge
     *
     * @return Customer
     */
    private function createCustomer(int $accountAge): Customer
    {
        $customer = $this->getMockBuilder(Customer::class)
            ->disableOriginalConstructor()->onlyMethods(['getId'])->getMock();
        $customer->method('getId')->willReturn('5');
        $customer->setData('store_id', '1');
        $customer->setData('created_at', gmdate('Y-m-d H:i:s', time() - $accountAge * 24 * 60 * 60));

        return $customer;
    }
}
