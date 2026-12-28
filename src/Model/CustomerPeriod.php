<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Model;

use DateTime;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Attribute;
use Infrangible\Core\Helper\Database;
use Infrangible\Core\Helper\Stores;
use Magento\Customer\Model\Customer;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * Checks the setting "Days After Created At" of a benefit.
 */
class CustomerPeriod
{
    /** Customer attributes with further dates that start the period. */
    public const CONFIG_ATTRIBUTES = 'infrangible_catalogproductcustomerbenefit/customer/check';

    /**
     * @param Stores $storeHelper
     * @param Attribute $attributeHelper
     * @param Database $databaseHelper
     * @param Variables $variables
     * @param LoggerInterface $logger
     */
    public function __construct(
        protected Stores $storeHelper,
        protected Attribute $attributeHelper,
        protected Database $databaseHelper,
        protected Variables $variables,
        protected LoggerInterface $logger
    ) {
    }

    /**
     * Checks whether the benefit is still available for the customer; without days it always is.
     *
     * @param CustomerBenefit $benefit
     * @param Customer|null $customer
     *
     * @return bool
     */
    public function isAvailable(CustomerBenefit $benefit, ?Customer $customer): bool
    {
        $days = $benefit->getNumber('created_at_days_before');

        if (! $days) {
            return true;
        }

        return $customer !== null && time() <= $this->getStartTime($customer) + $days * 24 * 60 * 60;
    }

    /**
     * Returns the latest date of the customer: the creation of the account or one of the configured attributes.
     *
     * @param Customer $customer
     *
     * @return int
     */
    private function getStartTime(Customer $customer): int
    {
        $startTime = $this->getTime($customer->getData('created_at'));

        foreach ($this->storeHelper->getExplodedConfigValues(self::CONFIG_ATTRIBUTES) as $attributeId) {
            foreach (array_unique([$this->variables->intValue($customer->getData('store_id') ?? 0), 0]) as $storeId) {
                $startTime = max(
                    $startTime,
                    $this->getTime($this->getAttributeValue($customer, $attributeId, $storeId))
                );
            }
        }

        return $startTime;
    }

    /**
     * Returns the value of a customer attribute; an attribute that no longer exists is logged and ignored.
     *
     * @param Customer $customer
     * @param string $attributeId
     * @param int $storeId
     *
     * @return mixed
     */
    private function getAttributeValue(Customer $customer, string $attributeId, int $storeId): mixed
    {
        try {
            return $this->attributeHelper->getAttributeValue(
                $this->databaseHelper->getDefaultConnection(),
                Customer::ENTITY,
                $attributeId,
                $this->variables->intValue($customer->getId()),
                $storeId
            );
        } catch (LocalizedException $exception) {
            $this->logger->error($exception);

            return null;
        }
    }

    /**
     * Returns the time of a date in the database, or 0 without one.
     *
     * @param mixed $value
     *
     * @return int
     */
    private function getTime(mixed $value): int
    {
        if (! is_string($value) || $value === '') {
            return 0;
        }

        $date = DateTime::createFromFormat('Y-m-d H:i:s', $value) ?: DateTime::createFromFormat('!Y-m-d', $value);

        return $date ? $date->getTimestamp() : 0;
    }
}
