<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductCustomerBenefit\Plugin\Catalog\Ui\DataProvider\Product\Form\Modifier;

use FeWeDev\Base\Arrays;
use Infrangible\CatalogProductCustomerBenefit\Model\Product\Option\Type\CustomerBenefit;
use Magento\Catalog\Ui\DataProvider\Product\Form\Modifier\CustomOptions as Modifier;
use Magento\Ui\Component\Form\Element\Checkbox;
use Magento\Ui\Component\Form\Element\DataType\Text;
use Magento\Ui\Component\Form\Element\Input;
use Magento\Ui\Component\Form\Field;

/**
 * Adds the option type "Customer Benefit" and its fields to the custom options of a product in the admin.
 */
class CustomOptions
{
    public const FIELD_LABEL_NAME = 'label';

    public const FIELD_FRONTEND_NAME = 'frontend';

    /** The path to the parts of a custom option in the configuration of the form. */
    private const PATH_OPTION = [
        Modifier::GROUP_CUSTOM_OPTIONS_NAME,
        'children',
        Modifier::GRID_OPTIONS_NAME,
        'children',
        'record',
        'children',
        Modifier::CONTAINER_OPTION,
        'children'
    ];

    /**
     * @param Arrays $arrays
     */
    public function __construct(protected Arrays $arrays)
    {
    }

    /**
     * Adds the fields and shows them for the option type.
     *
     * @param Modifier $subject
     * @param array $result
     *
     * @return array
     * @phpstan-param array<string, mixed> $result
     * @phpstan-return array<int|string, mixed>
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterModifyMeta(Modifier $subject, array $result): array
    {
        $fieldsPath = array_merge(self::PATH_OPTION, [Modifier::CONTAINER_TYPE_STATIC_NAME, 'children']);

        $result = $this->arrays->addDeepValue(
            $result,
            array_merge($fieldsPath, [self::FIELD_FRONTEND_NAME]),
            $this->getFieldConfig(
                [
                    'label'       => __('Show in Frontend'),
                    'formElement' => Checkbox::NAME,
                    'dataScope'   => self::FIELD_FRONTEND_NAME,
                    'sortOrder'   => 100,
                    'value'       => '1',
                    'valueMap'    => ['true' => '1', 'false' => '0']
                ]
            )
        );

        $result = $this->arrays->addDeepValue(
            $result,
            array_merge($fieldsPath, [self::FIELD_LABEL_NAME]),
            $this->getFieldConfig(
                [
                    'label'       => __('Label'),
                    'formElement' => Input::NAME,
                    'dataScope'   => self::FIELD_LABEL_NAME,
                    'sortOrder'   => 110
                ]
            )
        );

        return $this->arrays->addDeepValue(
            $result,
            array_merge(
                self::PATH_OPTION,
                [
                    Modifier::CONTAINER_COMMON_NAME,
                    'children',
                    Modifier::FIELD_TYPE_NAME,
                    'arguments',
                    'data',
                    'config',
                    'groupsConfig',
                    'benefit'
                ]
            ),
            [
                'values'  => [CustomerBenefit::TYPE_CHECKBOX],
                'indexes' => [
                    Modifier::CONTAINER_TYPE_STATIC_NAME,
                    Modifier::FIELD_SKU_NAME,
                    self::FIELD_FRONTEND_NAME,
                    self::FIELD_LABEL_NAME
                ]
            ]
        );
    }

    /**
     * Returns the configuration of a field.
     *
     * @param array $config
     *
     * @return array
     * @phpstan-param array<string, mixed> $config
     * @phpstan-return array<string, mixed>
     */
    private function getFieldConfig(array $config): array
    {
        return [
            'arguments' => [
                'data' => ['config' => array_merge(['componentType' => Field::NAME, 'dataType' => Text::NAME], $config)]
            ]
        ];
    }
}
