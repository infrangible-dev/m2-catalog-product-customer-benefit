<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Test\Unit\Plugin;

use FeWeDev\Base\Json;
use Infrangible\CatalogProductCustomerBenefit\Plugin\Catalog\Block\Product\View\Options;
use Infrangible\CatalogProductCustomerBenefit\Plugin\Framework\Reflection\ExtensionAttributesProcessor;
use Magento\Catalog\Block\Product\View\Options as OptionsBlock;
use Magento\Catalog\Model\Product\Option;
use Magento\Framework\Reflection\ExtensionAttributesProcessor as Processor;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests the changes to the results of Magento.
 */
#[AllowMockObjectsWithoutExpectations]
class PluginsTest extends TestCase
{
    /**
     * Tests that only the price of the option type "Customer Benefit" gets the value of the checkbox as key.
     *
     * @return void
     */
    public function testPricesOfOptions(): void
    {
        $options = [];

        foreach ([21 => 'field', 24 => 'benefit_checkbox'] as $optionId => $type) {
            $option = $this->createMock(Option::class);
            $option->method('getId')->willReturn($optionId);
            $option->method('getType')->willReturn($type);
            $options[] = $option;
        }

        $block = $this->createMock(OptionsBlock::class);
        $block->method('getOptions')->willReturn($options);

        $this->assertSame(
            '{"21":{"type":"fixed"},"24":{"1":{"type":"fixed"}}}',
            (new Options(new Json()))->afterGetJsonConfig(
                $block,
                '{"21":{"type":"fixed"},"24":{"type":"fixed"}}'
            )
        );
    }

    /**
     * Tests that the API flags are added, and other objects stay the same.
     *
     * @return void
     */
    public function testApiFlags(): void
    {
        $plugin = new ExtensionAttributesProcessor();
        $processor = $this->createMock(Processor::class);

        $this->assertSame(
            ['customer_benefit_api_flag' => 'a,b', 'a' => true, 'b' => true],
            $plugin->afterBuildOutputDataArray($processor, ['customer_benefit_api_flag' => 'a,b'])
        );
        $this->assertSame(['other' => 1], $plugin->afterBuildOutputDataArray($processor, ['other' => 1]));
    }
}
