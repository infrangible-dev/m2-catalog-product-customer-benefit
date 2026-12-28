<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Plugin\Framework\Reflection;

/**
 * Adds each API flag of an order and of its items as own extension attribute to the answers of the APIs.
 */
class ExtensionAttributesProcessor
{
    /**
     * Adds the API flags with the value true.
     *
     * @param \Magento\Framework\Reflection\ExtensionAttributesProcessor $subject
     * @param array $result
     *
     * @return array
     * @phpstan-param array<string, mixed> $result
     * @phpstan-return array<string, mixed>
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterBuildOutputDataArray(
        \Magento\Framework\Reflection\ExtensionAttributesProcessor $subject,
        array $result
    ): array {
        // only orders and their items have this attribute
        $apiFlags = $result[ 'customer_benefit_api_flag' ] ?? null;

        foreach (is_string($apiFlags) ? array_filter(explode(',', $apiFlags)) : [] as $apiFlag) {
            $result[ $apiFlag ] = true;
        }

        return $result;
    }
}
