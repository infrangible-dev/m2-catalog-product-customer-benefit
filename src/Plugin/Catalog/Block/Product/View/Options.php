<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Plugin\Catalog\Block\Product\View;

use FeWeDev\Base\Json;
use Infrangible\CatalogProductCustomerBenefit\Model\Product\Option\Type\CustomerBenefit;

/**
 * Adds the price of the option type "Customer Benefit" to the product page like the price of a checkbox.
 */
class Options
{
    /**
     * @param Json $json
     */
    public function __construct(protected Json $json)
    {
    }

    /**
     * Assigns the prices to the value 1, which is the value of the checkbox.
     *
     * @param \Magento\Catalog\Block\Product\View\Options $subject
     * @param string $result
     *
     * @return string
     */
    public function afterGetJsonConfig(\Magento\Catalog\Block\Product\View\Options $subject, string $result): string
    {
        $config = $this->json->decode($result);

        if (! is_array($config)) {
            return $result;
        }

        foreach ($subject->getOptions() as $option) {
            if ($option->getType() === CustomerBenefit::TYPE_CHECKBOX) {
                $config[ $option->getId() ] = [1 => $config[ $option->getId() ] ?? []];
            }
        }

        return $this->json->encode($config) ?? $result;
    }
}
